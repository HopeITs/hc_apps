<x-page :title="__('البرامج')" page="programs">
<div class="head"><div><h1>{{ __('البرامج') }}</h1><p>{{ __('ادخل من هنا إلى برنامجك. حيث حسابك مربوط تدخل مباشرة، وإلا يطلب البرنامج كلمة مروره.') }}</p></div></div>
@php([$ready, $later] = $programs->partition('is_connected'))
<ul class="door">
@foreach ($ready as $p)
 <li><div class="plate">@if ($p->logo)<img src="{{ asset("brand/{$p->logo}") }}" alt="">@else<b>{{ __($p->name) }}</b>@endif</div>
  <div class="body"><h2>{{ __($p->name) }}</h2><p>{{ __($p->purpose) }}</p>
   <p class="you">@if ($role = $roles[$p->id] ?? null){{ __($role[0] === 'manager' ? 'مدير' : 'مدخل بيانات') }}{{ $sep }}{{ $role[1] ? __($role[1]) : __('كل المدن') }}@endif</p>
   @if ($p->url)<a class="btn" href="{{ route('programs.enter', $p->key) }}">{{ __('ادخل') }}</a>@else<p class="soon">{{ __('الرابط لم يُضف بعد') }}</p>@endif
  </div></li>
@endforeach
</ul>
@if ($later->isNotEmpty())
<section class="later"><h2>{{ __('تنضم عند جاهزية أنظمتها') }}</h2><ul>
@foreach ($later as $p)<li><div class="plate">@if ($p->logo)<img src="{{ asset("brand/{$p->logo}") }}" alt="">@else<b>{{ __($p->name) }}</b>@endif</div><p>{{ __($p->name) }}</p></li>@endforeach
</ul></section>
@endif
</x-page>
