<x-page :title="__('سجل العائلات')" page="families">
<div class="head"><h1>{{ __('سجل العائلات') }}</h1></div>
<form method="post" action="{{ route('families') }}" novalidate>@csrf<label for="q">{{ __('رقم الدفتر، أو الرقم الوطني، أو الاسم مع سنة الميلاد') }}</label>
<div class="find"><input class="in" id="q" name="q" value="{{ $text }}" autocomplete="off" @if (! $found) autofocus @endif aria-describedby="qh"><button class="btn">{{ __('بحث') }}</button></div>
@error('q')<p class="err" role="alert">{{ $message }}</p>@enderror
@if (config('hope.data_notice') === 'synthetic')<p class="note" id="qh">{{ __('للتجربة اكتب 104233، أو حداد، أو سمير 1972.') }}</p>@endif</form>
<div role="status">
@if ($found && $found->isEmpty())
<div class="panel" style="margin-top:24px"><h2>{{ __('لا توجد نتيجة') }}</h2><p>{{ __('جرّب الرقم الوطني لأحد الأفراد، أو الاسم مع سنة الميلاد. العائلة الجديدة تُسجّل من داخل برنامجها.') }}</p></div>
@elseif ($found)
<ul class="hits">
@foreach ($found as $h)<li><a href="{{ route('families.show', $h) }}"><span><b>{{ __('عائلة :name', ['name' => $h->title()]) }}</b><br><span class="note">@if ($h->booklet_number){{ __('دفتر :n', ['n' => $h->booklet_number]) }}{{ $sep }}@endif{{ __($h->city) }}{{ $sep }}{{ __('عدد الأفراد :n', ['n' => $h->persons->count()]) }}</span></span><span class="tagz">@foreach ($h->programs() as $p)<span class="tag">{{ __($p->name) }}</span>@endforeach</span></a></li>@endforeach
</ul>
@if ($found->count() === \App\Services\FamilySearch::LIMIT)<p class="note" style="margin-top:12px">{{ __('هذه أول 20 نتيجة. أضف سنة الميلاد أو اسم الأب لتضييق البحث.') }}</p>@endif
@endif
</div>
</x-page>
