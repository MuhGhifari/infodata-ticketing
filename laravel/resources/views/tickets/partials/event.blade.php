@php
    use App\Enums\Priority;
    use App\Enums\TicketEventKind as K;
    use App\Enums\TicketType;

    $p = $event->payload ?? [];
    $who = '<b>'.e($event->actor?->name ?? 'Sistem').'</b>';
    $arrow = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
    $statusBadge = fn ($id) => '<span class="badge st">'.e($statusNames[$id] ?? 'Status dihapus').'</span>';
    $fieldLabels = ['team' => 'tim', 'priority' => 'prioritas', 'type' => 'jenis', 'assignee' => 'penanggung jawab', 'title' => 'judul', 'description' => 'deskripsi'];
    $fieldValue = function (?string $field, $value) use ($teamNames, $eventUsers): string {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($field) {
            'team' => $teamNames[$value] ?? '—',
            'assignee' => $eventUsers[$value] ?? '—',
            'priority' => Priority::tryFrom((string) $value)?->label() ?? (string) $value,
            'type' => TicketType::tryFrom((string) $value)?->label() ?? (string) $value,
            'description' => '(teks diperbarui)',
            default => (string) $value,
        };
    };

    [$text, $icon, $class] = match ($event->kind) {
        K::Created => ["{$who} membuat tiket", 'plus', 'created'],
        K::Note => ["{$who} menambahkan catatan pengerjaan", 'msg', 'note'],
        K::StatusChanged => ["{$who} mengubah status ".$statusBadge($p['from'] ?? null)." {$arrow} ".$statusBadge($p['to'] ?? null), 'swap', 'status'],
        K::StepDone => ["{$who} menyelesaikan langkah <b>“".e($p['step'] ?? '')."”</b>", 'check', 'step'],
        K::StepUndone => ["{$who} membatalkan centang langkah <b>“".e($p['step'] ?? '')."”</b>", 'x', 'step'],
        K::StepAdded => ["{$who} menambahkan langkah <b>“".e($p['step'] ?? '')."”</b>", 'plus', 'stepadd'],
        K::StepRemoved => ["{$who} menghapus langkah <b>“".e($p['step'] ?? '')."”</b>", 'x', 'stepdel'],
        K::StepRenamed => ["{$who} mengganti nama langkah <b>“".e($p['step'] ?? '')."”</b> {$arrow} <b>“".e($p['to'] ?? '')."”</b>", 'edit', 'stepren'],
        K::Assigned => ["{$who} menugaskan ke <b>".e($eventUsers[$p['to'] ?? 0] ?? '—').'</b>', 'user', 'assigned'],
        K::FieldChanged => ["{$who} mengubah ".e($fieldLabels[$p['field'] ?? ''] ?? 'data').': <b>'.e($fieldValue($p['field'] ?? null, $p['from'] ?? null))."</b> {$arrow} <b>".e($fieldValue($p['field'] ?? null, $p['to'] ?? null)).'</b>', 'edit', 'field'],
    };
@endphp
<li class="ev ev-{{ $class }}">
    <span class="evi"><x-icon :name="$icon" :size="13" /></span>
    <div style="flex:1;min-width:0">
        <div class="evt">{!! $text !!}<span class="when" title="{{ $event->created_at?->timezone(config('app.timezone'))->translatedFormat('j M Y H.i') }} WIB">{{ $event->created_at?->diffForHumans() }}</span></div>
        @if ($event->body)<div class="evb">{{ $event->body }}</div>@endif
    </div>
</li>
