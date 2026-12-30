<x-page :title="__('طلبات التعديل')" page="changes">
<div class="head"><div><h1>{{ __('طلبات التعديل') }}</h1><p>{{ __('معلومات مشتركة بين البرامج: المفتوح منها، وما تغيّر خلال 30 يوماً.') }}</p></div></div>
@error('value')<p class="err" role="alert">{{ $message }}</p>@enderror
@php($status = ['pending' => 'بانتظار التأكيد', 'applied' => 'اعتُمد', 'rejected' => 'مرفوض', 'cancelled' => 'ملغى', 'undone' => 'تراجع عنه صاحبه', 'stale' => 'أُغلق لأن القيمة تغيّرت'])
@php($went = ['waiting' => 'بانتظار الكتابة فيه', 'done' => 'وصل', 'conflict' => 'فيه قيمة أحدث، فلم نغيّرها', 'refused' => 'رفض القيمة', 'cancelled' => 'أُلغي قبل وصوله'])
@foreach (['waiting' => 'تنتظر قرارك', 'mine' => 'طلباتي', 'rest' => 'للعلم'] as $key => $name)
@continue($groups[$key]->isEmpty() && $key !== 'waiting')
<section class="grp"><h2>{{ __($name) }}</h2>
@if ($groups[$key]->isEmpty())<p class="note">{{ __('لا شيء ينتظر قرارك الآن.') }}</p>@endif
<div class="asks">
@foreach ($groups[$key] as $r)
<article class="ask" id="c{{ $r->id }}"><div class="who"><h3><a href="{{ route('families.show', $r->household) }}">{{ $r->person ? $r->person->first_name.' '.$r->person->last_name : __('عائلة :name', ['name' => $r->household->title()]) }}</a></h3><span class="badge {{ $r->status }}">{{ __($status[$r->status]) }}</span></div>
<p class="note">{{ __($r->user->name) }}{{ $sep }}{{ __($r->program->name) }}{{ $sep }}{{ __($r->household->city) }}{{ $sep }}<span dir="ltr">{{ $r->created_at->format('Y-m-d H:i') }}</span></p>
<div class="vs"><div>{{ \App\Services\SharedEdits::label($r->field) }} {{ $r->status === 'pending' ? __('الآن') : __('قبل') }}<b dir="auto">{{ $r->old_value ?: '—' }}</b></div><div class="{{ $r->status === 'pending' ? '' : 'new' }}">{{ $r->status === 'pending' ? __('المقترح') : __('المطلوب') }}<b dir="auto">{{ $r->new_value }}</b></div></div>
@if ($r->deliveries->isNotEmpty())<p class="note">@foreach ($r->deliveries->groupBy('program_id') as $list){{ __($list->last()->program->name) }}: <b @class(['bad' => in_array($list->last()->status, ['conflict', 'refused'])])>{{ __($went[$list->last()->status]) }}</b>@unless ($loop->last){{ $sep }}@endunless @endforeach</p>@endif
@if ($r->decider)<p class="note">{{ __('قرار :name', ['name' => __($r->decider->name)]) }}{{ $sep }}<span dir="ltr">{{ $r->decided_at->format('Y-m-d H:i') }}</span></p>@endif
<div class="acts">
@if ($edits->canDecide(auth()->user(), $r))<form method="post" action="{{ route('changes.decide', $r) }}" class="acts">@csrf<button class="btn" name="answer" value="yes">{{ __('أكّد التعديل') }}</button><button class="quiet" name="answer" value="no">{{ __('ارفض') }}</button></form>@endif
@if ($edits->canTakeBack(auth()->user(), $r))<form method="post" action="{{ route('changes.take-back', $r) }}">@csrf<button class="quiet">{{ $r->status === 'pending' ? __('ألغِ الطلب') : __('تراجع') }}</button></form>@endif
</div>
@if ($r->comments->isNotEmpty() || $r->status === 'pending')
<div class="talk"><ul>@foreach ($r->comments as $c)<li><b>{{ __($c->user->name) }}</b> <small dir="ltr">{{ $c->created_at->format('Y-m-d H:i') }}</small><br>{{ $c->body }}</li>@endforeach</ul>
@if ($r->status === 'pending')<form method="post" action="{{ route('changes.comment', $r) }}">@csrf<input class="in" name="body" maxlength="500" aria-label="{{ __('تعليق') }}" placeholder="{{ __('تعليق') }}" autocomplete="off"><button class="quiet">{{ __('أرسل') }}</button></form>@error('body', "comment{$r->id}")<p class="err" role="alert">{{ $message }}</p>@enderror @endif</div>
@endif
</article>
@endforeach
</div></section>
@endforeach
</x-page>
