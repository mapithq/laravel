<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>@yield('title', 'Shop')</title>
</head>
<body>
    <nav>
        <a href="{{ route('home') }}">Shop</a>
    </nav>

    @if (session('status'))
        <p class="status">{{ session('status') }}</p>
    @endif

    <main>
        @yield('content')
    </main>
</body>
</html>
