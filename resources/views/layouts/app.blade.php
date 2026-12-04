<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="{{ auth()->user()?->theme ?? 'light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- PWA Manifest & Theme -->
    <meta name="theme-color" content="#0d6efd">
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/svg+xml" href="/icon.svg">
    <link rel="apple-touch-icon" href="/icon.svg">
    @auth
        <meta name="user-key" content="{{ Auth::id() }}">
    @endauth

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Scripts -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body @auth style="{{ auth()->user()->preferenceStyle() }}" @endauth>
    <div id="app">
        <nav class="navbar navbar-expand-md bg-body shadow-sm">
            <div class="container">
                <a class="navbar-brand" href="{{ route('home', [], false) }}">
                    {{ config('app.name', 'Laravel') }}
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <!-- Left Side Of Navbar -->
                    <ul class="navbar-nav me-auto">

                    </ul>

                    <!-- Right Side Of Navbar -->
                    <ul class="navbar-nav ms-auto">
                        <!-- Authentication Links -->
                        @guest
                            @if (Route::has('login'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('login', [], false) }}">{{ __('Login') }}</a>
                                </li>
                            @endif

                            @if (Route::has('register'))
                                <li class="nav-item">
                                    <a class="nav-link" href="{{ route('register', [], false) }}">{{ __('Register') }}</a>
                                </li>
                            @endif
                        @else
                            <li class="nav-item dropdown">
                                <a id="navbarDropdown" class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
                                    @if (Auth::user()->avatar_url)
                                        <img src="{{ Auth::user()->avatar_url }}" alt="" class="rounded-circle" width="28" height="28" style="object-fit: cover;">
                                    @endif
                                    {{ Auth::user()->name }}
                                </a>

                                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <a class="dropdown-item" href="{{ route('profile.show', [], false) }}">{{ __('Profile') }}</a>
                                    <a class="dropdown-item" href="{{ route('preferences.edit', [], false) }}">{{ __('Preferences') }}</a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item" href="{{ route('logout', [], false) }}"
                                       onclick="event.preventDefault();
                                                     document.getElementById('logout-form').submit();">
                                        {{ __('Logout') }}
                                    </a>

                                    <form id="logout-form" action="{{ route('logout', [], false) }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </div>
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </nav>

        <main class="app-main py-4">
            @auth
                <div class="container">
                    @if (session('verified'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ __('Your email address has been verified!') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
                        </div>
                    @endif

                    @if (! Auth::user()->hasVerifiedEmail())
                        <div class="alert alert-warning d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 shadow-sm" role="alert">
                            <div>
                                <strong>{{ __('Email verification required:') }}</strong>
                                {{ __('Please verify your email address (:email) using the activation link sent to your inbox.', ['email' => Auth::user()->email]) }}
                                @if (session('resent'))
                                    <span class="d-block mt-1 text-success fw-semibold">
                                        {{ __('A fresh verification link has been sent to your email address.') }}
                                    </span>
                                @endif
                            </div>
                            <form class="d-inline flex-shrink-0" method="POST" action="{{ route('verification.resend', [], false) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-dark">
                                    {{ __('Resend Verification Email') }}
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @endauth

            @yield('content')
        </main>

        <div id="app-toast-container" class="toast-container position-fixed top-0 end-0 p-3" aria-live="polite" aria-atomic="true"></div>
    </div>

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js', { scope: '/' })
                    .catch(err => console.warn('ServiceWorker registration failed:', err));
            });
        }
    </script>
</body>
</html>