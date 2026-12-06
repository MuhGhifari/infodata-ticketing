<?php

namespace App\Http\Requests;

use App\Enums\Priority;
use App\Enums\TicketType;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Ticket $ticket */
        $ticket = $this->route('ticket');

        if (! $this->user()->can('update', $ticket)) {
            return false;
        }

        if ($this->has('assignee_id') || $this->has('team')) {
            return $this->user()->can('assign', [$ticket, $this->assignee(), $this->has('team') ? $this->newTeam() : null]);
        }

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'description' => ['sometimes', 'required', 'string', 'max:10000'],
            'type' => ['sometimes', Rule::enum(TicketType::class)],
            'priority' => ['sometimes', Rule::enum(Priority::class)],
            'team' => ['sometimes', 'string', Rule::exists('teams', 'code')->where('is_active', true)],
            'assignee_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('assignee_id')) {
                return;
            }

            $team = $this->newTeam() ?? $this->route('ticket')->team;

            if (! $team->members()->whereKey($this->integer('assignee_id'))->exists()) {
                $validator->errors()->add('assignee_id', 'Penanggung jawab harus anggota tim tiket ini.');
            }
        }];
    }

    public function newTeam(): ?Team
    {
        return $this->filled('team') ? Team::query()->where('code', $this->input('team'))->first() : null;
    }

    public function assignee(): ?User
    {
        return $this->filled('assignee_id') ? User::query()->find($this->integer('assignee_id')) : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function changes(): array
    {
        $changes = [];
        $validated = $this->validated();

        foreach (['title', 'description'] as $field) {
            if (array_key_exists($field, $validated)) {
                $changes[$field] = trim((string) $validated[$field]);
            }
        }

        if (array_key_exists('type', $validated)) {
            $changes['type'] = TicketType::from($validated['type']);
        }

        if (array_key_exists('priority', $validated)) {
            $changes['priority'] = Priority::from($validated['priority']);
        }

        if (array_key_exists('team', $validated)) {
            $changes['team'] = $this->newTeam();
        }

        if (array_key_exists('assignee_id', $validated)) {
            $changes['assignee'] = $this->assignee();
        }

        return $changes;
    }
}
