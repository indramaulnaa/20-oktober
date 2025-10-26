<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;
use App\Models\Ticket; // <--- DITAMBAHKAN KARENA DIPAKAI DI showAttendees
use App\Models\TicketType; // <--- DITAMBAHKAN KARENA DIPAKAI DI showAttendees
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage; 
use Illuminate\Support\Facades\Auth; 

class EventController extends Controller
{
    /**
     * Tampilkan daftar event, dengan dukungan pencarian dan filter.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // 1. Otorisasi
        $this->authorize('viewAny', Event::class); // Menggunakan policy untuk viewAny

        // 2. Ambil query pencarian dan filter status
        $searchQuery = $request->input('search');
        $statusFilter = $request->input('status');

        // 3. Mulai Query Builder
        $eventsQuery = Event::query()->with('organizer');

        // 4. Filter berdasarkan status (jika ada)
        if ($statusFilter && in_array($statusFilter, ['draft', 'upcoming', 'ongoing', 'finished'])) {
            $eventsQuery->where('status', $statusFilter);
        }

        // 5. Filter berdasarkan pencarian (jika ada)
        if ($searchQuery) {
            $eventsQuery->where(function($q) use ($searchQuery) {
                $q->where('nama_event', 'like', "%{$searchQuery}%")
                  ->orWhere('lokasi', 'like', "%{$searchQuery}%")
                  ->orWhereHas('organizer', function($subQ) use ($searchQuery) {
                      $subQ->where('name', 'like', "%{$searchQuery}%");
                  });
            });
        }
        
        // 6. Filter berdasarkan role dan status 'draft'
        // Hanya tampilkan event 'draft' kepada pemiliknya atau admin
        if (Auth::check() && !Auth::user()->hasRole('Admin')) {
            $eventsQuery->where(function($q) {
                $q->where('status', '!=', 'draft')
                  ->orWhere(function($subQ) {
                      if (Auth::check()) {
                          $subQ->where('status', 'draft')
                               ->where('organizer_id', Auth::id());
                      }
                  });
            });
        }
        // Jika Admin, tidak perlu filter tambahan, bisa lihat semua

        // 7. Urutkan berdasarkan tanggal mulai
        //    Gunakan paginate untuk membatasi jumlah hasil per halaman
        $events = $eventsQuery->orderBy('tanggal_mulai', 'asc')->paginate(10); 

        // 8. Kirim variabel ke view
        //    Kirim juga $searchQuery dan $statusFilter agar bisa ditampilkan kembali di form filter
        return view('events.index', compact('events', 'searchQuery', 'statusFilter'));
    }

    // Form untuk buat event (hanya organizer)
    public function create()
    {
        // Gunakan policy untuk otorisasi
        $this->authorize('create', Event::class); 
        return view('events.create');
    }

    // Simpan event baru ke database
    public function store(Request $request)
    {
        // Gunakan policy untuk otorisasi
        $this->authorize('create', Event::class);

        // 1. Validasi Input (lebih ketat untuk status)
        $validated = $request->validate([
            'nama_event' => 'required|string|max:255',
            'deskripsi' => 'required|string', // Deskripsi dibuat required
            'tanggal_mulai' => 'required|date|after_or_equal:today', // Pastikan tanggal mulai tidak di masa lalu
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'lokasi' => 'required|string|max:255',
            'status' => 'required|in:draft,upcoming,ongoing,finished', // Enum untuk status
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', 
        ]);
        
        // 2. Handle File Upload Gambar
        if ($request->hasFile('gambar')) {
            // Simpan gambar ke storage/app/public/event_images
            // Nama file akan di-generate otomatis & unik oleh Laravel
            $validated['gambar'] = $request->file('gambar')->store('public/event_images'); 
        }

        // 3. Tambahkan organizer_id dari user yang sedang login
        $validated['organizer_id'] = Auth::id(); 

        // 4. Simpan Event ke Database
        $event = Event::create($validated);

        // 5. Redirect ke halaman detail event yang baru dibuat
        return redirect()->route('events.show', $event)->with('success', 'Event berhasil dibuat!');
    }

    /**
     * Display the specified resource.
     * * METHOD INI DIPERBARUI UNTUK FITUR REVIEW
     */
    public function show(Event $event)
    {
        // 1. Otorisasi menggunakan Policy (view)
        $this->authorize('view', $event);

        // 2. Eager load relasi yang dibutuhkan (organizer, ticketTypes, reviews beserta user pembuat review)
        $event->load('organizer', 'ticketTypes', 'reviews.user');

        // 3. Cek jika event draft, tambahan otorisasi (redundant jika policy 'view' sudah benar, tapi lebih aman)
        if ($event->status == 'draft' && Gate::denies('update', $event)) {
             abort(403, 'Anda tidak bisa melihat event yang masih draft.');
        }

        // 4. Ambil semua review untuk event ini, urutkan dari terbaru, gunakan pagination
        $reviews = $event->reviews()->with('user')->latest()->paginate(5); // Ambil 5 review per halaman
        
        // 5. Hitung rata-rata rating
        $averageRating = $event->reviews->avg('rating');

        // 6. Cek apakah user saat ini bisa memberi review
        $canReview = false;
        if (Auth::check()) {
            $user = Auth::user();
            
            // Kondisi 1: Event harus sudah selesai
            $eventFinished = ($event->status == 'finished');

            // Kondisi 2: User harus sudah membeli tiket (paid)
            $hasAttended = $user->bookings()
                                ->where('event_id', $event->id)
                                ->where('status_pembayaran', 'paid') // Cek status pembayaran booking
                                ->exists();

            // Kondisi 3: User belum pernah memberikan review untuk event ini
            $hasAlreadyReviewed = $user->reviews()->where('event_id', $event->id)->exists();

            // Jika semua kondisi terpenuhi, user bisa review
            if ($eventFinished && $hasAttended && !$hasAlreadyReviewed) {
                $canReview = true;
            }
        }
        
        // 7. Kirim data ke view
        return view('events.show', compact('event', 'reviews', 'averageRating', 'canReview'));
    }

