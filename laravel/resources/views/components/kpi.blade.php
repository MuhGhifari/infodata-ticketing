@props(['tone' => '', 'icon', 'label', 'value', 'href'])
<a href="{{ $href }}" class="card kpi {{ $tone }}"><div class="l"><span class="ic"><x-icon :name="$icon" /></span>{{ $label }}</div><div class="v">{{ $value }}</div><div class="s">{{ $slot }}</div></a>
