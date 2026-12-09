<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateCourtRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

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
        $court = $this->route('court');

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('courts', 'code')->ignore($court?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['futsal', 'badminton', 'padel'])],
            'spec_attribute' => ['nullable', 'string', 'max:80'],
            'base_day_rate' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'base_night_rate' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'description' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode lapangan wajib diisi.',
            'code.unique' => 'Kode lapangan sudah digunakan.',
            'name.required' => 'Nama lapangan wajib diisi.',
            'type.required' => 'Pilih jenis olahraga.',
            'type.in' => 'Jenis lapangan harus futsal, badminton, atau padel.',
            'base_day_rate.required' => 'Tarif siang wajib diisi.',
            'base_day_rate.numeric' => 'Tarif siang harus berupa angka.',
            'base_day_rate.min' => 'Tarif siang tidak boleh negatif.',
            'base_night_rate.required' => 'Tarif malam wajib diisi.',
            'base_night_rate.numeric' => 'Tarif malam harus berupa angka.',
            'base_night_rate.min' => 'Tarif malam tidak boleh negatif.',
            'photo.image' => 'Foto lapangan harus berupa gambar.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }
}