    // Form untuk edit event
    public function edit(Event $event)
    {
        // Otorisasi menggunakan policy
        $this->authorize('update', $event);
        $event->load('ticketTypes'); // Load ticket types jika perlu diedit di halaman yang sama
        return view('events.edit', compact('event'));
    }

    // Update event
    public function update(Request $request, Event $event)
    {
        // Otorisasi menggunakan policy
        $this->authorize('update', $event);

        // 1. Validasi Input (mirip store, tapi tanggal mulai tidak harus after_or_equal:today)
        $validated = $request->validate([
            'nama_event' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'lokasi' => 'required|string|max:255',
            'status' => 'required|in:draft,upcoming,ongoing,finished',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', 
        ]);
            
        // 2. Handle File Upload Gambar (Jika ada file baru)
        if ($request->hasFile('gambar')) {
            // Hapus gambar lama jika ada sebelum menyimpan yang baru
            if ($event->gambar) {
                Storage::delete($event->gambar); // Gunakan path yang disimpan di DB
            }
            // Simpan gambar baru
            $validated['gambar'] = $request->file('gambar')->store('public/event_images');
        }

        // 3. Update Event
        $event->update($validated);

        // 4. Redirect kembali ke halaman detail event
        return redirect()->route('events.show', $event)->with('success', 'Event berhasil diperbarui!');
    }

    // Hapus event
    public function destroy(Event $event)
    {
        // Otorisasi menggunakan policy
        $this->authorize('delete', $event);
        
        // Hapus file gambar dari storage sebelum menghapus record event
        if ($event->gambar) {
            Storage::delete($event->gambar); // Gunakan path yang disimpan di DB
        }
        
        // Hapus record event (cascade delete akan menghapus relasi jika diatur di migrasi)
        $event->delete();

        // Redirect ke halaman index event
        return redirect()->route('events.index')->with('success', 'Event berhasil dihapus!');
    }

    /**
     * Menampilkan halaman manajemen peserta untuk event tertentu.
     * METHOD INI SUDAH DITAMBAHKAN DI LANGKAH SEBELUMNYA
     */
    public function showAttendees(Event $event)
    {
        // 1. Otorisasi: Hanya organizer event atau admin yang boleh akses
        //    Kita gunakan 'update' policy yang sudah ada
        if (Gate::denies('update', $event)) {
            abort(403, 'Anda tidak memiliki akses untuk melihat daftar peserta event ini.');
        }

        // 2. Ambil semua tiket dari booking yang sudah 'paid' untuk event ini
        //    Kita eager load relasi yang dibutuhkan
        $tickets = Ticket::whereHas('booking', function ($query) use ($event) {
            $query->where('event_id', $event->id)
                  ->where('status_pembayaran', 'paid'); // Pastikan booking sudah dibayar
        })->with(['booking.user', 'ticketType']) // Load user (pembeli) dan tipe tiket
          ->get();

        // 3. Tampilkan view dan kirim datanya
        return view('events.attendees', compact('event', 'tickets'));
    }
}

