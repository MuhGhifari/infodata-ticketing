<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;

/**
 * Rules from docs/03-authentication.md §3.5. Admins are handled explicitly, not with Gate::before().
 */
class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Edit fields, change status, add notes and manage steps.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $this->isMemberOf($user, $ticket->team_id) || $ticket->assignee_id === $user->id;
    }

    public function changeStatus(User $user, Ticket $ticket): bool
    {
        return $this->update($user, $ticket);
    }

    public function addNote(User $user, Ticket $ticket): bool
    {
        return $this->update($user, $ticket);
    }

    public function manageSteps(User $user, Ticket $ticket): bool
    {
        return $this->update($user, $ticket);
    }

    /**
     * Move a ticket out of a Done-category status.
     */
    public function reopen(User $user, Ticket $ticket): bool
    {
        return $this->update($user, $ticket) && in_array($user->role, [Role::Admin, Role::Lead], true);
    }

    /**
     * Assign or reassign. Engineers may only take a ticket themselves; leads assign within teams they lead.
     */
    public function assign(User $user, Ticket $ticket, ?User $assignee = null, ?Team $team = null): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if (! $this->update($user, $ticket)) {
            return false;
        }

        $teamId = $team?->id ?? $ticket->team_id;

        if ($user->role === Role::Lead && $this->isLeadOf($user, $teamId)) {
            return true;
        }

        return $assignee === null ? $ticket->assignee_id === $user->id : $assignee->is($user);
    }

    private function isMemberOf(User $user, int $teamId): bool
    {
        return $user->teams->contains('id', $teamId);
    }

    private function isLeadOf(User $user, int $teamId): bool
    {
        return (bool) $user->teams->firstWhere('id', $teamId)?->pivot->is_lead;
    }
}
