@props(['ticket', 'showTeam' => false])
@php($p = $ticket->progress())
<article class="tcard {{ $ticket->priority->value === 'P1' ? 'p1' : '' }}" draggable="true" data-ticket="{{ $ticket->number }}" data-status-url="{{ route('tickets.status.update', $ticket) }}" data-open-steps="{{ $p['total'] - $p['done'] }}" tabindex="0">
    <div class="r1"><a class="num" href="{{ route('tickets.show', $ticket) }}" data-drawer>{{ $ticket->number }}</a><x-badge.priority :priority="$ticket->priority" /></div>
    <div class="tt">{{ $ticket->title }}</div>
    @if ($showTeam)
        <div class="meta">{{ $ticket->team->name }} · {{ $ticket->status->label }}</div>
    @endif
    <div class="foot">
        <x-sla-chip :ticket="$ticket" />
        @if ($p['total'])
            <span class="pgm {{ $p['done'] === $p['total'] ? 'full' : '' }}" title="Progres: {{ $p['done'] }} dari {{ $p['total'] }} langkah"><i><b style="width:{{ $p['percent'] * 100 }}%"></b></i>{{ $p['done'] }}/{{ $p['total'] }}</span>
        @endif
        <x-avatar :user="$ticket->assignee" :size="22" />
    </div>
</article>
