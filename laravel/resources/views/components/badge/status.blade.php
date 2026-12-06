@props(['status'])
<span {{ $attributes->merge(['class' => 'badge st']) }}><i style="background:{{ $status?->color ?? '#999' }}"></i>{{ $status?->label ?? '—' }}</span>
