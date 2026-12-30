@props(['title', 'page' => '', 'data' => null, 'bare' => false])
@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}" data-theme="{{ $theme ?? 'auto' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex">
<title>{{ $title }} | {{ __('خدمات مركز الرجاء') }}</title>
<link rel="icon" href="{{ asset('brand/hope-center.svg') }}" type="image/svg+xml">
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-page="{{ $page }}">
<a class="skip" href="#main">{{ __('إلى المحتوى') }}</a>
@if (config('hope.data_notice') === 'synthetic')
<p class="notice">{{ __('نسخة تجريبية: أسماء العائلات مخترعة، والأرقام المجمّعة من نسخ الأنظمة.') }}</p>
@elseif (config('hope.data_notice') === 'copy')
<p class="notice">{{ __('نسخة محلية ببيانات عائلات حقيقية: لا تُصوّر ولا تُشارك خارج هذا الجهاز.') }}</p>
@endif
@unless ($bare)
<header class="top"><div class="wrap">
 <a href="{{ route('home') }}"><img class="logo-l" src="{{ asset('brand/hope-center.svg') }}" alt="{{ __('مركز الرجاء المسيحي') }}"><img class="logo-d" src="{{ asset('brand/hope-center-white.svg') }}" alt="{{ __('مركز الرجاء المسيحي') }}"></a>
 <nav class="nav" aria-label="{{ __('الصفحات') }}">
  @can('see-board')
  <a href="{{ route('board') }}" @if (in_array($page, ['board', 'study-zone'])) aria-current="page" @endif>{{ __('لوحة الإدارة') }}</a>
  <a href="{{ route('reports') }}" @if ($page === 'reports') aria-current="page" @endif>{{ __('التقارير') }}</a>
  @endcan
  @can('see-names')
  <a href="{{ route('families') }}" @if ($page === 'families') aria-current="page" @endif>{{ __('سجل العائلات') }}</a>
  <a href="{{ route('changes') }}" @if ($page === 'changes') aria-current="page" @endif>{{ __('طلبات التعديل') }}@if ($n = app(\App\Services\SharedEdits::class)->waiting(auth()->user())) <b class="badge pending" aria-label="{{ __('تنتظر قرارك') }}: {{ $n }}">{{ $n }}</b>@endif</a>
  @if (app(\App\Services\Registry\Reviews::class)->mayReview(auth()->user()))<a href="{{ route('matches') }}" @if ($page === 'matches') aria-current="page" @endif>{{ __('التطابقات') }}</a>@endif
  @endcan
  <a href="{{ route('programs') }}" @if ($page === 'programs') aria-current="page" @endif>{{ __('البرامج') }}</a>
 </nav>
 <details class="me"><summary><span>{{ __(auth()->user()->name) }}</span></summary><div class="menu"><x-prefs/><form method="post" action="{{ route('logout') }}">@csrf<button class="quiet">{{ __('تسجيل الخروج') }}</button></form></div></details>
</div></header>
@endunless
<main class="wrap" id="main" tabindex="-1">
@if (session('notice'))
<div class="said" role="status"><span>{{ session('notice') }}</span>@if (session('undo'))<form method="post" action="{{ route('changes.take-back', session('undo')) }}">@csrf<button>{{ __('تراجع') }}</button></form>@endif</div>
@endif
{{ $slot }}
</main>
@if ($data)
<script type="application/json" id="board-data">{!! Js::encode($data + ['deskUrl' => route('desk'), 'boardUrl' => route('board'), 'reportsUrl' => route('reports'), 'studyUrl' => route('study-zone'), 'brand' => asset('brand')]) !!}</script>
@if ($locale !== 'ar')
<script type="application/json" id="words">{!! Js::encode(json_decode(file_get_contents(lang_path("$locale.json")))) !!}</script>
@endif
<div id="toast" role="status"></div>
@endif
</body>
</html>
