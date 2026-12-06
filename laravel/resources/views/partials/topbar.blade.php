<header class="top">
    <button class="iconbtn hamb" type="button" data-side-open aria-label="Menu"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
    <form class="search" method="GET" action="{{ route('tickets.index') }}" role="search">
        <x-icon name="search2" />
        <input id="q" name="q" type="search" placeholder="Cari tiket…" autocomplete="off" value="{{ request()->routeIs('tickets.index') ? request('q') : '' }}">
        <kbd>/</kbd>
    </form>
    <div class="spacer"></div>
    <a class="btn primary" href="{{ route('tickets.create', array_filter(['team' => request()->route('team')?->code])) }}" data-modal><x-icon name="plus" :size="15" :stroke="2.4" /><span class="lbl">Buat Tiket</span></a>
</header>
