<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HolidayController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        if (Holiday::query()->whereDate('date', $validated['date'])->exists()) {
            return back()->withErrors(['date' => 'Tanggal ini sudah ada di daftar hari libur.'])->withInput();
        }

        Holiday::query()->create($validated);

        return redirect()->route('admin.sla.edit')->with('status', 'Hari libur ditambahkan');
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return redirect()->route('admin.sla.edit')->with('status', 'Hari libur dihapus');
    }
}
