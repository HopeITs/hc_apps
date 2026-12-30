<x-page :title="__('الدخول')" bare>
<div class="login"><div>
 <img class="logo-l" src="{{ asset('brand/hope-center.svg') }}" alt="{{ __('مركز الرجاء المسيحي') }}"><img class="logo-d" src="{{ asset('brand/hope-center-white.svg') }}" alt="{{ __('مركز الرجاء المسيحي') }}">
 <form class="panel" method="post" action="{{ route('login') }}">@csrf
  <h1>{{ __('خدمات مركز الرجاء') }}</h1>
  <div><label for="username">{{ __('اسم المستخدم') }}</label><input class="in" id="username" name="username" dir="ltr" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" required autofocus @if ($errors->any()) aria-invalid="true" aria-describedby="login-error" @endif></div>
  <div><label for="password">{{ __('كلمة المرور') }}</label><input class="in" id="password" name="password" type="password" dir="ltr" autocomplete="current-password" required></div>
  @if ($errors->any())<p class="err" id="login-error" role="alert">{{ $errors->first() }}</p>@endif
  <button class="btn">{{ __('ادخل') }}</button>
 </form>
 <div class="prefs"><x-prefs/></div>
</div></div>
</x-page>
