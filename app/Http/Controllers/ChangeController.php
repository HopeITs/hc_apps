<?php

namespace App\Http\Controllers;

use App\Models\ChangeRequest;
use App\Services\SharedEdits;
use Illuminate\Http\Request;

class ChangeController extends Controller
{
    public function index(Request $request, SharedEdits $edits)
    {
        $user = $request->user();
        $all = ChangeRequest::with(['household.persons.programs', 'household.sources', 'person.programs', 'deliveries.program', 'program', 'user', 'decider', 'comments.user'])
            ->where(fn ($q) => $q->where('status', 'pending')->orWhere('updated_at', '>', now()->subDays(30)))
            ->latest('id')->limit(300)->get()->filter(fn ($r) => $edits->canFollow($user, $r));

        [$waiting, $rest] = $all->partition(fn ($r) => $edits->canDecide($user, $r));
        [$mine, $rest] = $rest->partition(fn ($r) => $r->user_id === $user->id);

        return view('changes', ['groups' => ['waiting' => $waiting, 'mine' => $mine, 'rest' => $rest], 'edits' => $edits]);
    }

    public function decide(Request $request, ChangeRequest $change, SharedEdits $edits)
    {
        $data = $request->validate(['answer' => 'required|in:yes,no']);
        $change = $edits->decide($request->user(), $change, $data['answer'] === 'yes');

        return redirect()->route('changes')->with('notice', match ($change->status) {
            'applied' => $edits->arrival($change),
            'rejected' => __('رُفض الطلب، ولم يتغير شيء.'),
            default => __('تغيّرت القيمة بعد إرسال الطلب، فأُغلق الطلب دون تعديل.'),
        });
    }

    public function takeBack(Request $request, ChangeRequest $change, SharedEdits $edits)
    {
        $change = $edits->takeBack($request->user(), $change);

        return back()->with('notice', $change->status === 'undone' ? __('رجعت القيمة القديمة بكل البرامج.') : __('أُلغي الطلب.'));
    }

    public function comment(Request $request, ChangeRequest $change, SharedEdits $edits)
    {
        abort_unless($edits->canFollow($request->user(), $change), 403);
        $data = $request->validateWithBag("comment{$change->id}", ['body' => 'required|string|max:500'], ['body.required' => __('اكتب التعليق أولاً.')]);
        $change->comments()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);

        return redirect()->to(route('changes').'#c'.$change->id);
    }
}
