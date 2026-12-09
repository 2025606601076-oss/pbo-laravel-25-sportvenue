<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourtRequest;
use App\Http\Requests\UpdateCourtRequest;
use App\Models\Court;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CourtController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'type' => ['nullable', 'in:futsal,badminton,padel'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);
        $search = trim((string) ($validated['q'] ?? ''));

        $courts = Court::query()
            ->with('pricingRule')
            ->withCount('bookings')
            ->when(
                $validated['type'] ?? null,
                static fn ($query, string $type) => $query->where('type', $type),
            )
            ->when($search !== '', static function ($query) use ($search): void {
                $query->where(static function ($nestedQuery) use ($search): void {
                    $nestedQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('code', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('type')
            ->orderBy('code')
            ->paginate(12)
            ->withQueryString();

        return view('courts.index', compact('courts'));
    }

    public function create(): View
    {
        return view('courts.form', ['court' => new Court]);
    }

    public function store(StoreCourtRequest $request): RedirectResponse
    {
        $attributes = $this->courtAttributes($request->validated());
        $attributes['status'] = 'active';

        if ($request->hasFile('photo')) {
            $attributes['photo_path'] = $request->file('photo')->store('courts', 'public');
        }

        Court::query()->create($attributes);

        return redirect()->route('courts.index')->with('success', 'Lapangan berhasil ditambahkan.');
    }

    public function edit(Court $court): View
    {
        return view('courts.form', compact('court'));
    }

    public function update(UpdateCourtRequest $request, Court $court): RedirectResponse
    {
        $attributes = $this->courtAttributes($request->validated());

        if ($request->hasFile('photo')) {
            $attributes['photo_path'] = $request->file('photo')->store('courts', 'public');
        }

        $court->update($attributes);

        return redirect()->route('courts.index')->with('success', 'Data lapangan berhasil diperbarui.');
    }

    public function destroy(Court $court): RedirectResponse
    {
        $court->status = $court->status === 'active' ? 'maintenance' : 'active';
        $court->save();

        $message = $court->status === 'maintenance'
            ? 'Lapangan ditandai sedang maintenance.'
            : 'Lapangan kembali aktif.';

        return redirect()->route('courts.index')->with('success', $message);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function courtAttributes(array $validated): array
    {
        $specification = match ($validated['type']) {
            'futsal' => [
                'floor_type' => $validated['spec_attribute'] ?: 'interlock',
                'facilities' => [],
            ],
            'badminton' => [
                'carpet_grade' => $validated['spec_attribute'] ?: 'standard',
                'includes_shuttlecock_fee' => false,
                'facilities' => [],
            ],
            'padel' => [
                'is_indoor' => filter_var($validated['spec_attribute'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'racket_rental_included' => false,
                'facilities' => [],
            ],
        };

        return [
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'spec_attribute' => $specification,
            'base_day_rate' => $validated['base_day_rate'],
            'base_night_rate' => $validated['base_night_rate'],
            'description' => $validated['description'] ?? null,
        ];
    }
}
