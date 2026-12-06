@extends('layouts.app')
@section('title', 'Pengguna')
@php use App\Enums\Role; @endphp
@section('content')
@include('admin.partials.tabs')
@if (session('temporary_password'))
    <div class="warnbox" style="margin-bottom:14px"><x-icon name="lock" /><div>Password sementara untuk <b>{{ session('temporary_password')['user'] }}</b>: <code class="temp-pw">{{ session('temporary_password')['password'] }}</code><br>Berikan ke pengguna secara langsung. Password ini hanya ditampilkan sekali, dan harus diganti saat pertama masuk.</div></div>
@endif
<div class="card tablewrap">
    <table class="tbl" style="min-width:760px">
        <thead><tr><th>Nama</th><th>Username</th><th>Email</th><th>Peran</th><th>Tim</th><th>Tiket aktif</th><th>Status</th><th></th></tr></thead>
        <tbody>
            @foreach ($users as $user)
                <tr>
                    <td><x-who :user="$user" :size="28" /></td>
                    <td><code style="font-size:12px">{{ $user->username }}</code></td>
                    <td class="muted">{{ $user->email }}</td>
                    <td><span class="badge {{ $user->role === Role::Admin ? 'pr-P1' : ($user->role === Role::Lead ? 'ty-CHG' : 'st') }}">{{ $user->role->label() }}</span></td>
                    <td>{{ $user->teams->pluck('name')->implode(', ') ?: '—' }}</td>
                    <td>{{ $user->active_tickets_count }}</td>
                    <td>@if ($user->is_active)<span class="badge sla-ok">Aktif</span>@else<span class="badge st">Nonaktif</span>@endif</td>
                    <td style="width:1%"><details class="row-edit"><summary class="btn sm">Ubah</summary>
                        <div class="card row-panel">
                            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="manage-f">
                                @csrf @method('PUT')
                                @include('admin.partials.user-fields', ['user' => $user])
                                <div class="acts" style="justify-content:flex-end"><button class="btn primary sm">Simpan</button></div>
                            </form>
                            <form method="POST" action="{{ route('admin.users.update', $user) }}" style="margin-top:10px;border-top:1px solid var(--line-2);padding-top:10px">
                                @csrf @method('PUT')
                                <input type="hidden" name="reset_password" value="1">
                                <button class="btn sm"><x-icon name="lock" :size="13" /> Reset password</button>
                            </form>
                        </div>
                    </details></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<details class="card add-user" style="margin-top:16px">
    <summary class="card-h" style="cursor:pointer"><h3><x-icon name="plus" :size="15" /> Tambah pengguna</h3></summary>
    <form method="POST" action="{{ route('admin.users.store') }}" class="card-b manage-f" style="max-width:520px">
        @csrf
        @include('admin.partials.user-fields', ['user' => null])
        <p class="hint">Password sementara dibuat otomatis dan ditampilkan sekali setelah disimpan.</p>
        <div class="acts"><button class="btn primary">Buat pengguna</button></div>
    </form>
</details>
@endsection
