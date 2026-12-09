<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $booking = $this->route('booking');
        $user = $this->user();

        return $user !== null
            && $booking instanceof Booking
            && (
                in_array($user->role, ['admin', 'staff'], true)
                || (int) $booking->user_id === (int) $user->getKey()
            );
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'payment_type' => ['required', Rule::in(['dp', 'settlement', 'full'])],
            'payment_method' => ['required', Rule::in(['transfer_bank', 'qris', 'cash'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_type.required' => 'Pilih jenis pembayaran.',
            'payment_type.in' => 'Jenis pembayaran tidak valid.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.numeric' => 'Nominal pembayaran harus berupa angka.',
            'amount.gt' => 'Nominal pembayaran harus lebih dari nol.',
            'proof.mimes' => 'Bukti harus berformat JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ];
    }
}
