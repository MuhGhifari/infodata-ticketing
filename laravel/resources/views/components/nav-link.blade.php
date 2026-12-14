@props(['href', 'active' => false, 'icon' => null, 'count' => null, 'alert' => false])
<a href="{{ $href }}" {{ $attributes->merge(['class' => $active ? 'active' : '']) }}>@if ($icon)<x-icon :name="$icon" :size="17" />@endif{{ $slot }}@if ($count !== null)<span class="count {{ $alert && $count ? 'alert' : '' }}">{{ $count }}</span>@endif</a>
