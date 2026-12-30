<x-page :title="__('مراجعة التطابقات')" page="matches">
<div class="head"><div><h1>{{ __('مراجعة التطابقات') }}</h1><p>{{ __('سجلان من برنامجين قد يكونان للعائلة نفسها أو للشخص نفسه. لا يتغير شيء داخل البرامج، ويمكن الفصل لاحقاً.') }}</p></div></div>
@error('value')<p class="err" role="alert">{{ $message }}</p>@enderror
<div class="picks">
<nav class="seg" aria-label="{{ __('النوع') }}">
@foreach (['family' => 'عائلات', 'person' => 'أشخاص'] as $k => $name)<a href="{{ route('matches', array_filter(['kind' => $k, 'done' => $done ? 1 : null])) }}" @if ($kind === $k) aria-current="true" @endif>{{ __($name) }} <b>{{ number_format($counts[$k] ?? 0) }}</b></a>@endforeach
</nav>
<nav class="seg" aria-label="{{ __('الحالة') }}">
<a href="{{ route('matches', ['kind' => $kind]) }}" @if (! $done) aria-current="true" @endif>{{ __('تنتظر جواباً') }}</a><a href="{{ route('matches', ['kind' => $kind, 'done' => 1]) }}" @if ($done) aria-current="true" @endif>{{ __('ما أُجيب عنه') }}</a>
</nav></div>
@php($reason = ['booklet' => 'رقم الدفتر نفسه، والأفراد لا يكفون للتأكد.', 'number' => 'الرقم الوطني نفسه، والاسم مختلف.', 'name' => 'الاسم والأب والكنية والسنة نفسها، ولا يوجد رقم وطني عند الطرفين للتأكد.'])
<div class="asks">
@forelse ($list as $r)
@php([$a, $b] = [$records[$r->left_id] ?? null, $records[$r->right_id] ?? null])
@continue(! $a || ! $b)
@php($lines = $kind === 'family' ? \App\Support\Compare::families($a, $b) : \App\Support\Compare::persons($a, $b))
<article class="ask"><h2 class="q">{{ $kind === 'family' ? __('هل هما العائلة نفسها؟') : __('هل هما الشخص نفسه؟') }}</h2><p class="note">{{ __($reason[$r->reason]) }}{{ ' ' }}{{ __($r->city) }}.</p>
<table class="sidebyside"><thead><tr><td></td><th scope="col">{{ __($programs[$r->left_program_id]) }}</th><th scope="col">{{ __($programs[$r->right_program_id]) }}</th></tr></thead><tbody>
@foreach ($lines as [$label, $x, $y, $same])<tr @class(['same' => $same])><th scope="row">{{ __($label) }}</th><td><span dir="auto">{!! nl2br(e($x ?: '—')) !!}</span></td><td><span dir="auto">{!! nl2br(e($y ?: '—')) !!}</span></td></tr>@endforeach
</tbody></table>
@if ($r->status === 'pending')
<form method="post" action="{{ route('matches.answer', $r) }}" class="acts">@csrf<button class="btn" name="answer" value="same">{{ $kind === 'family' ? __('نعم، عائلة واحدة') : __('نعم، شخص واحد') }}</button><button class="quiet" name="answer" value="different">{{ __('لا، مختلفان') }}</button></form>
@else
<div class="acts"><p class="note">{{ __($r->status === 'same' ? 'جُمعا' : 'بقيا منفصلين') }}{{ $sep }}{{ __($r->decider?->name ?? '') }}{{ $sep }}<span dir="ltr">{{ $r->decided_at?->format('Y-m-d H:i') }}</span></p>
<form method="post" action="{{ route('matches.reopen', $r) }}">@csrf<button class="quiet">{{ $r->status === 'same' ? __('افصلهما') : __('أعد السؤال') }}</button></form></div>
@endif
</article>
@empty
<p class="note">{{ $done ? __('لم يُجب عن أي سؤال بعد.') : __('لا أسئلة مفتوحة هنا.') }}</p>
@endforelse
</div>
@if ($list->hasPages())
<nav class="acts" style="margin-top:20px" aria-label="{{ __('الصفحات') }}">@if ($list->previousPageUrl())<a class="quiet" href="{{ $list->previousPageUrl() }}">{{ __('السابق') }}</a>@endif<span class="note">{{ __('صفحة :a من :b', ['a' => $list->currentPage(), 'b' => $list->lastPage()]) }}</span>@if ($list->nextPageUrl())<a class="quiet" href="{{ $list->nextPageUrl() }}">{{ __('التالي') }}</a>@endif</nav>
@endif
</x-page>
