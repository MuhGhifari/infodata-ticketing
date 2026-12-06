@extends('layouts.app')
@section('title', 'Kode tiket')
@php use App\Enums\TicketType; use App\Support\TicketCode\TicketCodeFormat; @endphp
@section('content')
@include('admin.partials.tabs')
<div class="g2b">
    <form class="card" method="POST" action="{{ route('admin.ticket-code.update') }}" data-code-form data-preview-url="{{ route('admin.ticket-code.preview') }}">
        @csrf @method('PUT')
        <div class="card-h"><div><h3>Format kode tiket</h3><div class="sub">Dipakai untuk tiket baru. Nomor tiket yang sudah ada tidak berubah.</div></div></div>
        <div class="card-b code-f">
            <label class="fl">Pola kode<input class="input mono" name="pattern" value="{{ old('pattern', $format->pattern) }}" maxlength="100" spellcheck="false" autocomplete="off" data-code-pattern></label>
            <div class="tok">
                @foreach (TicketCodeFormat::TOKENS as $token => $description)
                    <button type="button" class="chip sm" data-token="{{ $token }}" title="{{ $description }}"><code>{{ '{'.$token.'}' }}</code></button>
                @endforeach
            </div>
            <p class="hint"><span>Klik bagian di atas untuk menyisipkannya. Pemisah yang boleh dipakai: <code>-</code> <code>_</code> <code>.</code></span></p>
            <label class="fl" style="max-width:220px">Jumlah digit nomor urut<input class="input" type="number" min="1" max="{{ TicketCodeFormat::MAX_DIGITS }}" name="digits" value="{{ old('digits', $format->digits) }}"></label>
            <div class="fl">Kode per jenis tiket
                <div class="pfx">
                    @foreach (TicketType::cases() as $type)
                        <label><x-badge.type :type="$type" /><input class="input mono" name="prefixes[{{ $type->value }}]" value="{{ old("prefixes.{$type->value}", $format->prefixFor($type)) }}" maxlength="{{ TicketCodeFormat::MAX_PREFIX_LENGTH }}" aria-label="Kode {{ $type->label() }}" data-uppercase></label>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="m-f" style="border-radius:0 0 10px 10px"><a class="btn" href="{{ route('admin.ticket-code.edit') }}">Batal</a><button class="btn primary">Simpan format</button></div>
    </form>
    <div style="display:flex;flex-direction:column;gap:16px">
        <div class="card"><div class="card-h"><div><h3>Pratinjau</h3><div class="sub">Kode tiket berikutnya jika dibuat hari ini</div></div></div>
            <div class="card-b" data-code-preview>
                <table class="tbl cd-tbl"><tbody>
                    @foreach (TicketType::cases() as $type)
                        <tr><td><x-badge.type :type="$type" /></td><td><code data-code-for="{{ $type->value }}">{{ $preview[$type->value] }}</code></td></tr>
                    @endforeach
                </tbody></table>
                <p class="hint" data-code-error style="color:var(--bad)" hidden></p>
                @if ($previewTeam)<p class="hint" style="margin-top:8px">Contoh <code>{TIM}</code> memakai tim {{ $previewTeam->name }} ({{ $previewTeam->code }}).</p>@endif
            </div>
        </div>
        <div class="card"><div class="card-h"><h3>Cara kerja nomor urut</h3></div><div class="card-b rules small">
            <div><b>{NO}</b> dihitung terpisah untuk setiap kombinasi bagian lain kode. Contoh: dengan <code>{JENIS}-{YYYY}-{NO}</code>, nomor Insiden dan Permintaan berjalan sendiri-sendiri dan mulai lagi dari 1 setiap tahun.</div>
            <div>Tanggal diambil dari waktu tiket dibuat, dan <b>{TIM}</b> dari tim awal tiket. Kode tidak berubah jika tiket dipindah tim.</div>
            <div>Kode tiket dipakai di URL, jadi tanda <code>/</code> dan spasi tidak diperbolehkan.</div>
        </div></div>
    </div>
</div>
@endsection
