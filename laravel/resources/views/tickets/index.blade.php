@extends('layouts.app')
@section('title', 'Daftar Tiket')
@section('content')
<div class="ph">
    <div><h1>Daftar Tiket</h1></div>
    <div class="acts">
        <a class="btn" href="{{ route('tickets.export', $filters->query(['sort' => $filters->sort, 'dir' => $filters->dir])) }}" title="Ekspor CSV"><x-icon name="download" :size="15" /> CSV</a>
        <x-view-toggle current="list" :board-url="route('board', array_merge(['team' => $filters->team?->code], $filters->query(['team' => null])))" :list-url="request()->fullUrl()" />
    </div>
</div>
<x-filter-bar :filters="$filters" :action="route('tickets.index')" :show-status="true" :teams="$teams" :assignees="$assignees" />
<div class="card tablewrap">
    <table class="tbl">
        <thead><tr>
            <x-sortable-th :filters="$filters" column="number" label="Tiket" />
            <x-sortable-th :filters="$filters" column="team" label="Tim" class="hm" />
            <x-sortable-th :filters="$filters" column="priority" label="Prioritas" class="hm" />
            <x-sortable-th :filters="$filters" column="status" label="Status" class="hm" />
            <x-sortable-th :filters="$filters" column="progress" label="Progres" class="hm" />
            <x-sortable-th :filters="$filters" column="assignee" label="Penanggung jawab" class="hm" />
            <x-sortable-th :filters="$filters" column="due" label="SLA" />
        </tr></thead>
        <tbody>
            @forelse ($tickets as $ticket)
                <tr data-href="{{ route('tickets.show', $ticket) }}" data-drawer>
                    <td class="tt"><div class="due" style="margin:0 0 2px">{{ $ticket->number }}</div><a href="{{ route('tickets.show', $ticket) }}" data-drawer class="tlink">{{ $ticket->title }}</a><div class="so"><x-badge.priority :priority="$ticket->priority" /></div></td>
                    <td class="hm">{{ $ticket->team->name }}</td>
                    <td class="hm"><x-badge.priority :priority="$ticket->priority" /></td>
                    <td class="hm"><x-badge.status :status="$ticket->status" /></td>
                    <td class="hm" style="min-width:110px"><x-progress :ticket="$ticket" :percent="true" /></td>
                    <td class="hm"><x-who :user="$ticket->assignee" /></td>
                    <td><x-sla-chip :ticket="$ticket" /></td>
                </tr>
            @empty
                <tr><td colspan="7" class="emptyrow">Tidak ada tiket yang cocok dengan filter. <a class="btn sm" style="margin-left:8px" href="{{ route('tickets.index') }}">Reset filter</a></td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="tfoot"><span>{{ $tickets->count() }} dari {{ $totalCount }} tiket</span></div>
</div>
@endsection
