@extends('layouts.guest')
@section('content')
<div class="card lg-card lg-form" role="alert">
    <div class="lg-head"><img src="{{ asset('images/infodata-logo.jpg') }}" alt="Info Data"><div class="co">PT. Info Solusindo Data Utama</div></div>
    <p class="err-code">@yield('code')</p>
    <h1>@yield('heading')</h1>
    <p class="sub">@yield('message')</p>
    <div class="err-actions">
        <a class="btn" href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}">Kembali</a>
        <a class="btn primary" href="{{ url('/') }}">Ke dashboard</a>
    </div>
</div>
@endsection
