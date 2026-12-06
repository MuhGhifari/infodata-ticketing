@props(['filters', 'column', 'label', 'class' => ''])
@php
    $on = $filters->sort === $column;
    $dir = $on && $filters->dir === 'asc' ? 'desc' : 'asc';
@endphp
<th class="{{ $class }} {{ $on ? 'on' : '' }}"><a href="{{ route('tickets.index', $filters->query(['sort' => $column, 'dir' => $dir])) }}">{{ $label }}<span class="ar"><x-icon :name="$on ? ($filters->dir === 'asc' ? 'up' : 'down') : 'sort'" :size="11" :stroke="2.4" /></span></a></th>
