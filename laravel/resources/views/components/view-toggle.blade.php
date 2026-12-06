@props(['current', 'boardUrl', 'listUrl'])
<div class="seg2" role="group" aria-label="Tampilan">
    <a class="{{ $current === 'board' ? 'on' : '' }}" href="{{ $boardUrl }}" title="Papan" aria-label="Tampilan papan"><x-icon name="board" /></a>
    <a class="{{ $current === 'list' ? 'on' : '' }}" href="{{ $listUrl }}" title="Daftar" aria-label="Tampilan daftar"><x-icon name="list" /></a>
</div>
