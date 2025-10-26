<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-2xl text-gray-800 leading-tight">
            {{ __('Detail Event') }}
        </h2>
    </x-slot>

    {{-- START: DETAIL EVENT --}}
    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-xl border border-gray-100">
                
                {{-- BLOK GAMBAR UTAMA --}}
                @if ($event->gambar)
                    {{-- Gunakan Storage::url untuk mendapatkan URL publik --}}
                    <img src="{{ Storage::url($event->gambar) }}" alt="{{ $event->nama_event }}" class="w-full h-80 object-cover rounded-t-xl">
                @else
                    <div class="w-full h-80 bg-gray-100 flex items-center justify-center rounded-t-xl border-b border-gray-200">
                        <p class="text-gray-500 text-lg">Tidak Ada Gambar Utama</p>
                    </div>
                @endif

                
                {{-- Event Header --}}
                <div class="p-6 sm:px-10 sm:py-8 bg-indigo-50 border-b border-indigo-200">
                    <h1 class="text-3xl font-extrabold text-indigo-800 mb-2 leading-tight">
                        {{ $event->nama_event }}
                    </h1>
                    <p class="text-indigo-600 font-medium flex items-center space-x-2 mb-2">
                        <span>🗓️</span> 
                        <span>{{ \Carbon\Carbon::parse($event->tanggal_mulai)->isoFormat('D MMMM YYYY') }} - {{ \Carbon\Carbon::parse($event->tanggal_selesai)->isoFormat('D MMMM YYYY') }}</span>
                    </p>

                    {{-- ===== BLOK RATING BARU DITAMBAHKAN DI SINI ===== --}}
                    {{-- Hanya tampilkan jika ada review --}}
                    @if($reviews->count() > 0 && isset($averageRating))
                    <div class="flex items-center space-x-1">
                        {{-- Loop untuk bintang kuning --}}
                        @for ($i = 1; $i <= 5; $i++)
                            @if ($i <= round($averageRating))
                                <svg class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.54-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.462a1 1 0 00.95-.69l1.07-3.292z" />
                                </svg>
                            {{-- Loop untuk bintang abu-abu --}}
                            @else
                                <svg class="w-5 h-5 text-gray-300" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.54-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.462a1 1 0 00.95-.69l1.07-3.292z" />
                                </svg>
                            @endif
                        @endfor
                        {{-- Tampilkan angka rating dan jumlah review --}}
                        <span class="text-gray-600 text-sm font-medium ml-1">
                            {{ number_format($averageRating, 1) }} dari 5 ({{ $reviews->total() }} ulasan)
                        </span>
                    </div>
                    @elseif($reviews->count() == 0)
                        {{-- Pesan jika belum ada review --}}
                        <p class="text-sm text-gray-500">Belum ada ulasan untuk event ini.</p>
                    @endif
                    {{-- ===== AKHIR BLOK RATING BARU ===== --}}
                </div>

                <div class="p-6 sm:px-10 sm:py-8 grid grid-cols-1 md:grid-cols-3 gap-8">
                    {{-- Detail Section --}}
                    <div class="md:col-span-2 space-y-6">
                        
                        <div class="border-b pb-4">
                            <p class="text-sm font-semibold text-gray-500 mb-1">Deskripsi Event</p>
                            <p class="text-gray-700 whitespace-pre-wrap leading-relaxed">{{ $event->deskripsi ?? 'Tidak ada deskripsi.' }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm font-semibold text-gray-500 mb-1">Lokasi</p>
                                <p class="text-gray-800 font-medium flex items-center space-x-2">
                                    <span class="text-purple-500">📍</span>
                                    <span>{{ $event->lokasi }}</span>
                                </p>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-500 mb-1">Status</p>
                                @php
                                    $statusClass = match($event->status) {
                                        'upcoming' => 'bg-blue-200 text-blue-800',
                                        'ongoing' => 'bg-green-200 text-green-800',
                                        'finished' => 'bg-red-200 text-red-800',
                                        'draft' => 'bg-yellow-200 text-yellow-800', // Tambah style untuk draft
                                        default => 'bg-gray-200 text-gray-800',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-bold {{ $statusClass }}">
                                    {{ ucfirst($event->status) }}
                                </span>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-gray-100">
                            <p class="text-sm font-semibold text-gray-500 mb-1">Diselenggarakan oleh</p>
                            <p class="text-gray-800 font-medium">{{ $event->organizer->name ?? 'N/A' }}</p>
                        </div>
                    </div>
                    
                    {{-- Sidebar Aksi --}}
                    <div class="md:col-span-1 border-t md:border-t-0 md:border-l border-gray-100 pt-6 md:pt-0 md:pl-8 space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800 mb-3">Aksi Event</h3>

                        {{-- Tombol Edit --}}
                        @can('update', $event)
                            <a href="{{ route('events.edit', $event) }}" 
                               class="w-full inline-flex justify-center items-center px-4 py-2 bg-yellow-500 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-600 transition shadow-md">
                                ✏️ Edit Event
                            </a>
                        @endcan

                        {{-- Tombol Scanner Check-in --}}
                        @can('update', $event)
                            <a href="{{ route('events.scanner', $event) }}"
                               class="w-full inline-flex justify-center items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition shadow-md">
                                📷 Buka Scanner Check-in
                            </a>
                        @endcan

                        {{-- Tombol Lihat Daftar Peserta --}}
                        @can('update', $event)
                            <a href="{{ route('events.attendees', $event) }}"
                               class="w-full inline-flex justify-center items-center px-4 py-2 bg-blue-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition shadow-md">
                                👥 Lihat Daftar Peserta
                            </a>
                        @endcan

                        {{-- Tombol Hapus --}}
                        @can('delete', $event)
                            <form action="{{ route('events.destroy', $event) }}" method="POST" onsubmit="return confirm('ANDA YAKIN? Menghapus event ini akan menghapus semua tiket dan booking terkait!');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" 
                                        class="w-full inline-flex justify-center items-center px-4 py-2 bg-red-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition shadow-md">
                                    🗑️ Hapus Event
                                </button>
                            </form>
                        @endcan
                        
                        {{-- Tombol Kembali --}}
                        <a href="{{ route('events.index') }}" 
                           class="w-full inline-flex justify-center items-center px-4 py-2 bg-gray-200 border border-gray-300 rounded-lg font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-300 transition shadow-sm">
                            &larr; Kembali ke Daftar
                        </a>
                        
                    </div>
                </div>

                {{-- Feedback / Success Message (Penting untuk Booking/Update/Review) --}}
                @if (session('success'))
                    <div class="bg-green-100 border-t border-green-300 text-green-700 p-4 rounded-b-xl">
                        <p class="font-medium">Berhasil:</p>
                        <p>{{ session('success') }}</p>
                    </div>
                @endif
                @if (session('error'))
                    <div class="bg-red-100 border-t border-red-300 text-red-700 p-4 rounded-b-xl">
                        <p class="font-medium">Error:</p>
                        <p>{{ session('error') }}</p>
                    </div>
                @endif
                
            </div>
        </div>
    </div>
    {{-- END: DETAIL EVENT --}}

    {{-- START: FORM PEMBELIAN TIKET --}}
    {{-- Hanya tampilkan jika event BELUM selesai dan user adalah Attendee --}}
    {{-- @if($event->status != 'finished' && Auth::check() && Auth::user()->hasRole('Attendee')) --}}
    {{-- Edit: Tampilkan form jika belum selesai, tapi tombol submit bisa disabled jika bukan attendee --}}
    @if($event->status != 'finished')
    <div class="py-6 bg-gray-50"> 
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6">
                <h3 class="text-2xl font-bold text-gray-800 mb-6 border-b pb-2">Pesan Tiket Event</h3>
                
                {{-- Form Pembelian Tiket --}}
                {{-- Hanya tampilkan jika ada tipe tiket --}}
                @if($event->ticketTypes->count() > 0)
                    <form id="booking-form" method="POST" action="{{ route('bookings.store', $event) }}">
                        @csrf
                        
                        <div class="space-y-4 mb-4 p-4 border rounded-lg bg-gray-50">
                            <h4 class="text-lg font-semibold text-gray-800">Daftar Tiket Yang Dibeli:</h4>
                            
                            {{-- Container Utama Holder Tiket --}}
                            <div id="ticket-holders-container" class="space-y-3">
                                {{-- Baris Tiket Default (Index 0) --}}
                                <div class="flex flex-col sm:flex-row sm:space-x-2 holder-row items-start sm:items-center border-b pb-3 space-y-2 sm:space-y-0" data-price="0">
                                    <div class="w-full sm:w-1/3">
                                        <label class="block text-xs font-medium text-gray-500">Jenis Tiket</label>
                                        <select name="holders[0][type_id]" required class="ticket-type-select border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full text-sm">
                                            <option value="" data-price="0">-- Pilih Jenis Tiket --</option>
                                            @foreach($event->ticketTypes as $type)
                                                <option value="{{ $type->id }}" data-price="{{ $type->price }}" {{ $type->available_quantity <= 0 ? 'disabled' : '' }}>
                                                    {{ $type->name }} (Rp{{ number_format($type->price, 0, ',', '.') }})
                                                    @if($type->available_quantity <= 0) (HABIS) @endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="w-full sm:w-2/3">
                                        <label class="block text-xs font-medium text-gray-500">Nama Pemegang Tiket</label>
                                        <input type="text" name="holders[0][name]" placeholder="Nama Lengkap Pemegang Tiket" required class="flex-grow border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full text-sm"/>
                                    </div>
                                    {{-- Tombol hapus disembunyikan jika hanya 1 baris --}}
                                    <button type="button" class="text-red-500 hover:text-red-700 remove-holder hidden px-2 py-2 sm:mt-4 text-xs font-medium">Hapus</button> 
                                </div>
                            </div>

                            {{-- Tombol Tambah Tiket --}}
                            <button type="button" id="add-holder-btn" class="mt-4 text-sm text-indigo-600 hover:text-indigo-800 font-medium">
                                + Tambah Tiket Baru
                            </button>
                        </div>
                        
                        {{-- DISPLAY TOTAL HARGA --}}
                        <div class="mt-8 p-4 bg-indigo-100 rounded-lg border-l-4 border-indigo-600 shadow-md">
                            <h4 class="text-lg font-semibold text-gray-700 mb-1">Total yang Harus Dibayar:</h4>
                            <p class="text-4xl font-extrabold text-indigo-800">
                                Rp<span id="total-price-display">0</span>
                            </p>
                        </div>

                        <div class="mt-8">
                            {{-- Tombol submit, mungkin disable jika user tidak login atau bukan attendee --}}
                            <x-primary-button type="submit" id="submit-booking-btn" class="bg-blue-600 hover:bg-blue-700" 
                                {{-- Disable jika tidak login atau bukan attendee --}}
                                @guest disabled @else @if(!Auth::user()->hasRole('Attendee')) disabled @endif @endguest
                                >
                                @guest Login untuk Membeli @else Beli Tiket Sekarang @endguest
                            </x-primary-button>
                            {{-- Pesan jika user tidak bisa beli --}}
                            @auth
                                @if(!Auth::user()->hasRole('Attendee'))
                                    <p class="text-sm text-red-600 mt-2">Hanya attendee yang bisa membeli tiket.</p>
                                @endif
                            @endauth
                            @guest
                                <p class="text-sm text-red-600 mt-2">Anda harus login sebagai attendee untuk membeli tiket.</p>
                            @endguest
                        </div>
                    </form>
                @else
                    <p class="text-center text-gray-500 py-6">Saat ini belum ada tipe tiket yang tersedia untuk event ini.</p>
                @endif
                
            </div>
        </div>
    </div>
    @endif
    {{-- END: FORM PEMBELIAN TIKET --}}


    {{-- =============================================== --}}
    {{-- ===== BAGIAN REVIEW BARU DIMULAI DI SINI ===== --}}
    {{-- =============================================== --}}
    <div class="py-12 bg-gray-100"> 
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg p-6 sm:p-10">
                <h3 class="text-2xl font-bold text-gray-800 mb-6 border-b pb-3">⭐ Ulasan & Rating Event</h3>

                {{-- Tampilkan form review HANYA jika user bisa review ($canReview dari controller) --}}
                @if($canReview ?? false) {{-- Default ke false jika variabel tidak ada --}}
                    <div class="mb-8 p-6 bg-gray-50 border border-gray-200 rounded-lg">
                        <h4 class="text-lg font-semibold text-gray-900 mb-3">Tulis Review Anda</h4>
                        <form action="{{ route('reviews.store', $event) }}" method="POST">
                            @csrf
                            
                            {{-- Input Rating Bintang --}}
                            <div>
                                <label for="rating" class="block text-sm font-medium text-gray-700 mb-1">Rating Anda (Wajib)</label>
                                {{-- Rating Bintang Interaktif --}}
                                <div class="flex space-x-1" id="star-rating">
                                    {{-- Input hidden untuk menyimpan nilai rating --}}
                                    <input type="hidden" name="rating" id="rating-value" value="{{ old('rating') }}" required>
                                    
                                    {{-- Generate 5 bintang SVG --}}
                                    @for ($i = 1; $i <= 5; $i++)
                                        <svg class="w-8 h-8 text-gray-300 cursor-pointer star" data-value="{{ $i }}" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.54-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.462a1 1 0 00.95-.69l1.07-3.292z" />
                                        </svg>
                                    @endfor
                                </div>
                                <x-input-error :messages="$errors->get('rating')" class="mt-2" />
                            </div>
                            
                            {{-- Input Komentar --}}
                            <div class="mt-4">
                                <label for="comment" class="block text-sm font-medium text-gray-700">Komentar (Opsional)</label>
                                <textarea name="comment" id="comment" rows="4" placeholder="Bagikan pengalaman Anda tentang event ini..."
                                          class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('comment') }}</textarea>
                                <x-input-error :messages="$errors->get('comment')" class="mt-2" />
                            </div>
                            
                            <div class="mt-6">
                                <x-primary-button type="submit">
                                    Kirim Review
                                </x-primary-button>
                            </div>
                        </form>
                    </div>

                @elseif(Auth::check() && $event->status == 'finished') 
                    {{-- Pesan jika event sudah selesai tapi user tidak bisa review (misal belum beli tiket / sudah review) --}}
                     <p class="text-sm text-gray-600 mb-6 italic">Anda tidak dapat mereview event ini (mungkin karena belum membeli tiket, atau sudah pernah mereview).</p>
                @endif
                
                {{-- Tampilkan Daftar Review yang Sudah Ada --}}
                <div class="space-y-6">
                    @forelse ($reviews as $review)
                        <div class="flex space-x-4 border-b border-gray-100 pb-6 last:border-b-0">
                            {{-- Avatar Pengguna --}}
                            <div class="flex-shrink-0">
                                {{-- Placeholder Inisial --}}
                                <div class="w-12 h-12 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xl font-bold">
                                    {{ $review->user ? strtoupper($review->user->name[0]) : '?' }} {{-- Handle jika user null --}}
                                </div>
                            </div>
                            {{-- Konten Review --}}
                            <div class="flex-1">
                                <div class="flex justify-between items-center mb-1">
                                    <h5 class="text-base font-semibold text-gray-900">{{ $review->user->name ?? 'Pengguna Anonim' }}</h5>
                                    <span class="text-xs text-gray-500">{{ $review->created_at->diffForHumans() }}</span>
                                </div>
                                
                                {{-- Tampilkan Bintang Rating --}}
                                <div class="flex items-center space-x-1 mb-2">
                                    @for ($i = 1; $i <= 5; $i++)
                                        @if ($i <= $review->rating)
                                            <svg class="w-4 h-4 text-yellow-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.54-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.462a1 1 0 00.95-.69l1.07-3.292z" /></svg>
                                        @else
                                            <svg class="w-4 h-4 text-gray-300" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.54-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.462a1 1 0 00.95-.69l1.07-3.292z" /></svg>
                                        @endif
                                    @endfor
                                </div>
                                
                                {{-- Komentar Review --}}
                                <p class="text-gray-700 leading-relaxed text-sm">{{ $review->comment ?? 'Tidak ada komentar.' }}</p>
                            </div>
                        </div>
                    @empty
                        {{-- Pesan jika belum ada review (selain form) --}}
                         @if(!($canReview ?? false)) {{-- Hanya tampilkan jika form review juga tidak tampil --}}
                            <div class="text-center py-10">
                                <p class="text-gray-500">Belum ada review untuk event ini.</p>
                            </div>
                         @endif
                    @endforelse

                    {{-- Link Pagination untuk Review --}}
                    @if($reviews->hasPages())
                        <div class="mt-8">
                            {{ $reviews->links() }} {{-- Pastikan style pagination sudah di-publish --}}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    {{-- =============================================== --}}
    {{-- ===== BAGIAN REVIEW SELESAI DI SINI ===== --}}
    {{-- =============================================== --}}

    {{-- Script JS Form Booking (dari kode Anda sebelumnya) --}}
    {{-- Hanya jalankan JS jika form-nya ada --}}
    @if($event->status != 'finished')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Cek jika elemen-elemen ini ada sebelum menambahkan listener
            const addHolderBtn = document.getElementById('add-holder-btn');
            const ticketHoldersContainer = document.getElementById('ticket-holders-container');
            
            // Hanya jalankan jika container form booking ada
            if (ticketHoldersContainer) {
                let globalHolderIndex = 1; // Counter untuk index holder baru
                const totalPriceDisplay = document.getElementById('total-price-display');
                
                // Ambil HTML options dari server-side (Blade)
                const ticketOptionsHtml = `@foreach($event->ticketTypes as $type)
                    <option value="{{ $type->id }}" data-price="{{ $type->price }}" {{ $type->available_quantity <= 0 ? 'disabled' : '' }}>
                        {{ $type->name }} (Rp{{ number_format($type->price, 0, ',', '.') }})
                        @if($type->available_quantity <= 0) (HABIS) @endif
                    </option>
                @endforeach`;

                // --- FUNGSI ---
                function formatRupiah(number) {
                    return new Intl.NumberFormat('id-ID').format(number);
                }

                function updateTotalPrice() {
                    let total = 0;
                    document.querySelectorAll('.holder-row').forEach(row => {
                        const priceStr = row.dataset.price;
                        const price = parseFloat(priceStr);
                        if (!isNaN(price) && price > 0) {
                            total += price;
                        }
                    });
                    if (totalPriceDisplay) {
                        totalPriceDisplay.textContent = formatRupiah(total);
                    }
                    toggleRemoveButtons(); // Panggil fungsi toggle setiap update harga
                }

                function handleTicketTypeChange(event) {
                    const selectElement = event.target;
                    const selectedOption = selectElement.options[selectElement.selectedIndex];
                    const price = selectedOption.dataset.price || '0'; 
                    const row = selectElement.closest('.holder-row');
                    if(row) { // Pastikan row ditemukan
                        row.dataset.price = price; 
                    }
                    updateTotalPrice();
                }

                // Fungsi untuk menampilkan/menyembunyikan tombol hapus
                function toggleRemoveButtons() {
                    const holderRows = ticketHoldersContainer.querySelectorAll('.holder-row');
                    holderRows.forEach((row, index) => {
                        const removeButton = row.querySelector('.remove-holder');
                        if (removeButton) {
                            // Tampilkan tombol hapus jika ada lebih dari 1 baris
                            removeButton.classList.toggle('hidden', holderRows.length <= 1);
                        }
                    });
                }

                // Fungsi untuk menambahkan event listener ke baris tiket (baru atau lama)
                function addRowListeners(rowElement) {
                     // Listener untuk tombol Hapus
                    const removeButton = rowElement.querySelector('.remove-holder');
                    if(removeButton){
                        removeButton.addEventListener('click', function() {
                            rowElement.remove();
                            updateTotalPrice(); // Hitung ulang harga setelah menghapus
                        });
                    }
                   
                    // Listener untuk perubahan Jenis Tiket
                    const selectElement = rowElement.querySelector('.ticket-type-select');
                    if(selectElement){
                        selectElement.addEventListener('change', handleTicketTypeChange);
                    }
                }

                // --- EVENT LISTENERS ---
                // Listener untuk Tombol "Tambah Tiket Baru"
                if (addHolderBtn) {
                    addHolderBtn.addEventListener('click', function() {
                        const newRow = document.createElement('div');
                        // Update kelas untuk layout responsif
                        newRow.className = 'flex flex-col sm:flex-row sm:space-x-2 holder-row items-start sm:items-center border-b pb-3 space-y-2 sm:space-y-0';
                        newRow.dataset.price = '0'; 
                        
                        newRow.innerHTML = `
                            <div class="w-full sm:w-1/3">
                                <label class="block text-xs font-medium text-gray-500">Jenis Tiket</label>
                                <select name="holders[${globalHolderIndex}][type_id]" required class="ticket-type-select border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full text-sm">
                                    <option value="" data-price="0">-- Pilih Jenis Tiket --</option>
                                    ${ticketOptionsHtml}
                                </select>
                            </div>
                            <div class="w-full sm:w-2/3">
                                <label class="block text-xs font-medium text-gray-500">Nama Pemegang Tiket</label>
                                <input type="text" name="holders[${globalHolderIndex}][name]" placeholder="Nama Lengkap Pemegang Tiket" required class="flex-grow border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block w-full text-sm"/>
                            </div>
                             {{-- Tombol hapus tidak hidden secara default untuk baris baru --}}
                            <button type="button" class="text-red-500 hover:text-red-700 remove-holder px-2 py-2 sm:mt-4 text-xs font-medium">Hapus</button>
                        `;
                        
                        // Tambahkan listener ke baris baru ini
                        addRowListeners(newRow); 

                        ticketHoldersContainer.appendChild(newRow);
                        globalHolderIndex++; // Increment index untuk baris berikutnya
                        updateTotalPrice(); // Hitung ulang harga
                    });
                }
                
                // Tambahkan listener ke baris pertama yang sudah ada saat halaman dimuat
                const firstRow = ticketHoldersContainer.querySelector('.holder-row');
                if (firstRow) {
                    addRowListeners(firstRow);
                }

                // Panggil perhitungan harga & toggle tombol hapus awal saat halaman dimuat
                updateTotalPrice(); 
            } // end if (ticketHoldersContainer)
        }); // end DOMContentLoaded
    </script>
    @endif

    {{-- Script JS untuk Rating Bintang (pindahkan ke sini jika hanya dipakai di halaman ini) --}}
    {{-- Hanya jalankan jika form review ada --}}
    @if($canReview ?? false)
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const starRatingContainer = document.getElementById('star-rating');
            if (starRatingContainer) { // Cek jika elemen ada
                const stars = starRatingContainer.querySelectorAll('.star');
                const ratingValueInput = document.getElementById('rating-value');
                
                // Fungsi untuk set bintang berdasarkan nilai
                function setStars(rating) {
                    stars.forEach(s => {
                        s.classList.toggle('text-yellow-400', s.dataset.value <= rating);
                        s.classList.toggle('text-gray-300', s.dataset.value > rating);
                    });
                }

                // Set bintang awal berdasarkan old input atau 0
                setStars(ratingValueInput.value || 0);

                stars.forEach(star => {
                    // Efek Hover
                    star.addEventListener('mouseover', function () {
                         let hoverValue = this.dataset.value;
                         stars.forEach(s => {
                            s.classList.toggle('text-yellow-300', s.dataset.value <= hoverValue);
                            s.classList.toggle('text-gray-300', s.dataset.value > hoverValue);
                         });
                    });

                    // Kembalikan ke state asli saat mouse keluar
                    star.addEventListener('mouseout', function () {
                        setStars(ratingValueInput.value || 0);
                    });

                    // Set nilai saat diklik
                    star.addEventListener('click', function () {
                        ratingValueInput.value = this.dataset.value;
                        setStars(ratingValueInput.value); // Update tampilan permanen
                    });
                });
            } // end if starRatingContainer
        }); // end DOMContentLoaded for stars
    </script>
    @endif

</x-app-layout>

