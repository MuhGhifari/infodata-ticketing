<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\StatusCategory;
use App\Enums\TicketType;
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
}
