<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request, Event $event)
    {
        // 1. Validasi Input
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();

        // 2. Cek Kelayakan User untuk Memberi Review
        // Asumsi: Event harus sudah selesai
        if ($event->status !== 'finished') {
             return back()->with('error', 'Anda hanya bisa mereview event yang sudah selesai.');
        }

        // Asumsi: User harus sudah membeli tiket (paid)
        $hasAttended = $user->bookings()
                            ->where('event_id', $event->id)
                            ->where('status_pembayaran', 'paid')
                            ->exists();
        
        if (!$hasAttended) {
            return back()->with('error', 'Anda harus menjadi peserta event ini untuk memberi review.');
        }

        // Asumsi: User hanya bisa review satu kali per event
        $hasAlreadyReviewed = $user->reviews()->where('event_id', $event->id)->exists();

        if ($hasAlreadyReviewed) {
            return back()->with('error', 'Anda sudah pernah memberi review untuk event ini.');
        }

        // 3. Buat Review
        $event->reviews()->create([
            'user_id' => $user->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'],
        ]);

        // 4. Redirect kembali dengan pesan sukses
        return back()->with('success', 'Terima kasih! Review Anda berhasil dikirim.');
    }
}
