@extends('layouts.app')
@section('title', 'Buat Tiket')
@php
    use App\Enums\Priority;
    use App\Enums\TicketType;
    use App\Support\Sla\SlaCalculator;

    $calc = app(SlaCalculator::class);
    $colors = ['P1' => 'var(--p1)', 'P2' => 'var(--p2)', 'P3' => 'var(--p3)', 'P4' => 'var(--p4)'];
    $examples = ['P1' => 'Layanan produksi mati', 'P2' => 'Fungsi utama terganggu', 'P3' => 'Permintaan / gangguan biasa', 'P4' => 'Minor atau kosmetik'];
    $selectedType = old('type', TicketType::Incident->value);
    $selectedPriority = old('priority', Priority::Medium->value);
    $selectedTeam = old('team', $selectedTeam?->code);
@endphp
@section('content')
@fragment('form')
<form class="mform card create-form" method="POST" action="{{ route('tickets.store') }}" data-create-form>
    @csrf
    <header class="m-h"><div><h2>Buat Tiket Baru</h2><p class="muted">Isi data kasus. Batas SLA dihitung otomatis dari prioritas.</p></div><a class="iconbtn" href="{{ url()->previous() }}" data-modal-close aria-label="Tutup"><x-icon name="x" :size="18" /></a></header>
    <div class="m-b">
        @if ($errors->any())<div class="errbox">{{ $errors->first() }}</div>@endif
        <label class="fl"><span>Judul <span class="req" aria-hidden="true">*</span></span><input class="input" name="title" value="{{ old('title') }}" required maxlength="200" placeholder="Contoh: Koneksi VPN kantor cabang Bandung terputus" autofocus></label>
        <div class="fl">Jenis
            <div class="seg">
                @foreach (TicketType::cases() as $type)
                    <label><input type="radio" name="type" value="{{ $type->value }}" data-hint="{{ $type->hint() }} · {{ $stepCounts[$type->value] ?? 0 }} langkah pengerjaan dibuat otomatis." @checked($selectedType === $type->value)><span>{{ $type->label() }}</span></label>
                @endforeach
            </div>
            <p class="hint" data-type-hint>{{ TicketType::from($selectedType)->hint() }} · {{ $stepCounts[$selectedType] ?? 0 }} langkah pengerjaan dibuat otomatis.</p>
        </div>
        <div class="two">
            <label class="fl">Tim
                <select class="input" name="team" data-picker="Tim" data-search data-team-select>
                    @foreach ($teams as $team)
                        <option value="{{ $team->code }}" data-color="{{ $team->color }}" data-sub="{{ $team->members->count() }} anggota" @selected($selectedTeam === $team->code)>{{ $team->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="fl">Penanggung jawab
                <select class="input" name="assignee_id" data-picker="Penanggung jawab" data-search data-assignee-select>
                    <option value="">Tentukan nanti</option>
                    @foreach ($teams as $team)
                        @foreach ($team->members->sortBy('name') as $member)
                            <option value="{{ $member->id }}" data-team="{{ $team->code }}" data-sub="{{ $member->role->label() }}" data-avatar="{{ $member->id }}" @selected((string) old('assignee_id') === (string) $member->id && $selectedTeam === $team->code) @if ($selectedTeam !== $team->code) hidden disabled @endif>{{ $member->name }}</option>
                        @endforeach
                    @endforeach
                </select>
            </label>
        </div>
        <div class="fl">Prioritas
            <div class="seg">
                @foreach (Priority::cases() as $priority)
                    <label title="{{ $examples[$priority->value] }}"><input type="radio" name="priority" value="{{ $priority->value }}" data-due="{{ $calc->dueAt($priority, now())->timezone(config('app.timezone'))->translatedFormat('l, j F Y H.i') }}" data-target="{{ $calc->targetLabel($priority) }}" @checked($selectedPriority === $priority->value)><span><span class="pd"><i style="background:{{ $colors[$priority->value] }}"></i>{{ $priority->label() }}</span><small>SLA {{ $calc->targetLabel($priority) }}</small></span></label>
                @endforeach
            </div>
        </div>
        <div class="slaprev"><x-icon name="clock" /><span data-sla-preview>Batas SLA: <b>{{ $calc->dueAt(Priority::from($selectedPriority), now())->timezone(config('app.timezone'))->translatedFormat('l, j F Y H.i') }} WIB</b> ({{ $calc->targetLabel(Priority::from($selectedPriority)) }})</span></div>
        <label class="fl">Deskripsi <textarea class="input" name="description" rows="5" required maxlength="10000" placeholder="Gejala, dampak ke user/layanan, sejak kapan, dan langkah yang sudah dicoba.">{{ old('description') }}</textarea></label>
    </div>
    <footer class="m-f"><a class="btn" href="{{ url()->previous() }}" data-modal-close>Batal</a><button class="btn primary"><x-icon name="plus" :size="15" /> Buat Tiket</button></footer>
</form>
@endfragment
@endsection
