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

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Ticket::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::enum(TicketType::class)],
            'team' => ['required', 'string', Rule::exists('teams', 'code')->where('is_active', true)],
            'priority' => ['required', Rule::enum(Priority::class)],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'description' => ['required', 'string', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul wajib diisi.',
            'description.required' => 'Deskripsi wajib diisi.',
            'team.*' => 'Pilih tim yang aktif.',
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

            if (! $this->team()->members()->whereKey($this->integer('assignee_id'))->exists()) {
                $validator->errors()->add('assignee_id', 'Penanggung jawab harus anggota tim yang dipilih.');
            }
        }];
    }

    public function team(): Team
    {
        return Team::query()->where('code', $this->input('team'))->firstOrFail();
    }

    /**
     * @return array{title: string, type: TicketType, team: Team, priority: Priority, description: string, assignee: ?User}
     */
    public function ticketData(): array
    {
        return [
            'title' => trim((string) $this->validated('title')),
            'type' => TicketType::from($this->validated('type')),
            'team' => $this->team(),
            'priority' => Priority::from($this->validated('priority')),
            'description' => trim((string) $this->validated('description')),
            'assignee' => $this->filled('assignee_id') ? User::query()->find($this->integer('assignee_id')) : null,
        ];
    }
}
