<?php

namespace App\Http\Controllers;

use App\Enums\TicketEventKind;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketNoteController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse|JsonResponse
    {
        $this->authorize('addNote', $ticket);

        $validated = $request->validate(['body' => ['required', 'string', 'max:5000']], ['body.required' => 'Tulis catatan terlebih dahulu.']);

        $ticket->events()->create([
            'actor_id' => $request->user()->id,
            'kind' => TicketEventKind::Note,
            'body' => trim($validated['body']),
            'created_at' => now(),
        ]);
        $ticket->touch();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Catatan disimpan']);
        }

        return back()->with('status', 'Catatan disimpan');
    }
}
