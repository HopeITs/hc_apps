<form method="post" action="{{ route('preferences') }}">@csrf<p>{{ __('اللغة') }}</p><div class="seg full">
@foreach (['ar' => 'العربية', 'en' => 'English'] as $k => $n)<button name="locale" value="{{ $k }}" lang="{{ $k }}" aria-pressed="{{ app()->getLocale() === $k ? 'true' : 'false' }}">{{ $n }}</button>@endforeach
</div></form>
<form method="post" action="{{ route('preferences') }}">@csrf<p>{{ __('المظهر') }}</p><div class="seg full">
@foreach (['auto' => __('تلقائي'), 'light' => __('فاتح'), 'dark' => __('داكن')] as $k => $n)<button name="theme" value="{{ $k }}" aria-pressed="{{ ($theme ?? 'auto') === $k ? 'true' : 'false' }}">{{ $n }}</button>@endforeach
</div></form>
