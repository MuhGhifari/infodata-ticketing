@props(['priority'])
<span {{ $attributes->merge(['class' => 'badge pr-'.$priority->value]) }}><i></i>{{ $priority->label() }}</span>
