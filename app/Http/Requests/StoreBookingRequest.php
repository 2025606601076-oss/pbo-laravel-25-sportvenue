<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->is_active;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'membership_id' => ['nullable', 'integer', 'exists:memberships,id'],
            'booking_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_hour' => ['required', 'integer', 'between:6,22'],
            'duration_hours' => ['required', 'integer', 'between:1,17'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'court_id.required' => 'Pilih lapangan yang ingin dipesan.',
            'court_id.exists' => 'Lapangan yang dipilih tidak ditemukan.',
            'membership_id.exists' => 'Paket member yang dipilih tidak ditemukan.',
            'booking_date.required' => 'Tanggal main wajib diisi.',
            'booking_date.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'booking_date.after_or_equal' => 'Tanggal main tidak boleh sebelum hari ini.',
            'start_hour.required' => 'Jam mulai wajib dipilih.',
            'start_hour.between' => 'Jam mulai harus berada antara 06:00 dan 22:00.',
            'duration_hours.required' => 'Durasi main wajib dipilih.',
            'duration_hours.between' => 'Durasi main harus antara 1 dan 17 jam.',
        ];
    }
}
