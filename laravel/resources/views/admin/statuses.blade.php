@extends('layouts.app')
@section('title', 'Status & alur')
@php use App\Enums\StatusCategory; @endphp
@section('content')
@include('admin.partials.tabs')
<p class="muted" style="margin:-4px 0 12px;font-size:12.5px">Setiap tim punya alur status sendiri. Status menjadi kolom di papan tim, berurutan dari atas ke bawah. Aturan SLA mengikuti <b>kategori</b>, bukan nama status.</p>
<div class="tpick" role="tablist" aria-label="Pilih tim">
    @foreach ($teams as $t)
        <a class="chip {{ $t->is($team) ? 'on' : '' }}" href="{{ route('admin.teams.statuses.edit', $t) }}">{{ $t->name }} <b>{{ $t->statuses_count }}</b></a>
    @endforeach
</div>
<div class="flow">
    @foreach ($team->statuses as $status)
        @unless ($loop->first)<x-icon name="arrow" :size="13" />@endunless
        <x-badge.status :status="$status" />
    @endforeach
</div>
<form class="card tablewrap" method="POST" action="{{ route('admin.teams.statuses.update', $team) }}" data-status-editor>
    @csrf @method('PUT')
    <table class="st-tbl">
        <thead><tr><th style="width:1%">Urutan</th><th style="width:1%">Warna</th><th>Nama status</th><th>Kategori</th><th>Tiket</th><th style="width:1%">Hapus</th></tr></thead>
        <tbody data-rows>
            @foreach ($team->statuses as $i => $status)
                @php $count = $ticketCounts[$status->id] ?? 0; @endphp
                <tr data-row>
                    <td><div class="ord"><button type="button" class="iconbtn" data-move="-1" aria-label="Naikkan"><x-icon name="up" :size="14" /></button><button type="button" class="iconbtn" data-move="1" aria-label="Turunkan"><x-icon name="down" :size="14" /></button></div></td>
                    <td><input type="hidden" name="statuses[{{ $i }}][id]" value="{{ $status->id }}"><input type="color" name="statuses[{{ $i }}][color]" value="{{ $status->color }}" aria-label="Warna"></td>
                    <td><input class="input" name="statuses[{{ $i }}][label]" value="{{ $status->label }}" maxlength="50" required aria-label="Nama status" style="max-width:260px"></td>
                    <td><select class="input" name="statuses[{{ $i }}][category]" style="max-width:220px" aria-label="Kategori">
                        @foreach (StatusCategory::cases() as $category)<option value="{{ $category->value }}" @selected($status->category === $category)>{{ $category->label() }}</option>@endforeach
                    </select></td>
                    <td class="cnt">{{ $count }}</td>
                    <td><label class="del-st"><input type="checkbox" name="statuses[{{ $i }}][delete]" value="1" data-delete aria-label="Hapus status {{ $status->label }}">
                        @if ($count)
                            <select class="input" name="statuses[{{ $i }}][move_to]" data-move-target hidden aria-label="Pindahkan {{ $count }} tiket ke">
                                @foreach ($team->statuses->where('id', '!=', $status->id) as $other)<option value="{{ $other->id }}" @selected($other->category === $status->category)>Pindahkan {{ $count }} tiket ke {{ $other->label }}</option>@endforeach
                            </select>
                        @endif
                    </label></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <template data-new-row>
        <tr data-row>
            <td><div class="ord"><button type="button" class="iconbtn" data-move="-1" aria-label="Naikkan"><x-icon name="up" :size="14" /></button><button type="button" class="iconbtn" data-move="1" aria-label="Turunkan"><x-icon name="down" :size="14" /></button></div></td>
            <td><input type="color" name="statuses[__i__][color]" value="#8B5CF6" aria-label="Warna"></td>
            <td><input class="input" name="statuses[__i__][label]" value="Status baru" maxlength="50" required aria-label="Nama status" style="max-width:260px"></td>
            <td><select class="input" name="statuses[__i__][category]" style="max-width:220px" aria-label="Kategori">@foreach (StatusCategory::cases() as $category)<option value="{{ $category->value }}" @selected($category === StatusCategory::Active)>{{ $category->label() }}</option>@endforeach</select></td>
            <td class="cnt"><span class="muted">baru</span></td>
            <td><button type="button" class="iconbtn" data-remove-new aria-label="Hapus status"><x-icon name="x" :size="16" /></button></td>
        </tr>
    </template>
    <div class="m-f" style="justify-content:space-between;border-radius:0 0 10px 10px"><button type="button" class="btn" data-add-row><x-icon name="plus" :size="14" /> Tambah status</button><span class="acts"><a class="btn" href="{{ route('admin.teams.statuses.edit', $team) }}">Batal</a><button class="btn primary">Simpan status tim {{ $team->name }}</button></span></div>
</form>
<div class="cats">
    @foreach (StatusCategory::cases() as $category)
        <div class="card c"><b>{{ $category->label() }}</b><span>{{ match ($category) {
            StatusCategory::Open => 'SLA berjalan. Status pertama di kategori ini jadi status awal tiket baru.',
            StatusCategory::Active => 'SLA berjalan.',
            StatusCategory::Paused => 'SLA dijeda. Wajib isi alasan.',
            StatusCategory::Done => 'SLA berhenti. Wajib isi catatan penyelesaian. Dihitung sebagai tiket tertutup.',
        } }}</span></div>
    @endforeach
</div>
@endsection
