<?php

namespace App\Http\Controllers;

use App\Actions\ManageTicketSteps;
use App\Models\Ticket;
use App\Models\TicketStep;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketStepController extends Controller
{
    public function __construct(private ManageTicketSteps $steps) {}

    public function store(Request $request, Ticket $ticket): RedirectResponse|JsonResponse
    {
        $this->authorize('manageSteps', $ticket);
        $validated = $request->validate(['text' => ['required', 'string', 'max:200']]);

        $this->steps->add($ticket, trim($validated['text']), $request->user());

        return $this->respond($request, 'Langkah ditambahkan');
    }

    public function update(Request $request, Ticket $ticket, TicketStep $step): RedirectResponse|JsonResponse
    {
        $this->authorize('manageSteps', $ticket);
        $validated = $request->validate([
            'done' => ['sometimes', 'boolean'],
            'text' => ['sometimes', 'required', 'string', 'max:200'],
        ]);

        if (array_key_exists('text', $validated)) {
            $this->steps->rename($step, trim($validated['text']), $request->user());
        }

        if (array_key_exists('done', $validated)) {
            $this->steps->toggle($step, (bool) $validated['done'], $request->user());
        }

        $progress = $ticket->fresh('steps')->progress();
        $message = $progress['total'] > 0 && $progress['done'] === $progress['total'] && ! $ticket->isDone()
            ? 'Semua langkah selesai. Tiket siap ditutup.'
            : 'Langkah disimpan';

        return $this->respond($request, $message);
    }

    public function destroy(Request $request, Ticket $ticket, TicketStep $step): RedirectResponse|JsonResponse
    {
        $this->authorize('manageSteps', $ticket);
        $this->steps->remove($step, $request->user());

        return $this->respond($request, 'Langkah dihapus');
    }

    private function respond(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
