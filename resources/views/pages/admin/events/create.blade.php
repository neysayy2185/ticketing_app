@extends('layouts.admin_layouts')

@section('title', 'Tambah Event Baru')

@section('content')
<div class="max-w-4xl mx-auto bg-white p-8 rounded-xl shadow-md my-6">
    <div class="flex items-center justify-between border-b pb-4 mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Form Tambah Event Baru</h1>
        <a href="{{ route('admin.events.index') }}" class="text-sm text-blue-600 hover:underline">← Kembali ke Daftar Event</a>
    </div>

    <!-- Alert Error Validasi -->
    @if ($errors->any())
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6 shadow-sm">
            <p class="font-bold">Terdapat kesalahan input:</p>
            <ul class="list-disc list-inside text-sm mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.events.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Judul Event -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Judul Event <span class="text-red-500">*</span></label>
                <input type="text" name="judul" value="{{ old('judul') }}" required placeholder="Nama konser / event..." class="input input-bordered w-full border-gray-300 rounded-lg p-3">
            </div>

            <!-- Kategori Event -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Kategori Event <span class="text-red-500">*</span></label>
                <select name="kategori_id" required class="select select-bordered w-full border-gray-300 rounded-lg p-3">
                    <option value="" disabled selected>Pilih Kategori</option>
                    @foreach($kategoris as $kat)
                        <option value="{{ $kat->id }}" {{ old('kategori_id') == $kat->id ? 'selected' : '' }}>
                            {{ $kat->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Lokasi Event -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Lokasi Event <span class="text-red-500">*</span></label>
                <input type="text" name="lokasi" value="{{ old('lokasi') }}" required placeholder="Contoh: Indonesia Arena, Jakarta" class="input input-bordered w-full border-gray-300 rounded-lg p-3">
            </div>

            <!-- Tanggal & Waktu -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal & Waktu <span class="text-red-500">*</span></label>
                <input type="datetime-local" name="tanggal_waktu" value="{{ old('tanggal_waktu') }}" required class="input input-bordered w-full border-gray-300 rounded-lg p-3">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
            <!-- Gambar Banner -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Gambar Banner (Maks. 2MB)</label>
                <input type="file" id="input-gambar" name="gambar" accept="image/*" class="file-input file-input-bordered w-full border-gray-300">
            </div>

            <!-- Preview Gambar -->
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1">Preview Gambar</label>
                <div class="border-2 border-dashed border-gray-300 rounded-lg p-2 h-44 flex items-center justify-center bg-gray-50 overflow-hidden">
                    <img id="preview-img" src="" alt="Preview" class="hidden w-full h-full object-cover rounded-md">
                    <span id="preview-placeholder" class="text-gray-400 text-sm">Belum ada gambar terpilih</span>
                </div>
            </div>
        </div>

        <!-- Deskripsi Event -->
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Deskripsi Event <span class="text-red-500">*</span></label>
            <textarea name="deskripsi" rows="4" required placeholder="Tuliskan detail event di sini..." class="textarea textarea-bordered w-full border-gray-300 rounded-lg p-3">{{ old('deskripsi') }}</textarea>
        </div>

        <!-- Section Tiket -->
        <div class="border-t pt-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold text-gray-800">Manajemen Tiket Event</h2>
                <button type="button" id="btn-tambah-tiket" class="btn btn-success text-white px-4 py-2 rounded-lg font-semibold flex items-center gap-1 bg-green-600 hover:bg-green-700">
                    + Tambah Tiket
                </button>
            </div>

            <!-- Container untuk List Tiket Dinamis -->
            <div id="ticket-container" class="space-y-4">
                <!-- Baris tiket pertama (Wajib diisi minimal satu) -->
                <div class="ticket-row grid grid-cols-1 md:grid-cols-4 gap-4 p-4 bg-gray-50 rounded-xl border border-gray-200 relative">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Tipe Tiket <span class="text-red-500">*</span></label>
                        <!-- Menggunakan nama input 'tikets' agar lolos validasi Laravel, pilihan tipe disesuaikan 'reguler' dan 'premium' -->
                        <select name="tikets[0][tipe]" required class="select select-bordered select-sm w-full">
                            <option value="reguler" selected>Reguler</option>
                            <option value="premium">Premium</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Harga (Rupiah) <span class="text-red-500">*</span></label>
                        <input type="number" name="tikets[0][harga]" required min="0" placeholder="Contoh: 150000" class="input input-bordered input-sm w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Stok <span class="text-red-500">*</span></label>
                        <input type="number" name="tikets[0][stok]" required min="0" placeholder="Contoh: 100" class="input input-bordered input-sm w-full">
                    </div>
                    <div class="flex items-end justify-between">
                        <div class="w-full">
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Deskripsi (Opsional)</label>
                            <input type="text" name="tikets[0][deskripsi]" placeholder="Benefit, posisi dll" class="input input-bordered input-sm w-full">
                        </div>
                        <button type="button" class="btn btn-sm btn-error text-white ml-2 opacity-50 cursor-not-allowed" disabled>✕</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Buttons -->
        <div class="flex justify-end gap-3 border-t pt-6">
            <a href="{{ route('admin.events.index') }}" class="btn btn-ghost">Batalkan</a>
            <button type="submit" class="btn btn-primary bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-semibold">Simpan Event</button>
        </div>
    </form>
</div>

<!-- JAVASCRIPT UNTUK PREVIEW GAMBAR & TAMBAH TIKET DINAMIS -->
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // --- 1. LOGIKA PREVIEW GAMBAR ---
        const inputGambar = document.getElementById('input-gambar');
        const previewImg = document.getElementById('preview-img');
        const previewPlaceholder = document.getElementById('preview-placeholder');

        if (inputGambar) {
            inputGambar.addEventListener('change', function () {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        previewImg.src = e.target.result;
                        previewImg.classList.remove('hidden');
                        previewPlaceholder.classList.add('hidden');
                    }
                    reader.readAsDataURL(file);
                } else {
                    previewImg.src = "";
                    previewImg.classList.add('hidden');
                    previewPlaceholder.classList.remove('hidden');
                }
            });
        }

        // --- 2. LOGIKA DYNAMIC TICKET FORM ---
        const ticketContainer = document.getElementById('ticket-container');
        const btnTambahTiket = document.getElementById('btn-tambah-tiket');
        let ticketIndex = 1; // Index baris baru dimulai dari 1 karena index 0 sudah ada default

        if (btnTambahTiket && ticketContainer) {
            btnTambahTiket.addEventListener('click', function () {
                // Buat baris form tiket baru
                const newRow = document.createElement('div');
                newRow.className = "ticket-row grid grid-cols-1 md:grid-cols-4 gap-4 p-4 bg-gray-50 rounded-xl border border-gray-200 relative mt-4";
                newRow.innerHTML = `
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Tipe Tiket <span class="text-red-500">*</span></label>
                        <select name="tikets[${ticketIndex}][tipe]" required class="select select-bordered select-sm w-full">
                            <option value="reguler" selected>Reguler</option>
                            <option value="premium">Premium</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Harga (Rupiah) <span class="text-red-500">*</span></label>
                        <input type="number" name="tikets[${ticketIndex}][harga]" required min="0" placeholder="Contoh: 150000" class="input input-bordered input-sm w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Stok <span class="text-red-500">*</span></label>
                        <input type="number" name="tikets[${ticketIndex}][stok]" required min="0" placeholder="Contoh: 100" class="input input-bordered input-sm w-full">
                    </div>
                    <div class="flex items-end justify-between">
                        <div class="w-full">
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Deskripsi (Opsional)</label>
                            <input type="text" name="tikets[${ticketIndex}][deskripsi]" placeholder="Benefit, posisi dll" class="input input-bordered input-sm w-full">
                        </div>
                        <button type="button" class="btn btn-sm btn-error text-white ml-2 btn-hapus-tiket">✕</button>
                    </div>
                `;

                ticketContainer.appendChild(newRow);
                ticketIndex++; // Naikkan counter indeks agar unik tiap tiket baru
            });

            // Logika Hapus Baris Tiket (Event Delegation)
            ticketContainer.addEventListener('click', function (e) {
                if (e.target && e.target.classList.contains('btn-hapus-tiket')) {
                    e.target.closest('.ticket-row').remove();
                }
            });
        }
    });
</script>
@endsection
