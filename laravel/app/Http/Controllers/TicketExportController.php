<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Support\TicketFilters;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketExportController extends Controller
{
    /**
     * CSV of the list with the same filters and sort, with a BOM so Excel reads UTF-8.
     */
    public function __invoke(Request $request): StreamedResponse
    {
        $filters = TicketFilters::fromRequest($request);
        $tickets = $filters->sort($filters->filterSla(
            $filters->apply(Ticket::query()->with(['status', 'team', 'assignee'])->withProgress(), $request->user())->get()
        ));
        $tz = config('app.timezone');

        return response()->streamDownload(function () use ($tickets, $tz): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nomor', 'Judul', 'Jenis', 'Tim', 'Prioritas', 'Status', 'Progres', 'Penanggung jawab', 'Dibuat', 'Batas SLA', 'Status SLA'], escape: '');

            foreach ($tickets as $ticket) {
                $progress = $ticket->progress();
                $sla = $ticket->sla();
                fputcsv($out, [
                    $ticket->number,
                    $ticket->title,
                    $ticket->type->label(),
                    $ticket->team->name,
                    $ticket->priority->label(),
                    $ticket->status->label,
                    "{$progress['done']}/{$progress['total']} (".round($progress['percent'] * 100).'%)',
                    $ticket->assignee?->name ?? '',
                    $ticket->created_at->timezone($tz)->format('Y-m-d H:i'),
                    $sla->dueAt->timezone($tz)->format('Y-m-d H:i'),
                    $sla->label,
                ], escape: '');
            }

            fclose($out);
        }, 'tiket-engineer-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
