@props(['family', 'person' => null, 'field', 'value', 'instant', 'mine', 'others', 'open', 'can', 'type' => 'text'])
@php($key = ($person?->id ?? 0).'.'.$field)
@php($id = 'f'.str_replace('.', '-', $key))
@php($failed = session('edited') === $key && $errors->has('value'))
<div class="val"><dt>{{ \App\Services\SharedEdits::label($field) }}</dt>
<dd><span dir="auto">{{ $value ?: '—' }}</span>
@if ($open)<span class="badge pending">{{ __('بانتظار التأكيد') }}</span>
@elseif ($can)</dd><dd style="display:block;min-height:0"><details @if ($failed) open @endif><summary aria-label="{{ __('عدّل :field', ['field' => \App\Services\SharedEdits::label($field)]) }}">{{ __('تعديل') }}</summary>
<form method="post" action="{{ route('families.propose', $family) }}" novalidate>@csrf<input type="hidden" name="field" value="{{ $field }}">@if ($person)<input type="hidden" name="person" value="{{ $person->uuid }}">@endif
@if ($others->isEmpty())<p class="hint" id="{{ $id }}h">{{ __('مسجّل ببرنامجك فقط، يُحفظ مباشرة.') }}</p>
@elseif ($instant)<p class="hint ok" id="{{ $id }}h">{{ __('مشترك مع :p. سينزل بكل البرامج فوراً.', ['p' => $others->map(fn ($p) => __($p->name))->join(__(' و'))]) }}</p>
@else<p class="hint wait" id="{{ $id }}h">{{ __('مشترك مع :p. لن يتغير حتى يؤكدوا.', ['p' => $others->map(fn ($p) => __($p->name))->join(__(' و'))]) }}</p>@endif
<input class="in" type="{{ $type }}" name="value" value="{{ $failed ? '' : ($type === 'date' && strlen((string) $value) !== 10 ? '' : $value) }}" aria-label="{{ \App\Services\SharedEdits::label($field) }}" aria-describedby="{{ $id }}h{{ $failed ? " {$id}e" : '' }}" maxlength="100" autocomplete="off">
@if ($failed)<p class="err" id="{{ $id }}e" role="alert">{{ $errors->first('value') }}</p>@endif
<div><button class="btn">{{ $others->isEmpty() || $instant ? __('احفظ') : __('أرسل الطلب') }}</button></div></form></details>
@endif
</dd></div>
