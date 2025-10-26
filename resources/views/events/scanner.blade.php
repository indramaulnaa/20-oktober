<x-app-layout>
    <x-slot name="header">
        <h2 class="font-extrabold text-2xl text-gray-800 leading-tight text-center">
            📷 Scanner Check-in: {{ $event->nama_event }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    {{-- 1. ELEMEN UNTUK SCANNER KAMERA --}}
                    <div id="qr-reader" class="w-full border-4 border-dashed border-gray-300 rounded-lg"></div>

                    {{-- 2. ELEMEN UNTUK MENAMPILKAN HASIL SCAN --}}
                    <div id="scan-result-container" class="mt-6 hidden">
                        <h3 class="text-lg font-bold mb-2">Hasil Pindaian Terakhir:</h3>
                        <div id="scan-result-message" class="p-4 rounded-lg text-white">
                            {{-- Pesan sukses/error akan muncul di sini --}}
                        </div>
                        <div id="scan-result-details" class="mt-4 p-4 border border-gray-200 rounded-lg hidden">
                            {{-- Detail tiket akan muncul di sini --}}
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    {{-- 3. SCRIPT UNTUK MENJALANKAN SCANNER --}}
    @push('scripts')
    {{-- Memuat library scanner dari CDN --}}
    <script src="https://unpkg.com/html5-qrcode/minified/html5-qrcode.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // URL dan CSRF token diambil dari Blade untuk keamanan
            const scanApiUrl = `{{ route('events.scanTicket', $event) }}`;
            const csrfToken = `{{ csrf_token() }}`;

            const resultContainer = document.getElementById('scan-result-container');
            const resultMessage = document.getElementById('scan-result-message');
            const resultDetails = document.getElementById('scan-result-details');

            function onScanSuccess(decodedText, decodedResult) {
                // 'decodedText' berisi string dari QR code
                console.log(`Scan Selesai: ${decodedText}`);

                // Kirim hasil scan ke backend
                sendScanResult(decodedText);

                // Hentikan scanner sejenak agar tidak scan beruntun
                // html5QrcodeScanner.pause();
                // setTimeout(() => html5QrcodeScanner.resume(), 3000); // Lanjut scan setelah 3 detik
            }

            function onScanFailure(error) {
                // Ini akan sering ter-trigger (saat tidak ada QR code).
                // Kita bisa abaikan atau tampilkan pesan 'tidak ada QR'
                // console.warn(`Scan Gagal: ${error}`);
            }

            // Inisialisasi scanner
            let html5QrcodeScanner = new Html5QrcodeScanner(
                "qr-reader", // ID dari elemen div
                { 
                    fps: 10, // Frames per second
                    qrbox: { width: 250, height: 250 } // Ukuran kotak scan
                },
                /* verbose= */ false
            );
            
            // Mulai rendering scanner
            html5QrcodeScanner.render(onScanSuccess, onScanFailure);


            // Fungsi untuk mengirim data ke API backend
            async function sendScanResult(qrCodeString) {
                try {
                    const response = await fetch(scanApiUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            qr_code: qrCodeString
                        })
                    });

                    const data = await response.json();

                    // Tampilkan hasil
                    displayResult(data, response.status);

                } catch (error) {
                    console.error('Error sending scan result:', error);
                    displayResult({ 
                        status: 'error', 
                        message: 'Gagal terhubung ke server. Periksa koneksi Anda.' 
                    }, 500);
                }
            }

            // Fungsi untuk menampilkan hasil di halaman
            function displayResult(data, statusCode) {
                resultContainer.classList.remove('hidden');
                resultMessage.innerHTML = `<strong>${data.message}</strong>`;
                
                // Hapus kelas warna sebelumnya
                resultMessage.classList.remove('bg-green-500', 'bg-red-500', 'bg-yellow-500');

                if (data.status === 'success') { // HTTP 200
                    resultMessage.classList.add('bg-green-500');
                } else if (data.status === 'warning') { // HTTP 409
                    resultMessage.classList.add('bg-yellow-500');
                } else { // Error (404, 402, 500, dll)
                    resultMessage.classList.add('bg-red-500');
                }

                // Tampilkan detail tiket jika ada
                if (data.ticket) {
                    resultDetails.classList.remove('hidden');
                    resultDetails.innerHTML = `
                        <p><strong>Nama:</strong> ${data.ticket.nama_pemegang}</p>
                        <p><strong>Tipe Tiket:</strong> ${data.ticket.tipe_tiket}</p>
                        <p><strong>Dibooking oleh:</strong> ${data.ticket.dibooking_oleh}</p>
                        <p><strong>Status:</strong> ${data.ticket.status_checkin}</p>
                        <p><strong>Waktu Check-in:</strong> ${data.ticket.tanggal_checkin || '-'}</p>
                    `;
                } else {
                    resultDetails.classList.add('hidden');
                    resultDetails.innerHTML = '';
                }
            }
        });
    </script>
    @endpush
</x-app-layout>
