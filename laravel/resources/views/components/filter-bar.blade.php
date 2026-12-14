@props(['filters', 'action', 'board' => false, 'showStatus' => false, 'teams', 'assignees'])
@php
    use App\Enums\Priority;
    use App\Enums\StatusCategory;
    use App\Enums\TicketType;

    $count = $filters->count($board);
    $statusOptions = ['active' => 'Semua yang aktif', 'closed' => 'Semua yang selesai'];
    foreach (StatusCategory::cases() as $category) {
        $statusOptions['cat:'.$category->value] = 'Kategori: '.$category->label();
    }
    if ($filters->team) {
        foreach ($filters->team->statuses as $status) {
            $statusOptions[(string) $status->id] = 'Status: '.$status->label;
        }
    }
@endphp
<form class="fwrap" method="GET" action="{{ $action }}" data-filters>
    @if ($filters->q !== '')<input type="hidden" name="q" value="{{ $filters->q }}">@endif
    @if (! $board)
        <input type="hidden" name="sort" value="{{ $filters->sort }}"><input type="hidden" name="dir" value="{{ $filters->dir }}">
    @endif
    <div class="filters">
        @if ($filters->mine)<input type="hidden" name="mine" value="1">@endif
        <button type="submit" name="mine" value="{{ $filters->mine ? '0' : '1' }}" class="chip {{ $filters->mine ? 'on' : '' }}"><x-icon name="user" :size="14" /> Tiket saya</button>
        @unless ($board)
            <x-select-filter name="team" label="Tim" :options="$teams->pluck('name', 'code')" :value="$filters->team?->code" />
        @endunless
        <x-select-filter name="type" label="Jenis" :options="collect(TicketType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])" :value="$filters->type?->value" />
        <x-select-filter name="priority" label="Prioritas" :options="collect(Priority::cases())->mapWithKeys(fn ($p) => [$p->value => $p->label()])" :value="$filters->priority?->value" />
        @if ($showStatus)
            <x-select-filter name="status" label="Status" :options="$statusOptions" :value="$filters->status" />
        @endif
        <x-select-filter name="assignee" label="Penanggung jawab" :options="['none' => 'Belum ditugaskan'] + $assignees->pluck('name', 'id')->all()" :value="$filters->assignee" />
        <x-select-filter name="sla" label="SLA" :options="['breached' => 'Lewat SLA', 'at_risk' => 'Hampir lewat SLA', 'on_track' => 'Aman']" :value="$filters->sla" />
        <button type="button" class="btn sm fdone" data-filter-toggle>Selesai</button>
        <noscript><button class="btn sm">Terapkan</button></noscript>
    </div>
    <div class="fbar">
        <button type="button" class="btn fbtn {{ $count ? 'on' : '' }}" data-filter-toggle aria-expanded="false"><x-icon name="filter" :size="15" /> Filter @if ($count)<span class="fcount">{{ $count }}</span>@endif</button>
        @if ($filters->q !== '')
            <span class="chip on">“{{ $filters->q }}” <a href="{{ $action.'?'.http_build_query($filters->query(['q' => null])) }}" aria-label="Hapus pencarian"><x-icon name="x" :size="13" /></a></span>
        @endif
        @if ($count || $filters->q !== '')
            <a class="btn ghost sm" href="{{ $action }}">Reset</a>
        @endif
    </div>
</form>
