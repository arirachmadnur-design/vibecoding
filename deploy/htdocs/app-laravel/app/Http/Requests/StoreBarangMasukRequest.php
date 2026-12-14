<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBarangMasukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Form lama mengirim satu barang di level atas. Normalkan menjadi
     * array items agar service yang sama bisa menangani satu atau banyak item.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('items') && $this->filled('barang_id')) {
            $this->merge([
                'items' => [[
                    'barang_id' => $this->input('barang_id'),
                    'jumlah' => $this->input('jumlah'),
                    'harga_beli' => $this->input('harga_beli'),
                ]],
            ]);
        }

        $noFaktur = $this->input('no_faktur_supplier');

        if (is_string($noFaktur)) {
            $this->merge([
                'no_faktur_supplier' => trim($noFaktur) === '' ? null : trim($noFaktur),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date'],
            'supplier_id' => ['required', 'integer', Rule::exists('supplier', 'id')],
            'no_faktur_supplier' => ['nullable', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.barang_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('barang', 'id')->where(
                    fn ($query) => $query->where('is_jasa', false)->where('is_aktif', true)
                ),
            ],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga_beli' => ['required', 'numeric', 'min:0'],
            'items.*.foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=100'],
            'items.*.hapus_foto' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal barang masuk wajib diisi.',
            'tanggal.date' => 'Tanggal barang masuk tidak valid.',
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'supplier_id.exists' => 'Supplier yang dipilih tidak ditemukan.',
            'no_faktur_supplier.max' => 'Nomor faktur supplier maksimal 255 karakter.',
            'keterangan.max' => 'Keterangan maksimal 1000 karakter.',
            'items.required' => 'Nota barang masuk minimal berisi satu item.',
            'items.min' => 'Nota barang masuk minimal berisi satu item.',
            'items.max' => 'Satu nota maksimal berisi 100 item.',
            'items.*.barang_id.required' => 'Barang wajib dipilih pada setiap baris.',
            'items.*.barang_id.exists' => 'Barang yang dipilih tidak ditemukan, tidak aktif, atau merupakan barang jasa.',
            'items.*.barang_id.distinct' => 'Barang yang sama tidak boleh dipilih lebih dari sekali dalam satu nota.',
            'items.*.jumlah.required' => 'Jumlah barang wajib diisi.',
            'items.*.jumlah.min' => 'Jumlah barang minimal 1.',
            'items.*.harga_beli.required' => 'Harga beli wajib diisi.',
            'items.*.harga_beli.min' => 'Harga beli tidak boleh negatif.',
            'items.*.foto.image' => 'Foto barang pada baris :position harus berupa gambar.',
            'items.*.foto.mimes' => 'Format foto barang harus JPG, JPEG, PNG, atau WEBP.',
            'items.*.foto.max' => 'Ukuran foto barang maksimal 2 MB.',
            'items.*.foto.dimensions' => 'Lebar foto barang minimal 100 piksel.',
            'items.*.foto.uploaded' => 'Foto barang gagal diunggah. Pastikan ukurannya tidak melebihi batas server.',
            'items.*.hapus_foto.boolean' => 'Pilihan hapus foto tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items.*.barang_id' => 'barang',
            'items.*.jumlah' => 'jumlah',
            'items.*.harga_beli' => 'harga beli',
            'items.*.foto' => 'foto barang',
            'items.*.hapus_foto' => 'hapus foto',
        ];
    }
}
