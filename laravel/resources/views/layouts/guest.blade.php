<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="login"><div class="lg-wrap">
    @yield('content')
    <p class="lg-foot">Aplikasi internal · PT. Info Solusindo Data Utama</p>
</div></div>
<div id="toast-root">
    @if (session('status'))
        <div class="toast"><x-icon name="check" :size="15" :stroke="2.6" /><span>{{ session('status') }}</span></div>
    @endif
</div>
</body>
</html>
