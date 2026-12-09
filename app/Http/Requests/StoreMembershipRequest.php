<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && in_array($this->user()->role, ['admin', 'staff'], true);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'member'),
            ],
            'court_id' => ['nullable', 'integer', 'exists:courts,id'],
            'plan_name' => ['required', Rule::in(['Silver', 'Gold', 'Platinum'])],
            'discount_percent' => ['required', 'numeric', 'between:0,100'],
            'routine_day' => [
                'required',
                Rule::in(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']),
            ],
            'routine_start_hour' => ['required', 'integer', 'between:6,22'],
            'routine_duration_hours' => ['required', 'integer', 'between:1,17'],
            'monthly_quota_hours' => ['required', 'integer', 'min:1', 'max:744'],
            'used_hours' => ['nullable', 'integer', 'min:0', 'lte:monthly_quota_hours'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'Pilih akun member.',
            'user_id.exists' => 'Akun member tidak ditemukan.',
            'court_id.exists' => 'Lapangan yang dipilih tidak ditemukan.',
            'plan_name.required' => 'Pilih paket member.',
            'plan_name.in' => 'Paket harus Silver, Gold, atau Platinum.',
            'discount_percent.required' => 'Persentase diskon wajib diisi.',
            'discount_percent.between' => 'Diskon harus berada antara 0 dan 100 persen.',
            'routine_day.required' => 'Pilih hari jadwal rutin.',
            'routine_start_hour.required' => 'Jam rutin wajib diisi.',
            'routine_start_hour.between' => 'Jam mulai harus antara 06:00 dan 22:00.',
            'routine_duration_hours.required' => 'Durasi rutin wajib diisi.',
            'monthly_quota_hours.required' => 'Kuota bulanan wajib diisi.',
            'used_hours.lte' => 'Jam terpakai tidak boleh melebihi kuota bulanan.',
            'start_date.required' => 'Tanggal mulai paket wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ];
    }
}
