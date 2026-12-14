@extends('layouts.app')
@section('title', 'Kebijakan SLA')
@php use App\Enums\Priority; use App\Enums\SlaUnit; @endphp
@section('content')
@include('admin.partials.tabs')
@php $examples = ['P1' => 'Layanan produksi mati', 'P2' => 'Fungsi utama terganggu', 'P3' => 'Permintaan / gangguan biasa', 'P4' => 'Minor atau kosmetik']; @endphp
<div class="g2b">
    <form class="card" method="POST" action="{{ route('admin.sla.update') }}">
        @csrf @method('PUT')
        <div class="card-h"><div><h3>Kebijakan SLA per prioritas</h3><div class="sub">Berlaku untuk semua tim. Batas SLA tiket baru dihitung dari sini.</div></div></div>
        <div class="tablewrap"><table class="sla-tbl" style="min-width:520px">
            <thead><tr><th>Prioritas</th><th>Target penyelesaian</th><th>Contoh kasus</th></tr></thead>
            <tbody>
                @foreach (Priority::cases() as $priority)
                    @php $policy = $policies[$priority->value] ?? null; @endphp
                    <tr><td><x-badge.priority :priority="$priority" /></td>
                        <td><div class="inp"><input class="input" type="number" min="1" max="1000" name="policies[{{ $priority->value }}][amount]" value="{{ old("policies.{$priority->value}.amount", $policy?->amount) }}" aria-label="Jumlah {{ $priority->label() }}">
                            <select class="input" name="policies[{{ $priority->value }}][unit]" aria-label="Satuan {{ $priority->label() }}">
                                @foreach (SlaUnit::cases() as $unit)<option value="{{ $unit->value }}" @selected($policy?->unit === $unit)>{{ $unit->label() }}</option>@endforeach
                            </select></div></td>
                        <td class="muted">{{ $examples[$priority->value] }}</td></tr>
                @endforeach
            </tbody>
        </table></div>
        <div class="m-f" style="border-radius:0 0 10px 10px"><a class="btn" href="{{ route('admin.sla.edit') }}">Batal</a><button class="btn primary">Simpan kebijakan</button></div>
    </form>
    <div style="display:flex;flex-direction:column;gap:16px">
        <div class="card"><div class="card-h"><h3>Aturan SLA</h3></div><div class="card-b rules">
            <div class="rl"><div>Jeda SLA di status kategori Menunggu<small>Waktu menunggu tidak dihitung ke SLA</small></div><b style="font-size:13px">{{ config('ticketing.pause_sla_in_waiting') ? 'Aktif' : 'Nonaktif' }}</b></div>
            <div class="rl"><div>Peringatan "Hampir lewat"<small>Saat waktu SLA terpakai mencapai</small></div><b style="font-size:13px">{{ round(config('ticketing.at_risk_ratio') * 100) }}%</b></div>
            <div class="rl"><div>Jam kerja<small>Dipakai untuk prioritas dengan satuan hari kerja</small></div><b style="font-size:13px">Sen–Jum, {{ str_replace(':', '.', config('ticketing.business_hours.start')) }}–{{ str_replace(':', '.', config('ticketing.business_hours.end')) }} WIB</b></div>
            <p class="hint">Diatur di <code>config/ticketing.php</code>.</p>
        </div></div>
        <div class="card"><div class="card-h"><h3>Hari libur</h3></div><div class="card-b" style="padding-top:4px">
            @forelse ($holidays as $holiday)
                <div class="hol" @if ($loop->first) style="border-top:0" @endif><span>{{ $holiday->date->translatedFormat('l, j M Y') }}</span><span class="muted" style="display:flex;gap:6px;align-items:center">{{ $holiday->name }}
                    <form method="POST" action="{{ route('admin.holidays.destroy', $holiday) }}">@csrf @method('DELETE')<button class="iconbtn sm" title="Hapus" aria-label="Hapus {{ $holiday->name }}"><x-icon name="x" :size="13" /></button></form></span></div>
            @empty
                <p class="hint">Belum ada hari libur.</p>
            @endforelse
            <form method="POST" action="{{ route('admin.holidays.store') }}" class="hol-add">
                @csrf
                <input class="input" type="date" name="date" required aria-label="Tanggal">
                <input class="input" name="name" placeholder="Nama hari libur" required maxlength="100" aria-label="Nama hari libur">
                <button class="btn sm"><x-icon name="plus" :size="13" /> Tambah</button>
            </form>
        </div></div>
    </div>
</div>
@endsection
