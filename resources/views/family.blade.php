<x-page :title="__('سجل العائلة')" page="families">
<div class="head"><div><h1>{{ __('عائلة :name', ['name' => $family->title()]) }}</h1><p>{{ __($family->city) }}</p></div><a class="quiet go" href="{{ route('families') }}">{{ __('رجوع إلى البحث') }}</a></div>
@php($link = fn ($programs) => [$programs->pluck('id')->intersect($mine)->isNotEmpty() && $canEditHere, $programs->reject(fn ($p) => $p->id === $programs->pluck('id')->intersect($mine)->first())])
<div class="fam">
@php([$can, $others] = $link($family->holders()))
<section class="panel"><div class="who"><h2>{{ __('بيانات العائلة') }}</h2><div class="tagz">@foreach ($family->programs() as $p)<span class="tag">{{ __($p->name) }}</span>@endforeach</div></div>
<dl class="vals">
<x-value :family="$family" field="booklet_number" :value="$family->booklet_number" :instant="false" :mine="$mine" :others="$others" :open="$open['0.booklet_number'] ?? null" :can="$can"/>
<x-value :family="$family" field="address" :value="$family->address" :instant="true" :mine="$mine" :others="$others" :open="$open['0.address'] ?? null" :can="$can"/>
</dl></section>
@foreach ($family->persons as $person)
@php([$can, $others] = $link($person->programs))
<section class="panel"><div class="who"><h2>{{ $person->first_name }} {{ $person->last_name }}<small>{{ __($person->pivot->relation ?: ($person->pivot->is_head ? 'المستفيد' : '')) }}</small></h2><div class="tagz">@foreach ($person->programs as $p)<span class="tag">{{ __($p->name) }}</span>@endforeach</div></div>
<dl class="vals">
@foreach (\App\Services\SharedEdits::PERSON as $field => $instant)
<x-value :family="$family" :person="$person" :field="$field" :value="$field === 'birth_date' ? $person->birthText() : $person->$field" :instant="$instant" :mine="$mine" :others="$others" :open="$open[$person->id.'.'.$field] ?? null" :can="$can" :type="$field === 'birth_date' ? 'date' : ($field === 'mobile' ? 'tel' : 'text')"/>
@endforeach
</dl></section>
@endforeach
</div>
<p class="note" style="margin-top:16px">{{ __('يظهر هنا السجل المشترك وأسماء البرامج فقط. المبالغ والزيارات تبقى داخل كل برنامج.') }}</p>
</x-page>
