<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Priority;
use App\Enums\SlaUnit;
use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Models\SlaPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SlaPolicyController extends Controller
{
    public function edit(): View
    {
        return view('admin.sla', [
            'policies' => SlaPolicy::query()->get()->keyBy(fn (SlaPolicy $p) => $p->priority->value),
            'holidays' => Holiday::query()->orderBy('date')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];

        foreach (Priority::cases() as $priority) {
            $rules["policies.{$priority->value}.amount"] = ['required', 'integer', 'min:1', 'max:1000'];
            $rules["policies.{$priority->value}.unit"] = ['required', Rule::enum(SlaUnit::class)];
        }

        $validated = $request->validate($rules);

        foreach (Priority::cases() as $priority) {
            SlaPolicy::query()->updateOrCreate(['priority' => $priority], [
                'amount' => (int) $validated['policies'][$priority->value]['amount'],
                'unit' => SlaUnit::from($validated['policies'][$priority->value]['unit']),
            ]);
        }

        return redirect()->route('admin.sla.edit')->with('status', 'Kebijakan SLA disimpan. Berlaku untuk tiket baru dan perubahan prioritas.');
    }
}
