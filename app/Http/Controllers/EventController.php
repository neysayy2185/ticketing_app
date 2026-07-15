<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Kategori;
use App\Http\Requests\EventFormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    /**
     * Task 4.1: EventController - Index Method
     * Menampilkan daftar event dengan fitur search, filter, sort, dan pagination.
     */
    public function index(Request $request)
    {
        // Ambil parameter sort, default-nya adalah 'asc'
        $sort = $request->get('sort', 'asc');

        // Memastikan sort bernilai 'asc' atau 'desc' saja
        $sort = in_array(strtolower($sort), ['asc', 'desc']) ? $sort : 'asc';

        // 1. Load events dengan relationships: kategori dan tikets
        $query = Event::with(['kategori', 'tikets']);

        // 2. Filter by kategori_id jika parameter ada
        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        // 3. Search by judul atau lokasi jika parameter search ada
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        // 4. Sort by tanggal_waktu & 5. Paginate dengan 10 items per page
        $events = $query->orderBy('tanggal_waktu', $sort)->paginate(10);

        return view('pages.admin.events.index', compact('events'));
    }

    /**
     * Task 4.2: EventController - Create Method
     * Menampilkan form untuk membuat event baru.
     */
    public function create()
    {
        // Ambil semua kategori
        $kategoris = Kategori::all();

        // Return ke view admin create
        return view('pages.admin.events.create', compact('kategoris'));
    }

    /**
     * Task 4.2: EventController - Store Method
     * Menyimpan data event baru beserta tiketnya ke database.
     */
    public function store(EventFormRequest $request)
    {
        // Ambil data yang tervalidasi dari form request
        $validated = $request->validated();

        // Handle image upload
        if ($request->hasFile('gambar')) {
            // Simpan ke storage/app/public/events
            $validated['gambar'] = $request->file('gambar')->store('events', 'public');
        } else {
            // Jika tidak ada upload, gunakan default 'konser.jpg'
            $validated['gambar'] = 'konser.jpg';
        }

        // Isi user_id dengan ID user admin yang sedang login
        $validated['user_id'] = auth()->id();

        // Gunakan database transaction agar proses simpan event & tiket aman
        DB::transaction(function () use ($validated, $request) {
            // Create event
            $event = Event::create($validated);

            // Create tickets dengan melooping array tikets dari request
            foreach ($request->tikets as $tiketData) {
                $event->tikets()->create([
                    'tipe'  => $tiketData['tipe'],
                    'harga' => $tiketData['harga'],
                    'stok'  => $tiketData['stok'],
                ]);
            }
        });

        return redirect()->route('admin.events.index')->with('success', 'Event dan tiket berhasil dibuat.');
    }

    /**
     * Task 4.3: EventController - Edit Method
     * Menampilkan halaman edit event.
     */
    public function edit(Event $event)
    {
        // Load event, kategoris, dan relasi tikets
        $kategoris = Kategori::all();
        $event->load('tikets');

        // Cek apakah event sudah memiliki penjualan
        $hasSales = $event->hasSales();

        // Memetakan tiket menggunakan nama relasi 'tikets' yang benar
        $ticketsJson = $event->tikets->map(function($t) {
            $terjualCount = isset($t->transactions_count) ? $t->transactions_count : ($t->slots_booked ?? 0);
            return [
                'id' => $t->id,
                'tipe' => $t->tipe,
                'harga' => $t->harga,
                'stok' => $t->stok,
                'sudah_terjual' => $terjualCount > 0,
                'stok_terjual' => $terjualCount
            ];
        });

        return view('pages.admin.events.edit', compact('event', 'kategoris', 'hasSales', 'ticketsJson'));
    }

    /**
     * Task 4.3: EventController - Update Method
     * Memperbarui data event dan tiket di database.
     */
    public function update(EventFormRequest $request, Event $event)
    {
        $validated = $request->validated();

        // Jika event sudah terjual (hasSales)
        if ($event->hasSales()) {
            // Tampilkan error jika tanggal_waktu berubah
            $tanggalLama = $event->tanggal_waktu->format('Y-m-d H:i');
            $tanggalBaru = date('Y-m-d H:i', strtotime($request->tanggal_waktu));

            if ($tanggalLama !== $tanggalBaru) {
                return back()->withErrors(['tanggal_waktu' => 'Tanggal event tidak dapat diubah karena tiket sudah terjual.'])->withInput();
            }
        }

        // Handle image update (hapus old image jika ada & bukan default)
        if ($request->hasFile('gambar')) {
            if ($event->gambar && $event->gambar !== 'konser.jpg') {
                Storage::disk('public')->delete($event->gambar);
            }
            $validated['gambar'] = $request->file('gambar')->store('events', 'public');
        } else {
            // Jika tidak ada gambar baru yang diunggah, pertahankan gambar lama
            unset($validated['gambar']);
        }

        DB::transaction(function () use ($event, $validated, $request) {
            // Update data event
            $event->update($validated);

            $hasSales = $event->hasSales();
            $incomingTicketIds = [];

            // Handle tickets
            foreach ($request->tikets as $tiketData) {
                if (isset($tiketData['id'])) {
                    // Update existing tickets
                    $tiket = $event->tikets()->findOrFail($tiketData['id']);
                    $tiket->update([
                        'tipe'  => $tiketData['tipe'],
                        'harga' => $tiketData['harga'],
                        'stok'  => $tiketData['stok'],
                    ]);
                    $incomingTicketIds[] = $tiketData['id'];
                } else {
                    // Create new tickets
                    $newTiket = $event->tikets()->create([
                        'tipe'  => $tiketData['tipe'],
                        'harga' => $tiketData['harga'],
                        'stok'  => $tiketData['stok'],
                    ]);
                    $incomingTicketIds[] = $newTiket->id;
                }
            }

            // Delete removed tickets (hanya jika belum ada penjualan)
            if (!$hasSales) {
                $event->tikets()->whereNotIn('id', $incomingTicketIds)->delete();
            }
        });

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil diperbarui.');
    }

    /**
     * Task 4.4: EventController - Destroy Method
     * Menghapus data event.
     */
    public function destroy(Event $event)
    {
        // 1. Cek apakah event memiliki penjualan
        if ($event->hasSales()) {
            // 2. Jika ya, return dengan error message
            return redirect()->route('admin.events.index')->with('error', 'Event tidak dapat dihapus karena sudah memiliki transaksi penjualan.');
        }

        // 3. Jika tidak:
        // Hapus image dari storage (jika bukan default)
        if ($event->gambar && $event->gambar !== 'konser.jpg') {
            Storage::disk('public')->delete($event->gambar);
        }

        // Delete event (relasi tiket akan terhapus otomatis karena cascade pada foreign key database)
        $event->delete();

        // 4. Redirect dengan success message
        return redirect()->route('admin.events.index')->with('success', 'Event berhasil dihapus.');
    }

    /**
     * Task 4.5: EventController - Show Method (Public)
     * Menampilkan detail event beserta event terkait lainnya.
     */
    public function show(Event $event)
    {
        // Detail event dengan relationships
        $event->load(['kategori', 'tikets']);

        // Related events (kategori sama, tanggal > now, maksimal 4 events, kecualikan event saat ini)
        $relatedEvents = Event::where('kategori_id', $event->kategori_id)
            ->where('id', '!=', $event->id)
            ->where('tanggal_waktu', '>', now())
            ->take(4)
            ->get();

        return view('events.show', [
            'event'         => $event,
            'relatedEvents' => $relatedEvents,
        ]);
    }
}
