@php
    $user = auth()->user();
    $boardTeam = request()->route('team');
    $onBoard = request()->routeIs('board') && ! request()->boolean('mine');
@endphp
<aside class="side" id="side">
    <div class="brand">
        <img src="{{ asset('images/infodata-logo.jpg') }}" alt="Info Data">
        <div class="bt">PT. Info Solusindo Data Utama</div>
    </div>
    <nav class="nav">
        <div class="sec">Menu</div>
        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="dash" :count="$sidebarBreachedCount" :alert="true">Dashboard</x-nav-link>
        <x-nav-link :href="route('board', ['mine' => 1])" :active="request()->routeIs('board') && request()->boolean('mine')" icon="me" :count="$sidebarMineCount">Tiket Saya</x-nav-link>
        <x-nav-link :href="route('tickets.index')" :active="request()->routeIs('tickets.*')" icon="list">Daftar Tiket</x-nav-link>
        <details class="nav-boards" @if ($onBoard) open @endif>
            <summary class="grp {{ $onBoard ? 'has-active' : '' }}"><x-icon name="board" :size="17" />Papan Tim<span class="chev"><x-icon name="down" :size="15" /></span></summary>
            <div class="sub-nav">
                <div class="nav-q"><x-icon name="search2" :size="14" /><input type="search" placeholder="Cari tim…" aria-label="Cari papan tim" data-nav-search></div>
                <a href="{{ route('board') }}" data-n="semua tim" class="{{ $onBoard && ! $boardTeam ? 'active' : '' }}"><span class="tsq" style="background:var(--muted)"></span>Semua tim</a>
                @foreach ($sidebarTeams as $team)
                    <a href="{{ route('board', $team) }}" data-n="{{ mb_strtolower($team->name.' '.$team->code) }}" class="{{ $onBoard && $boardTeam?->is($team) ? 'active' : '' }}"><span class="tsq" style="background:{{ $team->color }}"></span>{{ $team->name }}</a>
                @endforeach
                <div class="nav-empty" hidden>Tidak ada tim yang cocok</div>
            </div>
        </details>
        @can('admin')
            <div class="sec">Pengaturan</div>
            <x-nav-link :href="route('admin.index')" :active="request()->routeIs('admin.*')" icon="settings">Admin</x-nav-link>
        @endcan
    </nav>
    <div class="me">
        <x-avatar :user="$user" :size="34" />
        <div>
            <div class="n">{{ $user->name }}</div>
            <div class="r">{{ $user->role->label() }} · {{ $user->teams->first()?->name ?? 'Semua tim' }}</div>
        </div>
        <a class="iconbtn" href="{{ route('password.edit') }}" title="Ganti password" aria-label="Ganti password"><x-icon name="lock" :size="16" /></a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="iconbtn" title="Keluar" aria-label="Keluar"><x-icon name="logout" :size="17" /></button>
        </form>
    </div>
</aside>
