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
<div class="app">
    @include('partials.sidebar')
    <div class="scrim" data-side-close></div>
    <div class="main">
        @include('partials.topbar')
        <main id="view">
            @yield('content')
        </main>
    </div>
</div>
<div id="drawer-root"></div>
<div id="modal-root"></div>
<div id="pick-root"></div>
<div id="toast-root">
    @if (session('status'))
        <div class="toast"><x-icon name="check" :size="15" :stroke="2.6" /><span>{{ session('status') }}</span></div>
    @endif
</div>
@include('tickets.partials.status-dialog')
</body>
</html>
