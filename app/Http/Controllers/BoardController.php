<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Services\Metrics;
use App\Services\SignInTicket;
use App\Support\Audit;
use App\Support\Months;
use App\Support\ReportYear;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BoardController extends Controller
{
    public function home(Request $request)
    {
        return redirect()->route($request->user()->seesBoard() ? 'board' : 'programs');
    }

    public function programs(Request $request)
    {
        $user = $request->user();

        return view('programs', [
            'programs' => $user->role === 'program' ? $user->programs : Program::orderBy('position')->get(),
            'roles' => $user->programs->mapWithKeys(fn ($p) => [$p->id => [$p->pivot->role, $p->pivot->city]]),
        ]);
    }

    public function enter(Request $request, string $key, SignInTicket $tickets)
    {
        $user = $request->user()->load('programs');
        abort_if($user->role === 'program' && ! $user->programs->contains('key', $key), 403);
        Audit::log('program.entered', Program::where('key', $key)->firstOrFail());

        return redirect()->away($tickets->url($user, $key));
    }

    /** Counts the figures again from the programs. The page keeps the last good figures if that fails. */
    public function refresh(Request $request)
    {
        abort_unless($request->user()->role === 'director' && config('hope.data_notice') !== 'synthetic', 403);
        $lock = Cache::lock('metrics', 300);
        $ok = $lock->get(fn () => Artisan::call('metrics:refresh') === 0);

        return back()->with('notice', $ok ? __('حُدّثت الأرقام من البرامج.') : __('لم تُحدّث الأرقام الآن، وبقيت آخر أرقام محفوظة.'));
    }

    /** ?from=2026-03&to=2026-05 shows those months. Without them the board shows the year of the figures. */
    public function board(Request $request)
    {
        if ($request->hasAny(['fy', 'ty'])) {
            // The form sends month and year apart; the address keeps the short form, so it can be shared or saved.
            $month = fn (string $m, string $y) => sprintf('%04d-%02d', $request->integer($y), $request->integer($m));

            return redirect()->route('board', Months::read($month('fm', 'fy'), $month('tm', 'ty'))?->query() ?? []);
        }

        return $this->page('board', Months::read($request->query('from'), $request->query('to')));
    }

    public function studyZone()
    {
        return $this->page('study-zone');
    }

    public function reports()
    {
        return $this->page('reports');
    }

    private function page(string $view, ?Months $asked = null)
    {
        $snapshot = DB::table('metric_snapshots')->latest('id')->first();
        $figures = json_decode($snapshot->payload ?? 'null');
        if (! isset($figures->year, $figures->span)) {
            return response()->view('no-data');
        }
        $year = Months::year($figures->year);
        $months = $asked && ! $asked->is($year) ? $asked : $year;
        $span = $months === $year ? null : app(Metrics::class)->span($snapshot->id, ...$months->query());
        $failed = $months !== $year && ! $span;
        $months = $failed ? $year : $months;
        $desk = DB::table('desk_layouts')->where('user_id', auth()->id())->first();

        return view($view, ['at' => Carbon::parse($snapshot->created_at), 'year' => new ReportYear($figures), 'months' => $months, 'failed' => $failed, 'data' => [
            'span' => $span, 'label' => $months->name(), 'before' => $months->name(1), 'long' => $months->isLong(),
            'H' => $figures,
            'desk' => json_decode($desk->desk ?? 'null'),
            'reports' => json_decode($desk->reports ?? 'null'),
            'programs' => Program::orderBy('position')->get(['key', 'name', 'logo', 'since', 'is_connected']),
        ]]);
    }

    /** The account's own arrangement of the board: order, limits, and report recipes. Never figures. */
    public function saveDesk(Request $request)
    {
        abort_if(strlen($request->getContent()) > 60000, 413);
        $data = $request->validate([
            'desk' => 'sometimes|array',
            'reports' => 'sometimes|array|max:40',
            'reports.*' => 'array:m,d,y,c,n,p,t,w,name',
            'reports.*.name' => 'nullable|string|max:90',
            'reports.*.*' => 'nullable|max:90',
        ]);
        DB::table('desk_layouts')->updateOrInsert(['user_id' => $request->user()->id], array_map(fn ($v) => json_encode($v, JSON_UNESCAPED_UNICODE), $data) + ['updated_at' => now()]);

        return response()->noContent();
    }
}
