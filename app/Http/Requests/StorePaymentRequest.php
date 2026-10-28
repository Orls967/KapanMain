<?php

namespace App\Http\Requests;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $booking = $this->route('booking');

        return $this->user() !== null
            && $booking instanceof Booking
            && $this->user()->can('uploadPayment', $booking)
            && $this->user()->can('create', [Payment::class, $booking]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'method' => ['required', 'string', 'in:transfer,ewallet'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proof.required' => 'Bukti pembayaran DP wajib diunggah.',
            'proof.file' => 'Bukti pembayaran harus berupa berkas yang valid.',
            'proof.mimes' => 'Format bukti pembayaran harus berupa JPG, JPEG, PNG, atau PDF.',
            'proof.max' => 'Ukuran berkas bukti pembayaran maksimal 2 MB (2048 KB).',
            'method.required' => 'Metode pembayaran wajib dipilih.',
            'method.in' => 'Metode pembayaran harus salah satu dari: transfer atau e-wallet.',
        ];
    }
}

