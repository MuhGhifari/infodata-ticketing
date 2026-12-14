@extends('layouts.app')
@section('title', $filters->mine ? 'Tiket Saya' : ($team ? 'Tim '.$team->name : 'Semua Tim'))
@section('content')
<div class="ph">
    <div class="ttl">
        @if ($filters->mine)
            <h1>Tiket Saya</h1>
        @else
            <select class="h1sel" aria-label="Pilih papan" data-navigate>
                <option value="{{ route('board') }}">Semua Tim</option>
                @foreach ($teams as $t)
                    <option value="{{ route('board', $t) }}" @selected($team?->is($t))>Tim {{ $t->name }}</option>
                @endforeach
            </select>
        @endif
    </div>
    <div class="acts">
        <x-view-toggle current="board" :board-url="request()->fullUrl()" :list-url="route('tickets.index', $filters->query(['team' => $team?->code]))" />
    </div>
</div>
<x-filter-bar :filters="$filters" :action="route('board', $team)" :board="true" :teams="$teams" :assignees="$assignees" />
<div class="board" data-board>
    @foreach ($columns as $column)
        <section class="col" data-drop="{{ $column['key'] }}" data-category="{{ $column['category'] }}" data-label="{{ $column['label'] }}">
            <div class="col-h"><span class="sd" style="background:{{ $column['color'] }}"></span>{{ $column['label'] }}<span class="cnt">{{ $column['tickets']->count() }}</span></div>
            @forelse ($column['tickets'] as $ticket)
                <x-ticket-card :ticket="$ticket" :show-team="! $team" />
            @empty
                <div class="col-empty">Tidak ada tiket</div>
            @endforelse
        </section>
    @endforeach
</div>
@endsection
