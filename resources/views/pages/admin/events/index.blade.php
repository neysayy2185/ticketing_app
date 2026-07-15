@extends('layouts.admin_layouts') {{-- Sesuaikan dengan nama layout utama proyek Anda --}}

@section('content')
<div class="container mx-auto p-6 space-y-6">

    <!-- Header Section -->
    <div class="flex justify-between items-center bg-white p-4 rounded-xl shadow-sm">
        <h1 class="text-2xl font-bold text-gray-800">Manajemen Event</h1>
        <a href="{{ route('admin.events.create') }}" class="btn btn-primary bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium transition">
            + Tambah Event
        </a>
    </div>

    <!-- Alert Success / Error -->
    @if (session('success'))
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-lg shadow-sm" role="alert">
            <p class="font-bold">Berhasil</p>
            <p>{{ session('success') }}</p>
        </div>
    @endif

    @if (session('error'))
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg shadow-sm" role="alert">
            <p class="font-bold">Gagal</p>
            <p>{{ session('error') }}</p>
        </div>
    @endif

    <!-- Filter Form Card -->
    <div class="bg-white p-6 rounded-xl shadow-sm">
        <form action="{{ route('admin.events.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <!-- Search Input -->
            <div class="space-y-1">
                <label class="text-sm font-medium text-gray-700">Cari Event</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Judul atau lokasi..." class="input input-bordered w-full border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Kategori Dropdown -->
            <div class="space-y-1">
                <label class="text-sm font-medium text-gray-700">Kategori</label>
                <select name="kategori_id" class="select select-bordered w-full border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Kategori</option>
                    @foreach(\App\Models\Kategori::all() as $kat)
                        <option value="{{ $kat->id }}" {{ request('kategori_id') == $kat->id ? 'selected' : '' }}>
                            {{ $kat->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Sort Dropdown -->
            <div class="space-y-1">
                <label class="text-sm font-medium text-gray-700">Urutkan Tanggal</label>
                <select name="sort" class="select select-bordered w-full border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-500">
                    <option value="asc" {{ request('sort', 'asc') == 'asc' ? 'selected' : '' }}>Terdekat (A-Z)</option>
                    <option value="desc" {{ request('sort') == 'desc' ? 'selected' : '' }}>Terlama (Z-A)</option>
                </select>
            </div>

            <!-- Buttons -->
            <div class="flex gap-2">
                <button type="submit" class="btn bg-blue-600 hover:bg-blue-700 text-white flex-1 py-2 rounded-lg font-medium text-sm transition">
                    Filter
                </button>
                <a href="{{ route('admin.events.index') }}" class="btn bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium text-sm text-center transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Table Events Card -->
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-auto w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-gray-600 text-sm font-semibold uppercase">
                        <th class="p-4">Gambar</th>
                        <th class="p-4">Judul</th>
                        <th class="p-4">Kategori</th>
                        <th class="p-4">Tanggal & Waktu</th>
                        <th class="p-4">Lokasi</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                    @forelse($events as $event)
                        <tr class="hover:bg-gray-50 transition">
                            <!-- Gambar (Perbaikan Aman untuk Path Storage / URL) -->
                            <td class="p-4">
                                @php
                                    // Memeriksa apakah gambar berupa URL luar atau file lokal di storage
                                    if ($event->gambar && filter_var($event->gambar, FILTER_VALIDATE_URL)) {
                                        $imageUrl = $event->gambar;
                                    } else {
                                        // Jika kosong atau file tidak ada, gunakan default 'konser.jpg'
                                        $imageName = (!empty($event->gambar) && file_exists(public_path('storage/' . $event->gambar))) ? $event->gambar : 'konser.jpg';
                                        $imageUrl = asset('storage/' . $imageName);
                                    }
                                @endphp
                                <img src="{{ $imageUrl }}" alt="{{ $event->judul }}" class="w-16 h-16 object-cover rounded-lg shadow-sm border">
                            </td>
                            <!-- Judul -->
                            <td class="p-4 font-semibold text-gray-950">{{ $event->judul }}</td>
                            <!-- Kategori -->
                            <td class="p-4">
                                <span class="bg-gray-100 text-gray-800 text-xs px-2 py-1 rounded-full font-medium">
                                    {{ $event->kategori->nama ?? '-' }}
                                </span>
                            </td>
                            <!-- Tanggal -->
                            <td class="p-4">
                                @if($event->tanggal_waktu)
                                    {{ \Carbon\Carbon::parse($event->tanggal_waktu)->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                                @else
                                    -
                                @endif
                            </td>
                            <!-- Lokasi -->
                            <td class="p-4">{{ $event->lokasi }}</td>
                            <!-- Status Badge -->
                            <td class="p-4">
                                @if($event->status === 'Upcoming')
                                    <span class="bg-blue-100 text-blue-800 text-xs px-2.5 py-1 rounded-full font-semibold">Upcoming</span>
                                @elseif($event->status === 'Ongoing')
                                    <span class="bg-amber-100 text-amber-800 text-xs px-2.5 py-1 rounded-full font-semibold">Ongoing</span>
                                @else
                                    <span class="bg-gray-200 text-gray-700 text-xs px-2.5 py-1 rounded-full font-semibold">Completed</span>
                                @endif
                            </td>
                            <!-- Actions -->
                            <td class="p-4 text-center">
                                <div class="flex justify-center gap-2">
                                    <a href="{{ route('events.show', $event) }}" target="_blank" class="text-blue-600 hover:text-blue-800 font-medium" title="Lihat Public">
                                        View
                                    </a>
                                    <span class="text-gray-300">|</span>
                                    <a href="{{ route('admin.events.edit', $event) }}" class="text-amber-600 hover:text-amber-800 font-medium" title="Edit Event">
                                        Edit
                                    </a>
                                    <span class="text-gray-300">|</span>
                                    <form action="{{ route('admin.events.destroy', $event) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus event ini?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-800 font-medium">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-gray-400">
                                Tidak ada data event yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($events->hasPages())
            <div class="p-4 bg-gray-50 border-t border-gray-100">
                {{ $events->appends(request()->except('page'))->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
