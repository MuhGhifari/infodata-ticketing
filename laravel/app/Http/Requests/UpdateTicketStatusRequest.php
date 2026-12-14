<?php

namespace App\Http\Requests;

use App\Enums\StatusCategory;
use App\Models\Status;
use App\Models\Ticket;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateTicketStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->ticket();

        if (! $this->user()->can('changeStatus', $ticket)) {
            return false;
        }

        $target = $this->targetStatus();

        if ($ticket->isDone() && $target !== null && $target->category !== StatusCategory::Done) {
            return $this->user()->can('reopen', $ticket);
        }

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status_id' => ['nullable', 'integer'],
            'category' => ['nullable', 'string'],
            'reason' => ['nullable', 'string', 'max:5000'],
            'complete_remaining_steps' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $ticket = $this->ticket();
            $target = $this->targetStatus();

            if ($target === null) {
                $validator->errors()->add('status_id', $this->filled('category')
                    ? "Tim {$ticket->team->name} tidak punya status kategori ini."
                    : 'Pilih status dari alur tim tiket ini.');

                return;
            }

            $needsReason = $target->category === StatusCategory::Paused
                || $target->category === StatusCategory::Done
                || ($ticket->isDone() && $target->category !== StatusCategory::Done);

            if ($needsReason && trim((string) $this->input('reason')) === '') {
                $validator->errors()->add('reason', match (true) {
                    $target->category === StatusCategory::Done => 'Isi catatan penyelesaian.',
                    $target->category === StatusCategory::Paused => 'Isi alasan menunggu.',
                    default => 'Isi alasan tiket dibuka kembali.',
                });
            }
        }];
    }

    public function ticket(): Ticket
    {
        return $this->route('ticket');
    }

    /**
     * The chosen status, or on the all-teams board the first status of the chosen category in the ticket's team.
     */
    public function targetStatus(): ?Status
    {
        $ticket = $this->ticket();

        if ($this->filled('category')) {
            $category = StatusCategory::tryFrom((string) $this->input('category'));

            return $category === null ? null : $ticket->team->firstStatusIn($category);
        }

        return Status::query()->active()->where('team_id', $ticket->team_id)->find($this->integer('status_id'));
    }
}
