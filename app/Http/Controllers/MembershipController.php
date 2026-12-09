<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreMembershipRequest;
use App\Models\Court;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class MembershipController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:active,expired,suspended'],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));

        $memberships = Membership::query()
            ->with(['user', 'court'])
            ->when($request->user()->role === 'member', static function ($query) use ($request): void {
                $query->where('user_id', $request->user()->getKey());
            })
            ->when($filters['status'] ?? null, static function ($query, string $status): void {
                $query->where('status', $status);
            })
            ->when($search !== '', static function ($query) use ($search): void {
                $query->whereHas('user', static function ($userQuery) use ($search): void {
                    $userQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('memberships.index', compact('memberships'));
    }

    public function create(): View
    {
        return view('memberships.form', [
            'membership' => new Membership,
            'members' => User::query()->where('role', 'member')->orderBy('name')->get(),
            'courts' => Court::query()->where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreMembershipRequest $request): RedirectResponse
    {
        $attributes = $request->validated();
        $attributes['used_hours'] = $attributes['used_hours'] ?? 0;
        $attributes['status'] = 'active';

        Membership::query()->create($attributes);

        return redirect()->route('memberships.index')->with('success', 'Paket member berhasil dibuat.');
    }

    public function edit(Membership $membership): View
    {
        $membership->load(['user', 'court']);

        return view('memberships.form', [
            'membership' => $membership,
            'members' => User::query()->where('role', 'member')->orderBy('name')->get(),
            'courts' => Court::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Membership $membership): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'expired', 'suspended'])],
            'monthly_quota_hours' => ['required', 'integer', 'min:1', 'max:744'],
            'used_hours' => ['required', 'integer', 'min:0', 'lte:monthly_quota_hours'],
            'discount_percent' => ['required', 'numeric', 'between:0,100'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ], [
            'status.required' => 'Status paket wajib dipilih.',
            'status.in' => 'Status paket tidak valid.',
            'monthly_quota_hours.required' => 'Kuota bulanan wajib diisi.',
            'used_hours.lte' => 'Jam terpakai tidak boleh melebihi kuota bulanan.',
            'discount_percent.between' => 'Diskon harus berada antara 0 dan 100 persen.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ]);

        $membership->update($validated);

        return redirect()->route('memberships.index')->with('success', 'Paket member berhasil diperbarui.');
    }

    public function destroy(Membership $membership): RedirectResponse
    {
        $membership->update(['status' => 'suspended']);

        return redirect()->route('memberships.index')->with('success', 'Paket member telah dinonaktifkan.');
    }
}
