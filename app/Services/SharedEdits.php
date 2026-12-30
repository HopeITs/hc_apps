<?php

namespace App\Services;

use App\Models\ChangeRequest;
use App\Models\Household;
use App\Models\Person;
use App\Models\User;
use App\Services\Programs\Outbox;
use App\Support\Audit;
use App\Support\Identity;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Changing information that several programs share.
 * Mobile and address go to every program at once and can be undone. Identity fields wait until one person
 * of another linked program, in the same city, confirms them. The one who asked never confirms.
 */
class SharedEdits
{
    public function __construct(private Outbox $outbox) {}

    /** field => applied at once? */
    public const PERSON = ['mobile' => true, 'first_name' => false, 'father_name' => false, 'last_name' => false, 'birth_date' => false, 'national_number' => false];

    public const HOUSEHOLD = ['address' => true, 'booklet_number' => false];

    public const UNDO_HOURS = 24;

    public static function label(string $field): string
    {
        return __(['mobile' => 'الموبايل', 'first_name' => 'الاسم', 'father_name' => 'اسم الأب', 'last_name' => 'الكنية', 'birth_date' => 'تاريخ الميلاد', 'national_number' => 'الرقم الوطني', 'address' => 'العنوان', 'booklet_number' => 'رقم الدفتر'][$field]);
    }

    public function propose(User $user, Household $household, ?Person $person, string $field, ?string $value): ChangeRequest
    {
        $fields = $person ? self::PERSON : self::HOUSEHOLD;
        if (! array_key_exists($field, $fields)) {
            $this->fail(__('هذا الحقل لا يُعدّل من هنا.'));
        }

        return $this->sent(DB::transaction(function () use ($user, $household, $person, $field, $value, $fields) {
            $household = Household::lockForUpdate()->findOrFail($household->id);
            $subject = $person ? $household->persons()->lockForUpdate()->findOrFail($person->id) : $household;
            $linked = ($person ? $subject->programs : $household->holders())->pluck('id')->all();
            $mine = array_values(array_intersect($linked, $user->programIdsFor($household->city)));
            abort_if($mine === [], 403);

            $old = $this->current($subject, $field);
            $value = $this->clean($field, $value, $subject);
            if ($value === $old) {
                $this->fail(__('القيمة نفسها، لم يتغير شيء.'));
            }
            if ($this->for($household, $person, $field)->where('status', 'pending')->exists()) {
                $this->fail(__('هناك طلب مفتوح على هذا الحقل. انتظر القرار أو ألغِ الطلب أولاً.'));
            }

            $shared = array_diff($linked, [$mine[0]]) !== [];
            $now = $fields[$field] || ! $shared;
            $request = ChangeRequest::create([
                'household_id' => $household->id, 'person_id' => $person?->id, 'field' => $field,
                'old_value' => $old, 'new_value' => $value, 'status' => $now ? 'applied' : 'pending',
                'is_instant' => $now, 'program_id' => $mine[0], 'user_id' => $user->id,
            ]);
            if ($now) {
                $this->write($subject, $field, $value);
                $this->outbox->queue($request, $value);
            }
            Audit::log($now ? 'change.applied' : 'change.requested', $request, $user->id);

            return $request;
        }));
    }

    public function decide(User $user, ChangeRequest $request, bool $approve): ChangeRequest
    {
        return $this->sent(DB::transaction(function () use ($user, $request, $approve) {
            $request = ChangeRequest::lockForUpdate()->findOrFail($request->id);
            abort_unless($this->canDecide($user, $request), 403);

            $status = $approve ? 'applied' : 'rejected';
            if ($approve) {
                $subject = $request->person_id ? Person::lockForUpdate()->findOrFail($request->person_id) : Household::lockForUpdate()->findOrFail($request->household_id);
                if ($this->current($subject, $request->field) !== $request->old_value) {
                    $status = 'stale'; // changed meanwhile: writing now would erase the newer value
                } else {
                    $this->clean($request->field, $request->new_value, $subject);
                    $this->write($subject, $request->field, $request->new_value);
                    $this->outbox->queue($request, $request->new_value);
                }
            }
            $request->update(['status' => $status, 'decided_by' => $user->id, 'decided_at' => now()]);
            Audit::log("change.$status", $request, $user->id);

            return $request;
        }));
    }

    /** The one who asked takes back an open request, or undoes an instant change within a day. */
    public function takeBack(User $user, ChangeRequest $request): ChangeRequest
    {
        return $this->sent(DB::transaction(function () use ($user, $request) {
            $request = ChangeRequest::lockForUpdate()->findOrFail($request->id);
            abort_unless($this->canTakeBack($user, $request), 403);
            $status = 'cancelled';
            if ($request->status === 'applied') {
                $subject = $request->person_id ? Person::lockForUpdate()->findOrFail($request->person_id) : Household::lockForUpdate()->findOrFail($request->household_id);
                if ($this->current($subject, $request->field) !== $request->new_value) {
                    $this->fail(__('تغيّرت القيمة بعدك، فلا يمكن التراجع.'));
                }
                $this->write($subject, $request->field, $request->old_value);
                $this->outbox->reverse($request);
                $status = 'undone';
            }
            $request->update(['status' => $status]);
            Audit::log("change.$status", $request, $user->id);

            return $request;
        }));
    }

