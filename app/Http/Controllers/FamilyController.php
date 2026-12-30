<?php

namespace App\Http\Controllers;

use App\Models\ChangeRequest;
use App\Models\Household;
use App\Services\FamilySearch;
use App\Services\SharedEdits;
use App\Support\Audit;
use Illuminate\Http\Request;

class FamilyController extends Controller
{
    public function index(Request $request, FamilySearch $search)
    {
        $text = (string) $request->session()->get('family_search', '');

        return view('families', ['text' => $text, 'found' => $text === '' ? null : $search->find($text)]);
    }

    /** The text stays in the session: names and numbers must not reach the address bar or the server's access log. */
    public function search(Request $request)
    {
        $data = $request->validate(['q' => 'required|string|max:120'], ['q.required' => __('اكتب رقماً أو اسماً أولاً.')]);
        $request->session()->put('family_search', trim($data['q']));

        return redirect()->route('families');
    }

    public function show(Request $request, Household $household)
    {
        $household->load(['persons.programs', 'sources']);
        Audit::log('family.viewed', $household);
        $mine = $request->user()->programIdsFor($household->city);

        return view('family', [
            'family' => $household,
            'mine' => $mine,
            'canEditHere' => config('hope.edit_here'),
            'open' => ChangeRequest::with('program')->where('status', 'pending')->where(fn ($q) => $q->whereIn('person_id', $household->persons->pluck('id'))->orWhere(fn ($q) => $q->where('household_id', $household->id)->whereNull('person_id')))->get()->keyBy(fn ($r) => ($r->person_id ?? 0).'.'.$r->field),
        ]);
    }

    public function propose(Request $request, Household $household, SharedEdits $edits)
    {
        abort_unless(config('hope.edit_here'), 404);
        $data = $request->validate(['person' => 'nullable|uuid', 'field' => 'required|string|max:30', 'value' => 'nullable|string|max:200']);
        $person = isset($data['person']) ? $household->persons()->where('uuid', $data['person'])->firstOrFail() : null;
        $request->session()->flash('edited', ($person?->id ?? 0).'.'.$data['field']);
        $change = $edits->propose($request->user(), $household, $person, $data['field'], $data['value'] ?? null);

        return redirect()->route('families.show', $household)->with(['notice' => $change->status === 'pending'
            ? __('أُرسل الطلب. القيمة القديمة تبقى حتى يؤكد البرنامج الآخر.')
            : $edits->arrival($change), 'undo' => $edits->canTakeBack($request->user(), $change) && $change->status === 'applied' ? $change->id : null]);
    }
}
