@extends('layouts.app')
@section('title', $ticket->number)
@php
    use App\Enums\Priority;
    use App\Enums\StatusCategory;
    use App\Enums\TicketType;
    use App\Support\Sla\SlaCalculator;

    $sla = $ticket->sla();
    $calc = app(SlaCalculator::class);
    $p = $ticket->progress();
    $tz = config('app.timezone');
    $canEdit = auth()->user()->can('update', $ticket);
    $canAssign = auth()->user()->can('assign', [$ticket, null]);
    $colors = ['P1' => 'var(--p1)', 'P2' => 'var(--p2)', 'P3' => 'var(--p3)', 'P4' => 'var(--p4)'];
@endphp
@section('content')
@fragment('detail')
<div class="detail" data-ticket-detail="{{ $ticket->number }}" data-flash="{{ session('status') }}">
    <header class="dr-h">
        <div>
            <div class="dr-top"><span class="num">{{ $ticket->number }} · {{ $ticket->type->label() }} · Tim {{ $ticket->team->name }}</span></div>
            <h2>{{ $ticket->title }}</h2>
        </div>
        <a class="iconbtn" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('tickets.index') }}" data-drawer-close aria-label="Tutup"><x-icon name="x" :size="19" /></a>
    </header>
    <div class="dr-b">
        @if ($errors->any())
            <div class="errbox">{{ $errors->first() }}</div>
        @endif
        <div class="slabox sla-{{ $sla->state->cssKey() }}">
            <div class="row"><b><x-icon :name="$sla->state->icon()" :size="15" /> SLA {{ $ticket->priority->label() }} · {{ $calc->targetLabel($ticket->priority) }}</b><span class="big">{{ $sla->label }}</span></div>
            <div class="prog"><span style="width:{{ min(100, max(2, $sla->percentUsed * 100)) }}%"></span></div>
            <div class="row small"><span>Dibuat {{ $ticket->created_at->timezone($tz)->translatedFormat('j M H.i') }} WIB</span><span>{{ $ticket->isDone() && $ticket->resolved_at ? 'Selesai '.$ticket->resolved_at->timezone($tz)->translatedFormat('j M H.i') : 'Batas '.$sla->dueAt->timezone($tz)->translatedFormat('j M H.i') }} WIB</span></div>
        </div>

        <div class="fields">
            <div class="field"><label for="f-status">Status</label>
                <form method="POST" action="{{ route('tickets.status.update', $ticket) }}" data-status-form>
                    @csrf @method('PATCH')
                    <select id="f-status" class="input" name="status_id" data-picker="Status" data-autosubmit @disabled(! $canEdit)>
                        @foreach ($ticket->team->statuses as $status)
                            <option value="{{ $status->id }}" data-color="{{ $status->color }}" data-sub="{{ $status->category->label() }}" data-category="{{ $status->category->value }}" @selected($status->id === $ticket->status_id)>{{ $status->label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="field"><label for="f-priority">Prioritas</label>
                <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                    @csrf @method('PATCH')
                    <select id="f-priority" class="input" name="priority" data-picker="Prioritas" data-autosubmit @disabled(! $canEdit)>
                        @foreach (Priority::cases() as $priority)
                            <option value="{{ $priority->value }}" data-color="{{ $colors[$priority->value] }}" data-sub="SLA {{ $calc->targetLabel($priority) }}" @selected($priority === $ticket->priority)>{{ $priority->label() }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="field"><label for="f-assignee">Penanggung jawab</label>
                <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                    @csrf @method('PATCH')
                    <select id="f-assignee" class="input" name="assignee_id" data-picker="Penanggung jawab" data-search data-autosubmit @disabled(! $canEdit)>
                        <option value="">Belum ditugaskan</option>
                        @foreach ($ticket->team->members->sortBy('name') as $member)
                            <option value="{{ $member->id }}" data-sub="{{ $member->role->label() }}" data-avatar="{{ $member->id }}" @selected($member->id === $ticket->assignee_id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="field"><label for="f-team">Tim</label>
                <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                    @csrf @method('PATCH')
                    <select id="f-team" class="input" name="team" data-picker="Tim" data-search data-autosubmit @disabled(! $canEdit || ! $canAssign)>
                        @foreach ($teams as $team)
                            <option value="{{ $team->code }}" data-color="{{ $team->color }}" data-sub="{{ $team->members_count }} anggota" @selected($team->id === $ticket->team_id)>{{ $team->name }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="field"><label for="f-type">Jenis</label>
                <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                    @csrf @method('PATCH')
                    <select id="f-type" class="input" name="type" data-picker="Jenis" data-autosubmit @disabled(! $canEdit)>
                        @foreach (TicketType::cases() as $type)
                            <option value="{{ $type->value }}" data-sub="{{ $type->hint() }}" @selected($type === $ticket->type)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="field"><label>Pelapor</label><div class="val"><x-who :user="$ticket->reporter" :size="26" /></div></div>
        </div>

        <section><h4>Deskripsi</h4><div class="desc">{{ $ticket->description }}</div></section>

        <section>
            <div class="sec-h"><h4>Langkah pengerjaan</h4><span class="pgtxt">{{ $p['done'] }}/{{ $p['total'] }}</span></div>
            <div class="pg {{ $p['total'] && $p['done'] === $p['total'] ? 'full' : '' }}"><div class="pgbar lg"><span style="width:{{ $p['percent'] * 100 }}%"></span></div></div>
            <ul class="steps">
                @foreach ($ticket->steps as $step)
                    <li class="step {{ $step->isDone() ? 'done' : '' }}">
                        <form method="POST" action="{{ route('tickets.steps.update', [$ticket, $step]) }}" class="step-toggle">
                            @csrf @method('PATCH')
                            <input type="hidden" name="done" value="{{ $step->isDone() ? 0 : 1 }}">
                            <input type="checkbox" @checked($step->isDone()) data-autosubmit aria-label="Tandai selesai: {{ $step->text }}" @disabled(! $canEdit)>
                        </form>
                        <form method="POST" action="{{ route('tickets.steps.update', [$ticket, $step]) }}" class="step-name">
                            @csrf @method('PATCH')
                            <input class="stxt" name="text" value="{{ $step->text }}" maxlength="200" data-submit-on-change aria-label="Nama langkah" @readonly(! $canEdit)>
                        </form>
                        <span class="sby">@if ($step->isDone() && $step->doneBy)<x-avatar :user="$step->doneBy" :size="18" />{{ $step->done_at->diffForHumans() }}@endif</span>
                        @if ($canEdit)
                            <form method="POST" action="{{ route('tickets.steps.destroy', [$ticket, $step]) }}">
                                @csrf @method('DELETE')
                                <button class="iconbtn sm del" title="Hapus langkah" aria-label="Hapus langkah"><x-icon name="x" :size="14" /></button>
                            </form>
                        @endif
                    </li>
                @endforeach
                @if ($canEdit)
                    <li><form class="addstep" method="POST" action="{{ route('tickets.steps.store', $ticket) }}">
                        @csrf
                        <input class="input" name="text" placeholder="Tambah langkah…" maxlength="200" required>
                        <button class="btn sm"><x-icon name="plus" :size="13" /> Tambah</button>
                    </form></li>
                @endif
            </ul>
        </section>

        @if ($ticket->isDone() && $ticket->resolution_note)
            <section><h4>Catatan penyelesaian</h4><div class="desc res">{{ $ticket->resolution_note }}</div></section>
        @endif

        <section><h4>Riwayat</h4>
            @can('addNote', $ticket)
                <form class="composer" method="POST" action="{{ route('tickets.notes.store', $ticket) }}">
                    @csrf
                    <x-avatar :user="auth()->user()" :size="30" />
                    <div><textarea name="body" class="input" rows="3" placeholder="Tulis catatan pengerjaan…" required maxlength="5000"></textarea>
                        <div class="row" style="justify-content:flex-end"><button class="btn primary sm">Simpan catatan</button></div></div>
                </form>
            @endcan
            <ol class="timeline">
                @foreach ($ticket->events as $event)
                    @include('tickets.partials.event', ['event' => $event])
                @endforeach
            </ol>
        </section>
    </div>
</div>
@endfragment
@endsection
