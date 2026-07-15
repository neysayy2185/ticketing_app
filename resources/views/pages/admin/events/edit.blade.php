@extends('layouts.admin_layouts')

@section('content')
<!-- DATA SOURCE: Menyimpan data dari controller dengan aman tanpa merusak struktur HTML/JS -->
<div id="ticket-data-source" data-tickets="{{ is_string($ticketsJson) ? $ticketsJson : json_encode($ticketsJson ?? []) }}" class="hidden"></div>

<div class="container mx-auto p-6 max-w-5xl space-y-6" x-data="eventForm()">

    <!-- Back Button -->
    <div>
        <a href="{{ route('admin.events.index') }}" class="inline-flex items-center text-gray-600 hover:text-gray-900 transition font-medium">
            &larr; Kembali ke Daftar Event
        </a>
    </div>

    <!-- Warning Alert jika sudah ada penjualan tiket -->
    @if($hasSales)
        <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-4 rounded-lg text-sm shadow-sm flex items-start space-x-3">
            <svg class="w-5 h-5 text-amber-600 mt-0.5 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
            </svg>
            <div>
                <span class="font-bold">Peringatan:</span> "Event ini sudah memiliki penjualan tiket. Beberapa data tidak dapat diubah."
            </div>
        </div>
    @endif

    <!-- Form Card -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 bg-gray-50">
            <h2 class="text-xl font-bold text-gray-800">Form Edit Event</h2>
        </div>

        <form action="{{ route('admin.events.update', $event->id) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            <!-- Global Error Messages -->
            @if ($errors->any())
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg text-sm">
                    <p class="font-bold">Terdapat kesalahan input:</p>
                    <ul class="list-disc pl-5 mt-1 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Fields Event (Grid 2 columns) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- 1. Judul Event -->
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700">
                        Judul Event <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="judul" value="{{ old('judul', $event->judul) }}" required
                        class="input input-bordered w-full rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-blue-500 @error('judul') border-red-500 @enderror">
                    @error('judul') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <!-- 2. Kategori Dropdown -->
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700">
                        Kategori Event <span class="text-red-500">*</span>
                    </label>
                    <select name="kategori_id" required
                        class="select select-bordered w-full rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-blue-500 @error('kategori_id') border-red-500 @enderror">
                        <option value="">-- Pilih Kategori --</option>
                        @foreach($kategoris as $kategori)
                            <option value="{{ $kategori->id }}" {{ old('kategori_id', $event->kategori_id) == $kategori->id ? 'selected' : '' }}>
                                {{ $kategori->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('kategori_id') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <!-- 3. Lokasi -->
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700">
                        Lokasi Event <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="lokasi" value="{{ old('lokasi', $event->lokasi) }}" required
                        class="input input-bordered w-full rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-blue-500 @error('lokasi') border-red-500 @enderror">
                    @error('lokasi') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <!-- 4. Tanggal & Waktu (Readonly jika hasSales == true) -->
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700">
                        Tanggal & Waktu <span class="text-red-500">*</span>
                        @if($hasSales)
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-800 ml-1">
                                Tidak dapat diubah (Terjual)
                            </span>
                        @endif
                    </label>
                    <input type="datetime-local" name="tanggal_waktu"
                        value="{{ old('tanggal_waktu', $event->tanggal_waktu ? \Carbon\Carbon::parse($event->tanggal_waktu)->format('Y-m-d\TH:i') : '') }}"
                        required
                        @if($hasSales) readonly @endif
                        class="input input-bordered w-full rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-blue-500 @if($hasSales) bg-gray-100 cursor-not-allowed @endif @error('tanggal_waktu') border-red-500 @enderror">
                    @error('tanggal_waktu') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <!-- 5. Gambar File Input -->
                <div class="space-y-2">
                    <label class="block text-sm font-medium text-gray-700">
                        Gambar Banner (Maks. 2MB)
                    </label>
                    <input type="file" name="gambar" accept="image/*" @change="previewImage"
                        class="file-input file-input-bordered w-full rounded-lg text-sm focus:ring-2 focus:ring-blue-500 @error('gambar') border-red-500 @enderror">
                    <p class="text-xs text-gray-500 mt-1">💡 *Kosongkan jika tidak ingin mengubah gambar*</p>
                    @error('gambar') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                <!-- 6. Image Preview -->
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <span class="block text-xs font-medium text-gray-600">Gambar Saat Ini:</span>
                        <div class="w-full h-24 border border-gray-200 rounded-lg overflow-hidden bg-gray-50 flex items-center justify-center">
                            @if($event->gambar)
                                <img src="{{ asset('storage/' . $event->gambar) }}" class="w-full h-full object-cover">
                            @else
                                <span class="text-gray-400 text-xs">Tidak ada gambar</span>
                            @endif
                        </div>
                    </div>
                    <div class="space-y-1">
                        <span class="block text-xs font-medium text-gray-600">Preview Gambar Baru:</span>
                        <div class="w-full h-24 border border-dashed border-gray-300 rounded-lg flex items-center justify-center bg-gray-50 overflow-hidden">
                            <template x-if="imageUrl">
                                <img :src="imageUrl" class="w-full h-full object-cover">
                            </template>
                            <template x-if="!imageUrl">
                                <span class="text-gray-400 text-xs text-center p-1">Belum ada gambar baru</span>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- 7. Deskripsi Textarea -->
                <div class="space-y-2 md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700">
                        Deskripsi Event <span class="text-red-500">*</span>
                    </label>
                    <textarea name="deskripsi" rows="4" required placeholder="Tuliskan detail event di sini..."
                        class="textarea textarea-bordered w-full rounded-lg p-2.5 text-sm focus:ring-2 focus:ring-blue-500 @error('deskripsi') border-red-500 @enderror">{{ old('deskripsi', $event->deskripsi) }}</textarea>
                    @error('deskripsi') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>
            </div>

            <!-- Dynamic Ticket Form Section -->
            <div class="border-t border-gray-100 pt-6 space-y-4">
                <div class="flex justify-between items-center">
                    <h3 class="text-xl font-bold text-gray-800">Manajemen Tiket Event</h3>
                    <button type="button" @click="addTicket" class="btn bg-[#00a96e] hover:bg-[#008f5d] text-white font-medium py-2 px-4 rounded-lg flex items-center gap-1 border-none shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        Tambah Tiket
                    </button>
                </div>

                <!-- Container Tiket Menggunakan Struktur Kolom Horizontal -->
                <div class="space-y-3">
                    <template x-for="(ticket, index) in tickets" :key="index">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end bg-white border border-gray-200 rounded-xl p-4 shadow-sm relative">
                            <!-- Hidden ID agar data lama ter-update -->
                            <input type="hidden" :name="`tikets[${index}][id]`" x-model="ticket.id">

                            <!-- 1. Tipe Tiket -->
                            <div class="md:col-span-3 space-y-1">
                                <label class="block text-xs font-semibold text-gray-700">
                                    Tipe Tiket <span class="text-red-500">*</span>
                                </label>
                                <select :name="`tikets[${index}][tipe]`" x-model="ticket.tipe" :disabled="ticket.sudah_terjual" required
                                    class="select select-bordered w-full rounded-lg text-sm focus:ring-2 focus:ring-blue-500 disabled:bg-gray-100 disabled:cursor-not-allowed">
                                    <option value="reguler">Reguler</option>
                                    <option value="premium">Premium</option>
                                </select>
                                <template x-if="ticket.sudah_terjual">
                                    <input type="hidden" :name="`tikets[${index}][tipe]`" x-model="ticket.tipe">
                                </template>
                            </div>

                            <!-- 2. Harga -->
                            <div class="md:col-span-3 space-y-1">
                                <label class="block text-xs font-semibold text-gray-700">
                                    Harga (Rupiah) <span class="text-red-500">*</span>
                                </label>
                                <input type="number" :name="`tikets[${index}][harga]`" x-model.number="ticket.harga" :readonly="ticket.sudah_terjual" required min="0" placeholder="Contoh: 150000"
                                    class="input input-bordered w-full rounded-lg text-sm focus:ring-2 focus:ring-blue-500 readonly:bg-gray-100 readonly:cursor-not-allowed">
                            </div>

                            <!-- 3. Stok -->
                            <div class="md:col-span-2 space-y-1">
                                <label class="block text-xs font-semibold text-gray-700">
                                    Stok <span class="text-red-500">*</span>
                                </label>
                                <input type="number" :name="`tikets[${index}][stok]`" x-model.number="ticket.stok" required :min="ticket.stok_terjual || 0" placeholder="Contoh: 100"
                                    class="input input-bordered w-full rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
                            </div>

                            <!-- 4. Deskripsi (Opsional) -->
                            <div class="md:col-span-3 space-y-1">
                                <label class="block text-xs font-semibold text-gray-700">
                                    Deskripsi (Opsional)
                                </label>
                                <input type="text" :name="`tikets[${index}][deskripsi]`" x-model="ticket.deskripsi" placeholder="Benefit, posisi dll"
                                    class="input input-bordered w-full rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
                            </div>

                            <!-- 5. Delete Button -->
                            <div class="md:col-span-1 flex justify-center">
                                <button type="button" @click="removeTicket(index)"
                                    :disabled="tickets.length <= 1 || ticket.sudah_terjual"
                                    class="w-10 h-10 rounded-lg bg-gray-100 hover:bg-red-50 hover:text-red-600 text-gray-400 flex items-center justify-center transition duration-200 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-gray-100 disabled:hover:text-gray-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Submit Button Form -->
            <div class="border-t border-gray-100 pt-6 flex justify-end gap-3">
                <a href="{{ route('admin.events.index') }}" class="btn bg-gray-100 hover:bg-gray-200 text-gray-700 px-5 py-2.5 rounded-lg text-sm font-medium transition">
                    Batalkan
                </a>
                <button type="submit" class="btn bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg text-sm font-medium transition">
                    Perbarui Event
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function eventForm() {
        // Mengambil data JSON yang aman dari HTML div id="ticket-data-source"
        const dataSource = document.getElementById('ticket-data-source');
        let rawTickets = [];

        if (dataSource && dataSource.dataset.tickets) {
            try {
                rawTickets = JSON.parse(dataSource.dataset.tickets);
            } catch (e) {
                console.error("Gagal parse data tiket:", e);
            }
        }

        // Standardisasi data tiket dari backend agar strukturnya lengkap untuk Alpine.js
        const formattedTickets = rawTickets.map(t => ({
            id: t.id !== undefined ? t.id : null,
            tipe: t.tipe || 'reguler',
            harga: t.harga !== undefined ? t.harga : '',
            stok: t.stok !== undefined ? t.stok : '',
            deskripsi: t.deskripsi || '',
            sudah_terjual: t.sudah_terjual || false,
            stok_terjual: t.stok_terjual || 0
        }));

        return {
            imageUrl: null,
            // Jika database kosong, sediakan 1 baris tiket default kosong
            tickets: formattedTickets.length > 0 ? formattedTickets : [{
                id: null,
                tipe: 'reguler',
                harga: '',
                stok: '',
                deskripsi: '',
                sudah_terjual: false,
                stok_terjual: 0
            }],
            addTicket() {
                this.tickets.push({
                    id: null,
                    tipe: 'reguler',
                    harga: '',
                    stok: '',
                    deskripsi: '',
                    sudah_terjual: false,
                    stok_terjual: 0
                });
            },
            removeTicket(index) {
                if (this.tickets.length > 1 && !this.tickets[index].sudah_terjual) {
                    this.tickets.splice(index, 1);
                }
            },
            previewImage(event) {
                const file = event.target.files[0];
                if (file) {
                    this.imageUrl = URL.createObjectURL(file);
                } else {
                    this.imageUrl = null;
                }
            }
        };
    }
</script>
@endsection
