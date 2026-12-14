@extends('layouts.app')
@section('title', 'Dashboard')
@php
    use App\Enums\Priority;
    $colors = ['P1' => 'var(--p1)', 'P2' => 'var(--p2)', 'P3' => 'var(--p3)', 'P4' => 'var(--p4)'];
    $list = fn (array $query) => route('tickets.index', array_filter($query + ['team' => $team?->code]));
@endphp
@section('content')
<div class="ph">
    <div><h1>Dashboard</h1><p>Diperbarui {{ now()->timezone(config('app.timezone'))->format('H.i') }} WIB</p></div>
    <form class="acts" method="GET" action="{{ route('dashboard') }}">
        <x-select-filter name="team" label="Semua tim" :options="$allTeams->pluck('name', 'code')" :value="$team?->code" />
    </form>
</div>
<div class="kpis">
    <x-kpi icon="inbox" label="Tiket aktif" :value="$activeCount" :href="$list(['status' => 'active'])">{{ $activeByPriority['P1'] }} Kritis · {{ $activeByPriority['P2'] }} Tinggi · {{ $activeByPriority['P3'] + $activeByPriority['P4'] }} lainnya</x-kpi>
    <x-kpi tone="bad" icon="flame" label="Lewat SLA" :value="$breachedCount" :href="$list(['sla' => 'breached'])">{{ $activeCount ? round($breachedCount / $activeCount * 100) : 0 }}% dari tiket aktif</x-kpi>
    <x-kpi tone="warn" icon="alert" label="Hampir lewat SLA" :value="$atRiskCount" :href="$list(['sla' => 'at_risk'])">≥ 75% waktu SLA sudah terpakai</x-kpi>
    <x-kpi tone="ok" icon="checkc" label="Selesai 7 hari terakhir" :value="$doneCount" :href="$list(['status' => 'closed'])">{{ $onTimePercent }}% selesai tepat waktu</x-kpi>
</div>
<div class="g2">
    <div class="card">
        <div class="card-h"><div><h3>Beban kerja per tim</h3><div class="sub">Tiket aktif menurut prioritas</div></div>
            <div class="legend">@foreach (Priority::cases() as $p)<span><i style="background:{{ $colors[$p->value] }}"></i>{{ $p->label() }}</span>@endforeach</div></div>
        <div class="card-b" style="padding-top:8px;padding-bottom:8px">
            @foreach ($teams as $row)
                <a class="wl-row" href="{{ route('board', $row['team']) }}" title="Buka papan tim {{ $row['team']->name }}" style="text-decoration:none">
                    <div class="nm">{{ $row['team']->name }}@if ($row['breached'])<small><span class="wl-br" style="margin:0">{{ $row['breached'] }} lewat SLA</span></small>@endif</div>
                    <div class="bar" style="width:{{ max(4, $row['count'] / $maxTeamCount * 100) }}%">
                        @forelse (array_filter($row['byPriority']) as $priority => $n)
                            <span style="flex:{{ $n }};background:{{ $colors[$priority] }}" title="{{ Priority::from($priority)->label() }}: {{ $n }}"></span>
                        @empty
                            <span style="flex:1;background:var(--line-2)"></span>
                        @endforelse
                    </div>
                    <div class="tot">{{ $row['count'] }}</div>
                </a>
            @endforeach
        </div>
    </div>
    <div class="card">
        <div class="card-h"><div><h3>Beban kerja engineer</h3><div class="sub">Tiket aktif per orang</div></div></div>
        <table class="mini"><tbody>
            @foreach ($engineers as $row)
                <tr data-href="{{ route('board', array_filter(['team' => $row['user']->teams->first()?->code, 'assignee' => $row['user']->id])) }}">
                    <td style="width:46%"><x-who :user="$row['user']" :size="28" /><div class="small muted" style="margin:2px 0 0 36px">{{ $row['user']->teams->first()?->name }}</div></td>
                    <td><div class="eng-bar"><span style="width:{{ $row['count'] / $maxEngineerCount * 100 }}%"></span></div></td>
                    <td style="width:1%;white-space:nowrap;text-align:right"><b>{{ $row['count'] }}</b>@if ($row['breached']) <span class="badge sla-bad" style="margin-left:6px">{{ $row['breached'] }} lewat</span>@endif</td>
                </tr>
            @endforeach
        </tbody></table>
    </div>
</div>
<div class="card">
    <div class="card-h"><div><h3>Perlu perhatian</h3><div class="sub">Lewat atau hampir lewat batas SLA</div></div><a class="btn ghost sm" href="{{ $list(['sla' => 'breached']) }}">Lihat semua <x-icon name="arrow" :size="13" /></a></div>
    <table class="mini"><tbody>
        @forelse ($attention as $ticket)
            <tr data-href="{{ route('tickets.show', $ticket) }}" data-drawer>
                <td class="pc" style="width:1%;white-space:nowrap"><x-badge.priority :priority="$ticket->priority" /></td>
                <td><div class="num">{{ $ticket->number }} · {{ $ticket->team->name }}</div><div class="tt">{{ $ticket->title }}</div></td>
                <td class="pc" style="width:96px"><x-progress :ticket="$ticket" :percent="true" /></td>
                <td class="avc" style="width:1%"><x-avatar :user="$ticket->assignee" :size="26" /></td>
                <td style="width:1%;white-space:nowrap;text-align:right"><x-sla-chip :ticket="$ticket" /></td>
            </tr>
        @empty
            <tr><td class="muted" style="text-align:center;padding:30px">Semua tiket masih dalam batas SLA</td></tr>
        @endforelse
    </tbody></table>
</div>
@endsection
