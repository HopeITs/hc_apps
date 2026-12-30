<?php

namespace App\Http\Controllers;

use App\Models\Household;
use App\Models\MatchReview;
use App\Models\Person;
use App\Models\Program;
use App\Services\Registry\Reviews;
use App\Support\Audit;
use Illuminate\Http\Request;

class MatchController extends Controller
{
    public function index(Request $request, Reviews $reviews)
    {
        $kind = $request->query('kind') === 'person' ? 'person' : ($request->query('kind') === 'family' ? 'family' : null);
        $done = $request->boolean('done');
        $counts = $reviews->visibleTo($request->user())->where('status', 'pending')->groupBy('kind')->selectRaw('kind, count(*) as n')->pluck('n', 'kind');
        $kind ??= ($counts['family'] ?? 0) > 0 ? 'family' : 'person';
        $list = $reviews->visibleTo($request->user())->with('decider')->where('kind', $kind)
            ->when($done, fn ($q) => $q->where('status', '!=', 'pending')->orderByDesc('decided_at'), fn ($q) => $q->where('status', 'pending')->orderByDesc('score'))
            ->orderBy('id')->paginate(10)->withQueryString();
        $ids = $list->pluck('left_id')->merge($list->pluck('right_id'))->unique();
        $records = $kind === 'family'
            ? Household::with(['persons.programs', 'sources'])->whereIn('id', $ids)->get()->keyBy('id')
            : Person::with(['programs', 'households.persons'])->whereIn('id', $ids)->get()->keyBy('id');
        if ($list->isNotEmpty()) {
            Audit::log('matches.viewed');
        }

        return view('matches', ['list' => $list, 'records' => $records, 'kind' => $kind, 'done' => $done, 'counts' => $counts, 'programs' => Program::pluck('name', 'id')]);
    }

    public function answer(Request $request, MatchReview $review, Reviews $reviews)
    {
        $data = $request->validate(['answer' => 'required|in:same,different']);
        $reviews->answer($request->user(), $review, $data['answer'] === 'same');

        return back()->with('notice', $data['answer'] === 'same' ? __('جُمع السجلان. يمكنك فصلهما من «ما أُجيب عنه».') : __('بقي السجلان منفصلين، ولن يتكرر السؤال.'));
    }

    public function reopen(Request $request, MatchReview $review, Reviews $reviews)
    {
        $reviews->reopen($request->user(), $review);

        return back()->with('notice', __('عاد السؤال مفتوحاً، وعاد كل سجل كما كان.'));
    }
}
