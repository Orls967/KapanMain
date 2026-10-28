<?php

namespace App\Http\Requests;

use App\Models\Booking;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('create', Booking::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'court_id' => ['required', 'integer', 'exists:courts,id'],
            'date' => ['required', 'date'],
            'start_hour' => ['required', 'integer', 'min:0', 'max:23'],
            'duration' => ['required', 'integer', 'min:1', 'max:'.config('kapanmain.max_duration_hours', 4)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'court_id.required' => 'Silakan pilih lapangan terlebih dahulu.',
            'court_id.integer' => 'Pilihan lapangan tidak valid.',
            'court_id.exists' => 'Lapangan yang dipilih tidak ditemukan.',
            'date.required' => 'Tanggal bermain wajib dipilih.',
            'date.date' => 'Format tanggal bermain tidak valid.',
            'start_hour.required' => 'Silakan pilih jam mulai bermain.',
            'start_hour.integer' => 'Jam mulai harus berupa angka bulat.',
            'start_hour.min' => 'Jam mulai minimal pukul 00.00.',
            'start_hour.max' => 'Jam mulai maksimal pukul 23.00.',
            'duration.required' => 'Durasi bermain wajib dipilih.',
            'duration.integer' => 'Durasi bermain harus berupa angka bulat.',
            'duration.min' => 'Durasi pemesanan 1 sampai 4 jam.',
            'duration.max' => 'Durasi pemesanan 1 sampai 4 jam.',
        ];
    }
}

