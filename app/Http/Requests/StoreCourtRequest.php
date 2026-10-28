<?php

namespace App\Http\Requests;

use App\Models\Court;
use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourtRequest extends FormRequest
{
    public function authorize(): bool
    {
        $venue = $this->route('venue');

        return $this->user() !== null
            && ($venue instanceof Venue
                ? $this->user()->can('create', [Court::class, $venue])
                : $this->user()->isRole('owner'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'sport_type' => ['required', 'string', 'in:futsal,badminton,mini_soccer'],
            'price_per_hour' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lapangan wajib diisi.',
            'name.string' => 'Nama lapangan harus berupa teks.',
            'name.max' => 'Nama lapangan maksimal 100 karakter.',
            'sport_type.required' => 'Jenis olahraga wajib dipilih.',
            'sport_type.in' => 'Jenis olahraga harus salah satu dari: futsal, badminton, atau mini soccer.',
            'price_per_hour.required' => 'Harga sewa per jam wajib diisi.',
            'price_per_hour.integer' => 'Harga sewa per jam harus berupa angka bulat.',
            'price_per_hour.min' => 'Harga sewa per jam minimal Rp 1.000.',
            'price_per_hour.max' => 'Harga sewa per jam maksimal Rp 10.000.000.',
            'is_active.boolean' => 'Status lapangan tidak valid.',
        ];
    }
}

