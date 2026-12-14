@props(['user' => null, 'size' => 24])
@php
    $colors = ['#7C3AED', '#0E7490', '#B45309', '#15803D', '#BE185D', '#1D4ED8', '#4D7C0F', '#9333EA', '#0F766E', '#C2410C', '#475569', '#A21CAF', '#0369A1', '#B91C1C', '#4338CA', '#334155'];
@endphp
@if ($user)
    @php
        $initials = collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('');
    @endphp
    <span {{ $attributes->merge(['class' => 'av']) }} style="width:{{ $size }}px;height:{{ $size }}px;background:{{ $colors[$user->id % count($colors)] }};font-size:{{ round($size * .4) }}px" title="{{ $user->name }}">{{ $initials }}</span>
@else
    <span {{ $attributes->merge(['class' => 'av empty']) }} style="width:{{ $size }}px;height:{{ $size }}px" title="Belum ditugaskan"><x-icon name="user" :size="round($size * .5)" /></span>
@endif
