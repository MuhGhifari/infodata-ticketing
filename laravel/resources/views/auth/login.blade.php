@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<form class="card lg-card lg-form" method="POST" action="{{ route('login.store') }}" novalidate>
    @csrf
    <div class="lg-head"><img src="{{ asset('images/infodata-logo.jpg') }}" alt="Info Data"><div class="co">PT. Info Solusindo Data Utama</div></div>
    <h1>Masuk</h1>
    <p class="sub">Gunakan akun yang diberikan Admin.</p>
    <label class="fl">Username atau email<input class="input" name="login" value="{{ old('login') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus></label>
    <label class="fl">Password<span class="pwwrap"><input class="input" name="password" type="password" autocomplete="current-password" required><button type="button" class="iconbtn" data-toggle-password aria-label="Tampilkan password"><x-icon name="eye" :size="17" /></button></span></label>
    <div class="lg-row"><label><input type="checkbox" name="remember" value="1" @checked(old('remember', true))> Ingat saya</label></div>
    <div class="lg-err" role="alert">{{ $errors->first('login') ?: $errors->first('password') }}</div>
    <button class="btn primary">Masuk</button>
    <p class="lg-help">Lupa password? Hubungi Admin untuk reset password.</p>
</form>
@endsection
