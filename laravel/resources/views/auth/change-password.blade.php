@extends('layouts.guest')
@section('title', 'Ganti password')
@section('content')
<form class="card lg-card lg-form" method="POST" action="{{ route('password.update') }}" novalidate>
    @csrf
    @method('PUT')
    <div class="lg-head"><img src="{{ asset('images/infodata-logo.jpg') }}" alt="Info Data"><div class="co">PT. Info Solusindo Data Utama</div></div>
    <h1>Ganti password</h1>
    <p class="sub">
        @if (auth()->user()->must_change_password)
            Anda masuk dengan password sementara. Buat password baru sebelum melanjutkan.
        @else
            Minimal 10 karakter, berisi huruf dan angka.
        @endif
    </p>
    <label class="fl">Password saat ini<input class="input" name="current_password" type="password" autocomplete="current-password" required autofocus></label>
    <label class="fl">Password baru<input class="input" name="password" type="password" autocomplete="new-password" required></label>
    <label class="fl">Ulangi password baru<input class="input" name="password_confirmation" type="password" autocomplete="new-password" required></label>
    <div class="lg-err" role="alert">{{ $errors->first('current_password') ?: $errors->first('password') }}</div>
    <button class="btn primary">Simpan password</button>
    <p class="lg-help">
        @unless (auth()->user()->must_change_password)
            <a href="{{ route('dashboard') }}">Kembali ke dashboard</a> ·
        @endunless
        <button form="logout-form" class="btn ghost sm" type="submit">Keluar</button>
    </p>
</form>
<form id="logout-form" method="POST" action="{{ route('logout') }}">@csrf</form>
@endsection
