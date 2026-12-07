<nav>
    <x-nav-link :href="route('home')">{{ __('Home') }}</x-nav-link>
    <a href="/about">About</a>
    <a href="{{ url('/contact') }}" aria-label="Contact us"><svg></svg></a>
    <a href="{{ action([App\Http\Controllers\HelpController::class, 'index']) }}">Help</a>
    <a href="{{ $dynamicUrl }}">Dynamic</a>
    <a href="{{ route($name) }}">Dynamic route</a>
    <a href="https://example.com">External</a>
    <a href="#top">Top</a>
    {{-- <a href="{{ route('hidden') }}">Commented</a> --}}
    <!-- <a href="/html-comment">Commented</a> -->
    @verbatim
        <a href="/verbatim">Verbatim</a>
    @endverbatim
    @auth
        @include('partials.user-menu')
        <a href="{{ route('dashboard') }}">Dashboard</a>
    @else
        <a href="{{ route('login') }}">Log in</a>
    @endauth
    @guest('admin')
        <a
            class="a > b"
            href="{{ route('register', ['ref' => 'nav']) }}"
        >
            Register
        </a>
    @endguest
</nav>
@yield('content')
