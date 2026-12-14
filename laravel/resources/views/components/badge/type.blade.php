@props(['type'])
<span {{ $attributes->merge(['class' => 'badge ty-'.$type->value]) }}>{{ $type->label() }}</span>
