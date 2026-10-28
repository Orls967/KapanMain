<?php

namespace App\Http\Requests;

use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $venue = $this->route('venue');

        return $this->user() !== null
            && ($venue instanceof Venue ? $this->user()->can('update', $venue) : $this->user()->isRole('owner'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'open_hour' => ['required', 'integer', 'min:0', 'max:23'],
            'close_hour' => ['required', 'integer', 'min:1', 'max:24', 'gt:open_hour'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama venue wajib diisi.',
            'name.string' => 'Nama venue harus berupa teks.',
            'name.max' => 'Nama venue maksimal 100 karakter.',
            'address.required' => 'Alamat venue wajib diisi.',
            'address.string' => 'Alamat venue harus berupa teks.',
            'address.max' => 'Alamat venue maksimal 255 karakter.',
            'city.required' => 'Kota wajib diisi.',
            'city.string' => 'Kota harus berupa teks.',
            'city.max' => 'Kota maksimal 100 karakter.',
            'phone.string' => 'Nomor telepon harus berupa teks.',
            'phone.max' => 'Nomor telepon maksimal 20 karakter.',
            'open_hour.required' => 'Jam buka wajib dipilih.',
            'open_hour.integer' => 'Jam buka harus berupa angka bulat.',
            'open_hour.min' => 'Jam buka minimal pukul 00.00.',
            'open_hour.max' => 'Jam buka maksimal pukul 23.00.',
            'close_hour.required' => 'Jam tutup wajib dipilih.',
            'close_hour.integer' => 'Jam tutup harus berupa angka bulat.',
            'close_hour.min' => 'Jam tutup minimal pukul 01.00.',
            'close_hour.max' => 'Jam tutup maksimal pukul 24.00.',
            'close_hour.gt' => 'Jam tutup harus lebih besar dari jam buka.',
        ];
    }
}

