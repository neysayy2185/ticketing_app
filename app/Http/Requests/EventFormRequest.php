<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EventFormRequest extends FormRequest
{
    /**
     * Task 3.4: Authorize Method
     * Memastikan hanya user dengan role 'admin' yang boleh mengakses.
     */
    public function authorize(): bool
    {
        // Memastikan user sudah login dan memiliki role 'admin'
        return auth()->check() && auth()->user()->role === 'admin';
    }

    /**
     * Task 3.2: Define Validation Rules
     * Menentukan aturan validasi untuk data Event dan Tiket.
     */
    public function rules(): array
    {
        return [
            // Rules untuk Event
            'judul'         => ['required', 'string', 'max:255'],
            'deskripsi'     => ['required', 'string'],
            'lokasi'        => ['required', 'string', 'max:255'],
            'kategori_id'   => ['required', 'exists:kategoris,id'],
            'tanggal_waktu' => ['required', 'date', 'after:now'],
            'gambar'        => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],

            // Rules untuk Tikets (array)
            'tikets'          => ['required', 'array', 'min:1'],
            'tikets.*.tipe'   => ['required', 'in:reguler,premium'],
            'tikets.*.harga'  => ['required', 'numeric', 'min:0'],
            'tikets.*.stok'   => ['required', 'integer', 'min:0'],
            'tikets.*.id'     => ['nullable', 'exists:tikets,id'],
        ];
    }

    /**
     * Task 3.3: Define Custom Messages
     * Menambahkan custom error messages dalam Bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            // Custom Messages untuk Event
            'judul.required'         => 'Judul event wajib diisi.',
            'judul.string'           => 'Judul event harus berupa teks.',
            'judul.max'              => 'Judul event tidak boleh lebih dari 255 karakter.',

            'deskripsi.required'     => 'Deskripsi event wajib diisi.',
            'deskripsi.string'       => 'Deskripsi event harus berupa teks.',

            'lokasi.required'        => 'Lokasi event wajib diisi.',
            'lokasi.string'          => 'Lokasi event harus berupa teks.',
            'lokasi.max'             => 'Lokasi event tidak boleh lebih dari 255 karakter.',

            'kategori_id.required'   => 'Kategori wajib dipilih.',
            'kategori_id.exists'     => 'Kategori yang dipilih tidak valid.',

            'tanggal_waktu.required' => 'Tanggal dan waktu event wajib diisi.',
            'tanggal_waktu.date'     => 'Format tanggal dan waktu tidak valid.',
            'tanggal_waktu.after'    => 'Tanggal dan waktu event harus di masa depan.',

            'gambar.image'           => 'Berkas harus berupa gambar.',
            'gambar.mimes'           => 'Format gambar harus berupa jpg, jpeg, atau png.',
            'gambar.max'             => 'Ukuran gambar maksimal adalah 2MB.',

            // Custom Messages untuk Tikets
            'tikets.required'        => 'Minimal harus menyediakan 1 tiket.',
            'tikets.array'           => 'Data tiket harus berbentuk list/array.',
            'tikets.min'             => 'Minimal harus menyediakan 1 jenis tiket.',

            'tikets.*.tipe.required'  => 'Tipe tiket wajib diisi.',
            'tikets.*.tipe.in'        => 'Tipe tiket harus berupa reguler atau premium.',

            'tikets.*.harga.required' => 'Harga tiket wajib diisi.',
            'tikets.*.harga.numeric'  => 'Harga tiket harus berupa angka.',
            'tikets.*.harga.min'      => 'Harga tiket tidak boleh kurang dari 0.',

            'tikets.*.stok.required'  => 'Stok tiket wajib diisi.',
            'tikets.*.stok.integer'   => 'Stok tiket harus berupa bilangan bulat.',
            'tikets.*.stok.min'       => 'Stok tiket tidak boleh kurang dari 0.',

            'tikets.*.id.exists'      => 'Tiket yang akan diperbarui tidak valid.',
        ];
    }
}
