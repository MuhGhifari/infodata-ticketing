<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\StatusCategory;
use App\Enums\TicketType;
use App\Support\Sla\SlaCalculator;
use App\Support\Sla\SlaSnapshot;
use Carbon\CarbonInterface;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'number', 'type', 'title', 'description', 'team_id', 'status_id', 'priority', 'assignee_id', 'reporter_id',
    'sla_due_at', 'sla_paused_at', 'sla_paused_seconds', 'resolved_at', 'resolution_note',
])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    private ?SlaSnapshot $slaSnapshot = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TicketType::class,
            'priority' => Priority::class,
            'team_id' => 'integer',
            'status_id' => 'integer',
            'assignee_id' => 'integer',
            'reporter_id' => 'integer',
            'sla_due_at' => 'datetime',
            'sla_paused_at' => 'datetime',
            'sla_paused_seconds' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * Ticket URLs use the number (/tickets/INC-000123), not the id.
     */
    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * @return BelongsTo<Status, $this>
     */
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * @return HasMany<TicketStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(TicketStep::class)->orderBy('position');
    }

    /**
     * @return HasMany<TicketEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class)->latest('created_at')->latest('id');
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    public function scopeClosed(Builder $query): void
    {
        $query->whereNotNull('resolved_at');
    }

    public function isDone(): bool
    {
        return $this->status?->category === StatusCategory::Done;
    }

    public function category(): ?StatusCategory
    {
        return $this->status?->category;
    }

    /**
     * The SLA situation now (or at the given moment).
     */
    public function sla(?CarbonInterface $now = null): SlaSnapshot
    {
        if ($now !== null) {
            return app(SlaCalculator::class)->snapshot($this, $now);
        }

        return $this->slaSnapshot ??= app(SlaCalculator::class)->snapshot($this);
    }

    /**
     * Work-step progress. Uses `steps_count` / `done_steps_count` when the query loaded them.
     *
     * @return array{done: int, total: int, percent: float}
     */
    public function progress(): array
    {
        if (array_key_exists('steps_count', $this->attributes)) {
            $total = (int) $this->attributes['steps_count'];
            $done = (int) ($this->attributes['done_steps_count'] ?? 0);
        } else {
            $total = $this->steps->count();
            $done = $this->steps->whereNotNull('done_at')->count();
        }

        return ['done' => $done, 'total' => $total, 'percent' => $total > 0 ? $done / $total : 0.0];
    }

    /**
     * @param  Builder<Ticket>  $query
     */
    public function scopeWithProgress(Builder $query): void
    {
        $query->withCount([
            'steps',
            'steps as done_steps_count' => fn (Builder $steps) => $steps->whereNotNull('done_at'),
        ]);
    }

    /**
     * Forget the cached SLA after the ticket changed.
     */
    public function refreshSla(): void
    {
        $this->slaSnapshot = null;
    }
}
