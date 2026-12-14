<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketType;
use App\Http\Controllers\Controller;
use App\Models\StepTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StepTemplateController extends Controller
{
    public function edit(): View
    {
        return view('admin.step-templates', [
            'templates' => StepTemplate::query()->orderBy('position')->get()->groupBy(fn (StepTemplate $t) => $t->ticket_type->value),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];

        foreach (TicketType::cases() as $type) {
            $rules["steps.{$type->value}"] = ['nullable', 'string', 'max:5000'];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($validated): void {
            foreach (TicketType::cases() as $type) {
                $lines = collect(preg_split('/\R/', (string) ($validated['steps'][$type->value] ?? '')))
                    ->map(fn (string $line): string => mb_substr(trim($line), 0, 200))->filter()->values();

                if ($lines->isEmpty()) {
                    continue;
                }

                StepTemplate::query()->where('ticket_type', $type)->delete();
                $lines->each(fn (string $text, int $position) => StepTemplate::query()->create([
                    'ticket_type' => $type, 'position' => $position, 'text' => $text,
                ]));
            }
        });

        return redirect()->route('admin.step-templates.edit')->with('status', 'Template langkah disimpan. Berlaku untuk tiket baru.');
    }
}
