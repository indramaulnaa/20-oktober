<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CheckinController extends Controller
{
    /**
     * Menampilkan halaman scanner untuk event tertentu.
     */
    public function showScanner(Event $event)
    {
        // Pastikan hanya organizer event ini yang bisa akses
        if (Gate::denies('update', $event)) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola event ini.');
        }

        return view('events.scanner', compact('event'));
    }

    /**
     * Memproses hasil pindaian QR code (API endpoint).
     */
    public function scanTicket(Request $request, Event $event)
    {
        // 1. Validasi request
        $request->validate([
            'qr_code' => 'required|string',
        ]);

        // 2. Pastikan user adalah organizer event ini (keamanan ganda)
        if (Gate::denies('update', $event)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Aksi tidak diizinkan.'
            ], 403);
        }

        $qrCode = $request->input('qr_code');

        // 3. Cari tiket berdasarkan QR code, DAN pastikan tiket itu milik event ini
        $ticket = Ticket::where('qr_code', $qrCode)
                        ->whereHas('booking', function ($query) use ($event) {
                            $query->where('event_id', $event->id);
                        })
                        ->first();

        // 4. Jika tiket tidak ditemukan
        if (!$ticket) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tiket tidak ditemukan atau tidak valid untuk event ini.'
            ], 404);
        }

        // 5. Cek status pembayaran booking
        if ($ticket->booking->status_pembayaran !== 'paid') {
            return response()->json([
                'status' => 'error',
                'message' => 'Booking untuk tiket ini belum lunas.',
                'ticket' => $this->formatTicketData($ticket)
            ], 402); // 402 Payment Required
        }
        
        // 6. Cek apakah tiket sudah di-check-in
        if ($ticket->statusCheckIn === 'checked_in') {
            return response()->json([
                'status' => 'warning',
                'message' => 'PERINGATAN: Tiket ini sudah di-check-in sebelumnya.',
                'ticket' => $this->formatTicketData($ticket)
            ], 409); // 409 Conflict
        }

        // 7. Jika semua lolos, lakukan check-in
        $ticket->statusCheckIn = 'checked_in';
        $ticket->tanggalCheckIn = now();
        $ticket->save();

        // 8. Kembalikan respons sukses
        return response()->json([
            'status' => 'success',
            'message' => 'Check-in Berhasil!',
            'ticket' => $this->formatTicketData($ticket)
        ], 200);
    }

    /**
     * Helper untuk memformat data tiket yang akan dikirim kembali sebagai JSON.
     */
    private function formatTicketData(Ticket $ticket)
    {
        // Load relasi agar bisa diakses di JSON
        $ticket->load('booking.user', 'ticketType');

        return [
            'nama_pemegang' => $ticket->nama_pemegang_tiket,
            'email_pemegang' => $ticket->holder_email,
            'tipe_tiket' => $ticket->ticketType->name,
            'event' => $ticket->booking->event->nama_event,
            'status_checkin' => $ticket->statusCheckIn,
            'tanggal_checkin' => $ticket->tanggalCheckIn ? $ticket->tanggalCheckIn->format('d M Y, H:i:s') : null,
            'dibooking_oleh' => $ticket->booking->user->name,
        ];
    }
}