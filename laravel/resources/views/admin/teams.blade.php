@extends('layouts.app')
@section('title', 'Tim')
@section('content')
@include('admin.partials.tabs')
<div class="teams">
    @foreach ($teams as $team)
        @php $lead = $team->members->firstWhere('pivot.is_lead', true); @endphp
        <div class="card team-c {{ $team->is_active ? '' : 'inactive' }}">
            <div class="code">{{ $team->code }}@unless ($team->is_active) · NONAKTIF @endunless</div>
            <h3><span class="tsq" style="background:{{ $team->color }};display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px"></span>{{ $team->name }}</h3>
            <div class="small muted" style="margin-top:4px">Lead: {{ $lead?->name ?? '—' }}</div>
            <div class="avs">@foreach ($team->members as $member)<x-avatar :user="$member" :size="30" />@endforeach</div>
            <div class="ft"><span><b>{{ $team->members->count() }}</b> anggota</span><span><b>{{ $team->active_tickets_count }}</b> tiket aktif</span></div>
            <details class="manage">
                <summary class="btn ghost sm">Kelola</summary>
                <form method="POST" action="{{ route('admin.teams.update', $team) }}" class="manage-f">
                    @csrf @method('PUT')
                    @include('admin.partials.team-fields', ['team' => $team])
                    <div class="fl">Anggota
                        <div class="member-list">
                            @foreach ($users as $user)
                                @php $member = $team->members->firstWhere('id', $user->id); @endphp
                                <div class="mrow"><label><input type="checkbox" name="members[]" value="{{ $user->id }}" @checked($member)> {{ $user->name }}</label>
                                    <label class="small muted"><input type="checkbox" name="leads[]" value="{{ $user->id }}" @checked($member?->pivot->is_lead)> Lead</label></div>
                            @endforeach
                        </div>
                    </div>
                    <div class="acts" style="justify-content:flex-end"><a class="btn sm" href="{{ route('admin.teams.statuses.edit', $team) }}">Atur status</a><button class="btn primary sm">Simpan</button></div>
                </form>
            </details>
        </div>
    @endforeach
    <details class="card team-c add-team">
        <summary><x-icon name="plus" :size="20" /><span>Tambah tim</span></summary>
        <form method="POST" action="{{ route('admin.teams.store') }}" class="manage-f">
            @csrf
            @include('admin.partials.team-fields', ['team' => null])
            <p class="hint">Tim baru mendapat 4 status awal: Terbuka, Dikerjakan, Menunggu, Selesai.</p>
            <div class="acts" style="justify-content:flex-end"><button class="btn primary sm">Buat tim</button></div>
        </form>
    </details>
</div>
@endsection