    /** What to tell the person after a change was accepted: did it reach every program? */
    public function arrival(ChangeRequest $request): string
    {
        $status = $request->deliveries()->pluck('status');

        return match (true) {
            $status->intersect(['conflict', 'refused'])->isNotEmpty() => __('اعتُمد التعديل، لكن أحد البرامج لم يأخذه. التفاصيل في «طلبات التعديل».'),
            $status->contains('waiting') => __('اعتُمد التعديل هنا، ولم يُكتب في البرامج بعد.'),
            default => __('اعتُمد التعديل ونزل بكل البرامج المرتبطة.'),
        };
    }

    public function canDecide(User $user, ChangeRequest $request): bool
    {
        $others = array_diff($request->linkedProgramIds(), [$request->program_id]);

        return $request->status === 'pending' && $request->user_id !== $user->id
            && array_intersect($others, $user->programIdsFor($request->household->city)) !== [];
    }

    /** How many open requests wait for this account: the number beside the page's name. */
    public function waiting(User $user): int
    {
        return $user->role !== 'program' ? 0 : ChangeRequest::with(['household.persons.programs', 'household.sources', 'person.programs'])
            ->where('status', 'pending')->where('user_id', '!=', $user->id)->get()->filter(fn ($r) => $this->canDecide($user, $r))->count();
    }

    public function canTakeBack(User $user, ChangeRequest $request): bool
    {
        return $request->user_id === $user->id && ($request->status === 'pending'
            || ($request->status === 'applied' && $request->is_instant && $request->created_at->gt(now()->subHours(self::UNDO_HOURS))));
    }

    /** Anyone of a linked program in this city, or the director, follows the request and may comment. */
    public function canFollow(User $user, ChangeRequest $request): bool
    {
        return $user->role === 'director' || array_intersect($request->linkedProgramIds(), $user->programIdsFor($request->household->city)) !== [];
    }

    public function current(Person|Household $subject, string $field): ?string
    {
        $value = $field === 'birth_date' ? $subject->birthText() : $subject->getAttribute($field);

        return $value === null || $value === '' ? null : (string) $value;
    }

    private function sent(ChangeRequest $request): ChangeRequest
    {
        $this->outbox->send($request);

        return $request;
    }

    private function write(Person|Household $subject, string $field, ?string $value): void
    {
        if ($field !== 'birth_date') {
            $subject->update([$field => $value]);

            return;
        }
        $yearOnly = $value !== null && strlen($value) === 4;
        $subject->update(['birth_date' => $yearOnly ? "$value-01-01" : $value, 'birth_year_only' => $yearOnly]);
    }

    private function for(Household $household, ?Person $person, string $field)
    {
        // A person can be seen from two families: the open request is the same one.
        return ChangeRequest::where('field', $field)->when($person, fn ($q) => $q->where('person_id', $person->id), fn ($q) => $q->where('household_id', $household->id)->whereNull('person_id'));
    }

    private function clean(string $field, ?string $value, Person|Household $subject): ?string
    {
        $value = trim(preg_replace('/\s+/u', ' ', (string) $value));
        if ($value === '') {
            $this->fail(__('اكتب القيمة الجديدة أولاً.'));
        }
        if (mb_strlen($value) > 100) {
            $this->fail(__('القيمة أطول من المسموح.'));
        }
        if ($field === 'mobile') {
            $value = Identity::digits($value);
            if (strlen($value) < 7 || strlen($value) > 15) {
                $this->fail(__('اكتب رقم موبايل من 7 إلى 15 رقماً.'));
            }
        }
        if ($field === 'national_number') {
            $value = Identity::national($value) ?? $this->fail(__('الرقم الوطني 11 رقماً، وليس رقماً مكرراً.'));
            if (Person::where('national_key', $value)->whereKeyNot($subject->id)->exists()) {
                $this->fail(__('هذا الرقم الوطني مسجّل لشخص آخر. ابحث عنه أولاً.'));
            }
        }
        if ($field === 'booklet_number' && strlen(Identity::digits($value)) < 4) {
            $this->fail(__('رقم الدفتر قصير. اكتبه كما هو على الدفتر.'));
        }
        if ($field === 'birth_date') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if (! $date || $date->format('Y-m-d') !== $value || $date > now() || (int) $date->format('Y') < 1900) {
                $this->fail(__('اختر تاريخ ميلاد صحيحاً.'));
            }
        }

        return $value;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['value' => $message]);
    }
}
