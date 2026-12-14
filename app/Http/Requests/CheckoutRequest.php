<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barang_id' => ['required', 'integer', 'exists:barang,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'metode_pembayaran' => ['required', 'string', Rule::in(['tunai', 'qr'])],
            // QR selalu dibayar penuh, jadi nominal bayar tidak wajib dikirim.
            // Untuk tunai, bayar wajib dan minimal 1.
            'bayar' => ['exclude_unless:metode_pembayaran,tunai', 'required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'idempotency_key.required' => 'Idempotency key wajib dikirim.',
            'items.required' => 'Keranjang tidak boleh kosong.',
            'items.min' => 'Keranjang minimal berisi satu barang.',
            'items.*.barang_id.exists' => 'Barang yang dipilih tidak ditemukan.',
            'items.*.jumlah.min' => 'Jumlah barang minimal 1.',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
            'metode_pembayaran.in' => 'Metode pembayaran harus tunai atau QR.',
            'bayar.required' => 'Uang bayar wajib diisi untuk pembayaran tunai.',
            'bayar.integer' => 'Uang bayar harus berupa angka.',
            'bayar.min' => 'Uang bayar harus lebih dari 0.',
        ];
    }
}
