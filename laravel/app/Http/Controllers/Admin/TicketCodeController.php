<?php

namespace App\Http\Controllers\Admin;

use App\Actions\GenerateTicketNumber;
use App\Actions\UpdateTicketCodeFormat;
use App\Enums\TicketType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTicketCodeFormatRequest;
use App\Models\Team;
use App\Models\TicketCodeSetting;
use App\Support\TicketCode\TicketCodeFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketCodeController extends Controller
{
    public function edit(Request $request, GenerateTicketNumber $generateTicketNumber): View
    {
        $format = TicketCodeSetting::current()->format();

        return view('admin.ticket-code', [
            'format' => $format,
            'preview' => $this->preview($format, $request, $generateTicketNumber),
            'previewTeam' => $this->previewTeam($request),
        ]);
    }

    /**
     * The next code for each type, without taking it.
     *
     * @return array<string, string>
     */
    private function preview(TicketCodeFormat $format, Request $request, GenerateTicketNumber $generateTicketNumber): array
    {
        $team = $this->previewTeam($request);

        return collect(TicketType::cases())->mapWithKeys(fn (TicketType $type): array => [
            $type->value => $generateTicketNumber->preview($type, $team?->code ?? 'TIM', now(), $format),
        ])->all();
    }

    public function previewJson(UpdateTicketCodeFormatRequest $request, GenerateTicketNumber $generateTicketNumber): JsonResponse
    {
        return response()->json(['codes' => $this->preview($request->ticketCodeFormat(), $request, $generateTicketNumber)]);
    }

    public function update(UpdateTicketCodeFormatRequest $request, UpdateTicketCodeFormat $updateTicketCodeFormat): RedirectResponse
    {
        $updateTicketCodeFormat->handle($request->ticketCodeFormat(), $request->user());

        return redirect()->route('admin.ticket-code.edit')->with('status', 'Format kode tiket disimpan. Berlaku untuk tiket baru.');
    }

    private function previewTeam(Request $request): ?Team
    {
        return $request->user()->teams->first() ?? Team::query()->orderBy('name')->first();
    }
}
