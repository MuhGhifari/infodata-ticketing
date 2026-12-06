@props(['ticket', 'short' => true])
@php($sla = $ticket->sla())
<span class="badge sla-{{ $sla->state->cssKey() }}" title="{{ $sla->label }} · batas {{ $sla->dueAt->timezone(config('app.timezone'))->translatedFormat('j M H.i') }} WIB"><x-icon :name="$sla->state->icon()" :size="12" :stroke="2.2" />{{ $short ? $sla->shortLabel : $sla->label }}</span>
