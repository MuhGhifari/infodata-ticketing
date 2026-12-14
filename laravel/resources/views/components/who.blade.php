@props(['user' => null, 'size' => 24, 'empty' => 'Belum ditugaskan'])
<span class="who"><x-avatar :user="$user" :size="$size" /><span class="n">@if ($user){{ $user->name }}@else<span class="muted">{{ $empty }}</span>@endif</span></span>
