<?php

namespace App\Http\Controllers;

use App\Actions\ChangeTicketStatus;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class TicketStatusController extends Controller
{
    /**
     * Used by drag-and-drop, the status picker and the status dialog.
     */
    public function update(UpdateTicketStatusRequest $request, Ticket $ticket, ChangeTicketStatus $changeTicketStatus): RedirectResponse|JsonResponse
    {
        $target = $request->targetStatus();
        $changeTicketStatus->handle(
            $ticket,
            $target,
            $request->user(),
            $request->input('reason'),
            $request->boolean('complete_remaining_steps'),
        );

        $message = "{$ticket->number} dipindahkan ke {$target->label}";

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
