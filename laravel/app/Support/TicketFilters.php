<?php

namespace App\Support;

use App\Enums\Priority;
use App\Enums\StatusCategory;
use App\Enums\TicketType;
use App\Models\Status;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The filters shared by the board, list, export and dashboard. Invalid values are
 * dropped, so an old bookmarked URL never breaks.
 */
final class TicketFilters
{
    public const array SORTS = ['number', 'team', 'priority', 'status', 'progress', 'assignee', 'due'];

    public const array SLA_VALUES = ['breached', 'at_risk', 'on_track'];

    public function __construct(
        public string $q = '',
        public ?Team $team = null,
        public ?TicketType $type = null,
        public ?Priority $priority = null,
        public ?string $status = null,
        public ?string $assignee = null,
        public ?string $sla = null,
        public bool $mine = false,
        public string $sort = 'due',
        public string $dir = 'asc',
    ) {}

    public static function fromRequest(Request $request): self
    {
        $string = fn (string $key): string => is_string($request->query($key)) ? trim((string) $request->query($key)) : '';

        $team = $string('team') !== '' ? Team::query()->where('code', $string('team'))->first() : null;
        $status = $string('status');
        $validStatus = in_array($status, ['active', 'closed'], true)
            || (str_starts_with($status, 'cat:') && StatusCategory::tryFrom(substr($status, 4)) !== null)
            || ($team !== null && ctype_digit($status) && Status::query()->whereKey((int) $status)->where('team_id', $team->id)->exists());
        $assignee = $string('assignee');

        return new self(
            q: mb_substr($string('q'), 0, 100),
            team: $team,
            type: TicketType::tryFrom($string('type')),
            priority: Priority::tryFrom($string('priority')),
            status: $validStatus ? $status : null,
            assignee: $assignee === 'none' || (ctype_digit($assignee) && User::query()->whereKey((int) $assignee)->exists()) ? $assignee : null,
            sla: in_array($string('sla'), self::SLA_VALUES, true) ? $string('sla') : null,
            mine: $request->boolean('mine'),
            sort: in_array($string('sort'), self::SORTS, true) ? $string('sort') : 'due',
            dir: $string('dir') === 'desc' ? 'desc' : 'asc',
        );
    }

    /**
     * Applies every filter that can run in SQL.
     *
     * @param  Builder<Ticket>  $query
     * @return Builder<Ticket>
     */
    public function apply(Builder $query, ?User $user, bool $withTeam = true): Builder
    {
        $query
            ->when($this->mine && $user !== null, fn (Builder $q) => $q->where('assignee_id', $user->id))
            ->when($withTeam && $this->team !== null, fn (Builder $q) => $q->where('team_id', $this->team->id))
            ->when($this->type !== null, fn (Builder $q) => $q->where('type', $this->type))
            ->when($this->priority !== null, fn (Builder $q) => $q->where('priority', $this->priority))
            ->when($this->assignee === 'none', fn (Builder $q) => $q->whereNull('assignee_id'))
            ->when($this->assignee !== null && $this->assignee !== 'none', fn (Builder $q) => $q->where('assignee_id', (int) $this->assignee))
            ->when($this->sla !== null, fn (Builder $q) => $q->whereNull('resolved_at'));

        if ($this->status === 'active') {
            $query->whereHas('status', fn (Builder $q) => $q->where('category', '!=', StatusCategory::Done));
        } elseif ($this->status === 'closed') {
            $query->whereHas('status', fn (Builder $q) => $q->where('category', StatusCategory::Done));
        } elseif ($this->status !== null && str_starts_with($this->status, 'cat:')) {
            $query->whereHas('status', fn (Builder $q) => $q->where('category', substr($this->status, 4)));
        } elseif ($this->status !== null) {
            $query->where('status_id', (int) $this->status);
        }

        if ($this->q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $this->q).'%';
            $query->where(fn (Builder $q) => $q
                ->where('number', 'like', $like)
                ->orWhere('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhereHas('events', fn (Builder $events) => $events->where('body', 'like', $like)));
        }

        return $query;
    }

    /**
     * SLA filters need the computed SLA state, so they run on the loaded tickets.
     *
     * @param  Collection<int, Ticket>  $tickets
     * @return Collection<int, Ticket>
     */
    public function filterSla(Collection $tickets): Collection
    {
        $filtered = match ($this->sla) {
            'breached' => $tickets->filter(fn (Ticket $t): bool => ! $t->isDone() && $t->sla()->isBreached()),
            'at_risk' => $tickets->filter(fn (Ticket $t): bool => ! $t->isDone() && $t->sla()->isAtRisk()),
            'on_track' => $tickets->filter(fn (Ticket $t): bool => ! $t->isDone() && $t->sla()->isOnTrack()),
            default => $tickets,
        };

        return $filtered->values();
    }

    /**
     * @param  Collection<int, Ticket>  $tickets
     * @return Collection<int, Ticket>
     */
    public function sort(Collection $tickets): Collection
    {
        $order = [StatusCategory::Open, StatusCategory::Active, StatusCategory::Paused, StatusCategory::Done];
        $key = match ($this->sort) {
            'number' => fn (Ticket $t) => $t->number,
            'team' => fn (Ticket $t) => $t->team->name,
            'priority' => fn (Ticket $t) => $t->priority->value,
            'status' => fn (Ticket $t) => array_search($t->status->category, $order, true) * 1000 + $t->status->position,
            'progress' => fn (Ticket $t) => $t->progress()['percent'],
            'assignee' => fn (Ticket $t) => $t->assignee?->name ?? '~',
            default => fn (Ticket $t) => ($t->isDone() ? 1e12 : 0) + $t->sla()->dueAt->getTimestamp(),
        };

        return $tickets->sortBy($key, SORT_REGULAR, $this->dir === 'desc')->values();
    }

    /**
     * How many filters are set (for the mobile "Filter" button badge).
     */
    public function count(bool $board = false): int
    {
        return count(array_filter([$this->type, $this->priority, $this->status, $this->assignee, $this->sla]))
            + ($this->mine ? 1 : 0)
            + (! $board && $this->team !== null ? 1 : 0);
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0 && $this->q === '';
    }

    /**
     * Query-string values, for links that keep the current filters.
     *
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    public function query(array $override = []): array
    {
        return array_filter(array_merge([
            'q' => $this->q,
            'team' => $this->team?->code,
            'type' => $this->type?->value,
            'priority' => $this->priority?->value,
            'status' => $this->status,
            'assignee' => $this->assignee,
            'sla' => $this->sla,
            'mine' => $this->mine ? 1 : null,
        ], $override), fn ($value): bool => $value !== null && $value !== '');
    }
}
