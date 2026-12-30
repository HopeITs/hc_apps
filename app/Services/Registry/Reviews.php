<?php

namespace App\Services\Registry;

use App\Models\MatchReview;
use App\Models\User;
use App\Support\Audit;
use App\Support\Identity;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Answers to "is this the same family or person?". Joining only moves our links: nothing changes inside a program, and it can be separated again. */
class Reviews
{
    public function mayReview(User $user): bool
    {
        return $user->role === 'director' || $user->programs->contains('pivot.role', 'manager');
    }

    /** The director, or a manager of one of the two programs in that city. */
    public function visibleTo(User $user)
    {
        return MatchReview::query()->when($user->role !== 'director', fn ($q) => $q->where(function ($q) use ($user) {
            $q->whereRaw('1 = 0');
            foreach ($user->programs->where('pivot.role', 'manager') as $p) {
                $q->orWhere(fn ($q) => $q->where(fn ($q) => $q->where('left_program_id', $p->id)->orWhere('right_program_id', $p->id))->when($p->pivot->city, fn ($q, $city) => $q->where('city', $city)));
            }
        }));
    }

    public function answer(User $user, MatchReview $review, bool $same): void
    {
        $this->alone(function () use ($user, $review, $same) {
            $review = $this->visibleTo($user)->lockForUpdate()->findOrFail($review->id);
            $this->check($review->status === 'pending', __('أُجيب عن هذا السؤال قبل قليل.'));
            $moved = $same ? ($review->kind === 'family' ? $this->joinFamilies($review->left_id, $review->right_id) : $this->joinPersons($review->left_id, $review->right_id)) : null;
            $review->update(['status' => $same ? 'same' : 'different', 'moved' => $moved, 'decided_by' => $user->id, 'decided_at' => now()]);
            if ($same) {
                MatchReview::where(['status' => 'pending', 'kind' => $review->kind])->where(fn ($q) => $q->where('left_id', $review->right_id)->orWhere('right_id', $review->right_id))->delete();
            }
            Audit::log($same ? 'match.joined' : 'match.kept_apart', $review, $user->id);
        });
    }

    /** Back to an open question; what "same" moved returns to where it was. */
    public function reopen(User $user, MatchReview $review): void
    {
        $this->alone(function () use ($user, $review) {
            $review = $this->visibleTo($user)->lockForUpdate()->findOrFail($review->id);
            $this->check($review->status !== 'pending', __('هذا السؤال مفتوح أصلاً.'));
            if ($review->status === 'same') {
                $persons = $homes = [];
                foreach (array_reverse($review->moved['persons']) as [$row, $from, $to]) {
                    DB::table('source_persons')->where(['id' => $row, 'person_id' => $to])->update(['person_id' => $from]);
                    array_push($persons, $from, $to);
                }
                foreach (array_reverse($review->moved['families']) as [$row, $from, $to]) {
                    DB::table('source_families')->where(['id' => $row, 'household_id' => $to])->update(['household_id' => $from]);
                    array_push($homes, $from, $to);
                }
                $this->rebuild($persons, $homes);
            }
            $review->update(['status' => 'pending', 'moved' => null, 'decided_by' => null, 'decided_at' => null]);
            Audit::log('match.reopened', $review, $user->id);
        });
    }

    private function joinFamilies(int $left, int $right): array
    {
        $programs = fn (int $home) => DB::table('source_families')->where('household_id', $home)->whereNotNull('booklet_key')->pluck('program_id')->all();
        $this->check(array_intersect($programs($left), $programs($right)) === [], __('للطرفين سجلان داخل البرنامج نفسه، فلا يمكن جمعهما هنا.'));
        $this->noOpenRequest('household_id', [$right]);
        $moved = ['persons' => [], 'families' => $this->move('source_families', 'household_id', $right, $left)];
        // Members with the same name and birth year become one person; the others stay side by side.
        $people = fn (int $home) => DB::table('household_person as h')->join('persons as p', 'p.id', '=', 'h.person_id')->where('h.household_id', $home)->whereNotNull('p.birth_date')->get(['p.id', 'p.first_name', 'p.last_name', 'p.birth_date']);
        $key = fn ($p) => Identity::name("$p->first_name $p->last_name").substr($p->birth_date, 0, 4);
        $here = $people($left)->keyBy($key);
        foreach ($people($right) as $p) {
            $twin = $here[$key($p)] ?? null;
            if ($twin && $twin->id !== $p->id && $this->apart($twin->id, $p->id)) {
                $moved['persons'] = [...$moved['persons'], ...$this->joinPersonRows($twin->id, $p->id)];
            }
        }
        $all = $people($left)->concat($people($right))->pluck('id')->all();
        $this->rebuild([...$all, ...DB::table('household_person')->whereIn('household_id', [$left, $right])->pluck('person_id')->all()], [$left, $right]);

        return $moved;
    }

