@props(['ticket', 'percent' => false])
@php($p = $ticket->progress())
@if ($p['total'] === 0)
    <div class="pg">Belum ada langkah</div>
@else
    <div class="pg {{ $p['done'] === $p['total'] ? 'full' : '' }}" title="Progres pengerjaan: {{ $p['done'] }} dari {{ $p['total'] }} langkah selesai"><div class="pgbar"><span style="width:{{ $p['percent'] * 100 }}%"></span></div><span>{{ $percent ? round($p['percent'] * 100).'%' : $p['done'].'/'.$p['total'] }}</span></div>
@endif