    private function joinPersons(int $left, int $right): array
    {
        $this->check($this->apart($left, $right), __('للطرفين سجلان داخل البرنامج نفسه، فلا يمكن جمعهما هنا.'));
        $solo = $this->soloFamilies($right);
        [$from, $to] = $solo ? [$right, $left] : [$left, $right];
        $solo = $solo ?: $this->soloFamilies($left);
        $home = DB::table('household_person')->where('person_id', $to)->orderBy('household_id')->value('household_id');
        $moved = ['persons' => $this->joinPersonRows($left, $right), 'families' => []];
        // Someone recorded alone (a student) moves into the family of the other record.
        foreach ($home ? $solo : [] as $family) {
            if ($family->household_id !== $home) {
                DB::table('source_families')->where('id', $family->id)->update(['household_id' => $home]);
                $moved['families'][] = [$family->id, $family->household_id, $home];
            }
        }
        $this->rebuild([$left, $right], array_merge([$home], array_column($moved['families'], 1)));

        return $moved;
    }

    private function joinPersonRows(int $left, int $right): array
    {
        $this->noOpenRequest('person_id', [$right]);

        return $this->move('source_persons', 'person_id', $right, $left);
    }

    private function move(string $table, string $column, int $from, int $to): array
    {
        $ids = DB::table($table)->where($column, $from)->pluck('id')->all();
        DB::table($table)->whereIn('id', $ids)->update([$column => $to]);

        return array_map(fn ($id) => [$id, $from, $to], $ids);
    }

    private function soloFamilies(int $person): array
    {
        return DB::table('source_members as m')->join('source_persons as s', 's.id', '=', 'm.source_person_id')->join('source_families as f', 'f.id', '=', 'm.source_family_id')
            ->where('s.person_id', $person)->whereNull('f.booklet_key')
            ->whereRaw('(select count(*) from source_members x where x.source_family_id = f.id) = 1')->get(['f.id', 'f.household_id'])->all();
    }

    private function apart(int $a, int $b): bool
    {
        $of = fn (int $id) => DB::table('source_persons')->where('person_id', $id)->pluck('program_id')->all();

        return $a !== $b && array_intersect($of($a), $of($b)) === [];
    }

    private function noOpenRequest(string $column, array $ids): void
    {
        $open = DB::table('change_requests')->where('status', 'pending')->whereIn($column, $ids)->when($column === 'household_id', fn ($q) => $q->whereNull('person_id'))->exists();
        $this->check(! $open, __('هناك طلب تعديل مفتوح على أحد السجلين. أغلقوه أولاً.'));
    }

    private function rebuild(array $persons, array $homes): void
    {
        $persons = array_values(array_unique(array_filter($persons)));
        $homes = array_values(array_unique(array_filter($homes)));
        // Everyone whose rows sit in these families, not only those who moved.
        $rows = DB::table('source_members as m')->join('source_families as f', 'f.id', '=', 'm.source_family_id')->join('source_persons as s', 's.id', '=', 'm.source_person_id')
            ->whereIn('f.household_id', $homes)->whereNotNull('s.person_id')->pluck('s.person_id')->all();
        $persons = array_values(array_unique([...$persons, ...$rows]));
        Records::links($persons);
        Records::refresh($persons, $homes);
    }

    /** Not while the records are being read again from the programs. */
    private function alone(callable $work): void
    {
        $lock = Cache::lock('registry', 60);
        $this->check($lock->get(), __('السجلات تُحدّث الآن من البرامج. جرّب بعد دقيقة.'));
        try {
            DB::transaction($work);
        } finally {
            $lock->release();
        }
    }

    private function check(bool $ok, string $message): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['value' => $message]);
        }
    }
}
