<?php

namespace App\Http\Controllers;

use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\Product;
use App\Models\Room;
use App\Services\BookingService;
use App\Services\Payment\PaymentServiceInterface;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Midtrans\Transaction;
use App\Models\BookingDate;

class BookingController extends Controller
{
    // ─── Dependency Injection ─────────────────────────────────────────────────
    protected $bookingService;

    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    // ═══════════════════════════════════════════════
    //  index() — Halaman Form Booking
    // ═══════════════════════════════════════════════
public function index()
{
    $products = Product::where('is_active', true)->get();
    $rooms = Room::where('status', 'active')->orderBy('name')->get();
    $venuePackages = config('booking.venue_packages');
    $venueServiceChargePercent = config('booking.venue_service_charge_percent');
    $blockedDates = BlockedDate::pluck('date')->map(fn ($d) => $d->format('Y-m-d'))->toArray();

    // Ambil jadwal venue yang sudah terpesan (pending / confirmed) mulai hari ini
    $bookedVenueSlots = BookingDate::query()
        ->join('bookings', 'booking_dates.booking_id', '=', 'bookings.id')
        ->whereNotNull('bookings.room_id')
        ->whereIn('bookings.status', ['pending', 'confirmed'])
        ->whereDate('booking_dates.date', '>=', today())
        ->get([
            'bookings.room_id',
            'booking_dates.date',
            'booking_dates.start_time',
            'booking_dates.end_time',
        ])
        ->groupBy('room_id')
        ->map(fn ($items) => $items->groupBy(fn ($row) => \Carbon\Carbon::parse($row->date)->format('Y-m-d'))
            ->map(fn ($rows) => $rows->map(fn ($r) => [
                'start' => substr($r->start_time, 0, 5),
                'end' => substr($r->end_time, 0, 5),
            ])->values())
        );

    return view('booking.index', compact(
        'products',
        'rooms',
        'blockedDates',
        'venuePackages',
        'venueServiceChargePercent',
        'bookedVenueSlots'
    ));


        $dates = $this->resolveBookingDates($validated);
        $blocked = $this->findBlockedDate($dates);

        if ($blocked) {
            $reason = $blocked->reason ? " ({$blocked->reason})" : '';

            return response()->json([
                'available' => false,
                'message' => "Tanggal {$blocked->date->format('Y-m-d')} ditutup oleh admin{$reason}. Silakan pilih tanggal lain.",
            ]);
        }

        $room = ! empty($validated['room_id'])
            ? Room::where('status', 'active')->find($validated['room_id'])
            : null;

        if (! empty($validated['room_id']) && ! $room) {
            return response()->json([
                'available' => false,
                'message' => 'Venue ini sedang tidak tersedia untuk pemesanan.',
            ]);
        }

        $venuePackage = $room ? config('booking.venue_packages.'.$validated['venue_package']) : null;
        $schedules = $this->resolveBookingSchedules(
            $validated,
            $venuePackage ? (int) $venuePackage['duration_hours'] : null
        );

        if ($room && (int) $request->visitor_count < $room->minimumAttendees()) {
            return response()->json([
                'available' => false,
                'message' => "Minimum pemesanan untuk {$room->type} adalah {$room->minimumAttendees()} orang.",
            ]);
        }

        $capacity = $room?->capacity ?? (int) config('booking.open_space_capacity');
        if ((int) $request->visitor_count > $capacity) {
            return response()->json([
                'available' => false,
                'message' => "Kapasitas tempat yang dipilih maksimal {$capacity} orang.",
            ]);
        }

        $hasCapacity = $room
            ? $this->bookingService->roomIsAvailable($room->id, $schedules)
            : $this->bookingService->hasCapacity($schedules, (int) $request->visitor_count);

        if ($hasCapacity) {
            return response()->json([
                'available' => true,
            ]);
        }

        return response()->json([
            'available' => false,
            'message' => $room
                ? 'Venue sudah dipesan pada salah satu jadwal pilihan.'
                : 'Kapasitas open space tidak mencukupi pada jadwal yang dipilih.',
        ]);
    }

    //  store() — Proses Booking Baru
public function store(Request $request, PaymentServiceInterface $paymentService)
    {
        // ── 1. Cek Honeypot & Kecepatan Submit (< 5 detik = bot) ──────────────
        $loadedAt = (int) $request->input('form_loaded_at', 0);
        if ($request->filled('website_url') || $loadedAt === 0 || (time() - $loadedAt) < 5) {
            return back()
                ->withInput()
                ->with('error', 'Aktivitas mencurigakan terdeteksi. Silakan tunggu beberapa detik lalu coba lagi.');
        }

        // ── 2. Validasi Input (Termasuk Filter WA & Email) ────────────────────
        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'venue_package' => ['required_with:room_id', 'nullable', 'in:per_jam,halfday,fullday'],
            'visitor_category' => ['required_without:room_id', 'nullable', 'in:mahasiswa,umum'],
            'ktm_file' => 'required_if:visitor_category,mahasiswa|nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'dates' => ['required_without:date', 'array', 'min:1', 'max:30'],
            'dates.*' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'distinct'],
            'date' => ['required_without:dates', 'nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'arrival_times' => ['required_without:arrival_time', 'array'],
            'arrival_times.*' => ['required', 'date_format:H:i'],
            'departure_times' => ['required_without_all:departure_time,room_id', 'array'],
            'departure_times.*' => ['required_without:room_id', 'date_format:H:i'],
            'arrival_time' => ['required_without:arrival_times', 'date_format:H:i'],
            'departure_time' => ['required_without_all:departure_times,room_id', 'date_format:H:i'],
            'duration' => ['required_without:dates', 'integer', 'min:1', 'max:30'],
            'visitor_count' => ['required', 'integer', 'min:1'],
            'customer_name' => 'required|string|max:255',
            'institution' => ['required_with:room_id', 'nullable', 'string', 'max:255'],
            'customer_phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^(\+62|62|0)8(1[1-9]|2[1-3]|3[1-38]|5[1-35-9]|7[78]|8[1-9]|9[5-9])[0-9]{6,9}$/',
                function ($attribute, $value, $fail) {
                    $digits = preg_replace('/\D+/', '', $value);
                    if (str_starts_with($digits, '62')) {
                        $digits = '0'.substr($digits, 2);
                    }

                    $body = substr($digits, 2);
                    $dummyList = [
                        '08123456789',
                        '081234567890',
                        '0812345678901',
                        '08987654321',
                        '089876543210',
                    ];

                    if (preg_match('/^(\d)\1{6,}$/', $body) || in_array($digits, $dummyList, true)) {
                        $fail('Nomor WhatsApp terdeteksi tidak valid atau nomor dummy.');
                    }
                },
            ],
            'products' => 'nullable|array',
            'customer_email' => [
                'required',
                'email:rfc',
                'max:255',
                function ($attribute, $value, $fail) {
                    $domain = strtolower(substr(strrchr($value, '@'), 1));
                    $blockedDomains = [
                        'mailinator.com',
                        'tempmail.com',
                        '10minutemail.com',
                        'guerrillamail.com',
                        'yopmail.com',
                        'trashmail.com',
                    ];

                    if (in_array($domain, $blockedDomains, true) || ! str_contains($domain, '.')) {
                        $fail('Gunakan alamat email aktif yang valid (bukan email sementara).');
                    }
                },
            ],
            'facility_notes' => 'nullable|string|max:1000',
            'payment_method' => ['required', 'in:online,onsite'],
        ], [
            'customer_phone.regex' => 'Format nomor WhatsApp tidak valid. Gunakan nomor seluler Indonesia yang aktif.',
            'customer_email.email' => 'Format alamat email tidak valid.',
        ]);

        // Normalisasi nomor WA ke 08xxx agar konsisten saat dicek & disimpan
        $normalizedPhone = preg_replace('/\D+/', '', $validated['customer_phone']);
        if (str_starts_with($normalizedPhone, '62')) {
            $normalizedPhone = '0'.substr($normalizedPhone, 2);
        }
        $normalizedEmail = strtolower(trim($validated['customer_email']));

        // ── 4. Batas Maksimal 1 Reservasi Onsite Pending per Nomor / Email ────
        if ($validated['payment_method'] === 'onsite') {
            $hasPendingOnsite = Booking::where('status', 'pending')
                ->whereHas('payment', function ($q) {
                    $q->where('payment_method', 'onsite')
                    ->where('status', 'unpaid_onsite');
                })
                ->where(function ($q) use ($normalizedPhone, $validated, $normalizedEmail) {
                    $q->where('customer_phone', $normalizedPhone)
                    ->orWhere('customer_phone', $validated['customer_phone'])
                    ->orWhere('customer_email', $normalizedEmail);
                })
                ->exists();

            if ($hasPendingOnsite) {
                return back()
                    ->withInput()
                    ->with('error', 'Nomor WhatsApp atau email ini masih memiliki reservasi Bayar di Tempat yang belum diselesaikan.');
            }
        }
        $paymentMethod = $validated['payment_method'];
        $dates = $this->resolveBookingDates($validated);
        $firstDate = $dates[0];
        $duration = count($dates);
        $room = ! empty($validated['room_id'])
            ? Room::where('status', 'active')->find($validated['room_id'])
            : null;

        if (! empty($validated['room_id']) && ! $room) {
            return back()->withInput()->with('error', 'Venue ini sedang tidak tersedia untuk pemesanan.');
        }

        $venuePackage = $room ? config('booking.venue_packages.'.$validated['venue_package']) : null;
        $schedules = $this->resolveBookingSchedules(
            $validated,
            $venuePackage ? (int) $venuePackage['duration_hours'] : null
        );

        $capacity = $room?->capacity ?? (int) config('booking.open_space_capacity');
        if ((int) $validated['visitor_count'] > $capacity) {
            throw ValidationException::withMessages([
                'visitor_count' => "Kapasitas tempat yang dipilih maksimal {$capacity} orang.",
            ]);
        }

        if ($room && (int) $validated['visitor_count'] < $room->minimumAttendees()) {
            throw ValidationException::withMessages([
                'visitor_count' => "Minimum pemesanan untuk {$room->type} adalah {$room->minimumAttendees()} orang.",
            ]);
        }

        $blocked = $this->findBlockedDate($dates);

        if ($blocked) {
            return back()->withInput()->with('error', "Tanggal {$blocked->date->format('Y-m-d')} ditutup oleh admin. Silakan pilih tanggal lain.");
        }

        // Path KTM disimpan di luar try supaya bisa dihapus jika terjadi rollback
        $ktmPath = null;

        try {
            DB::beginTransaction();

            $this->bookingService->lockCapacityDates($dates);

            $blocked = $this->findBlockedDate($dates);

            if ($blocked) {
                DB::rollBack();

                return back()->withInput()->with('error', "Tanggal {$blocked->date->format('Y-m-d')} ditutup oleh admin. Silakan pilih tanggal lain.");
            }

            $hasCapacity = $room
                ? $this->bookingService->roomIsAvailable($room->id, $schedules)
                : $this->bookingService->hasCapacity($schedules, (int) $request->visitor_count);

            if (! $hasCapacity) {
                DB::rollBack();

                $message = $room
                    ? 'Venue sudah dipesan pada salah satu jadwal pilihan. Silakan pilih jam atau tanggal lain.'
                    : 'Kapasitas open space tidak mencukupi pada jadwal yang dipilih. Kurangi jumlah pengunjung atau pilih jadwal lain.';

                return back()->withInput()->with('error', $message);
            }

            // ── Hitung Harga ──────────────────────────────────────────────────
            $visitorCategory = $room ? 'venue' : $validated['visitor_category'];
            $venuePricePerPerson = $room ? (int) $venuePackage['price_per_person'] : null;
            $dayPassPrice = $room
                ? $venuePricePerPerson * (int) $validated['visitor_count'] * $duration
                : ($visitorCategory === 'mahasiswa' ? 35000 : 55000) * (int) $validated['visitor_count'] * $duration;
            $serviceChargeRate = $room ? (float) config('booking.venue_service_charge_percent') : 0;
            $serviceCharge = $room
                ? (int) round($dayPassPrice * $serviceChargeRate / 100)
                : 0;
            $productTotal = 0;

            // ── Kalkulasi Item Produk Tambahan ────────────────────────────────
            $itemsToAttach = [];
            if ($request->has('products') && is_array($request->products)) {
                foreach ($request->products as $productId => $qty) {
                    if ($qty && is_numeric($qty) && $qty > 0) {
                        $product = Product::find($productId);
                        if ($product) {
                            $subtotal = $product->price * $qty;
                            $productTotal += $subtotal;
                            $itemsToAttach[] = [
                                'product_id' => $product->id,
                                'quantity' => $qty,
                                'price' => $product->price,
                                'subtotal' => $subtotal,
                            ];
                        }
                    }
                }
            }

            $totalPrice = $dayPassPrice + $serviceCharge + $productTotal;
            $bookingCode = 'NDY-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));

            // ── Upload KTM ke Storage Privat ──────────────────────────────────
            $ktmStatus = null;

            if ($request->visitor_category === 'mahasiswa' && $request->hasFile('ktm_file')) {
                $extension = $request->file('ktm_file')->getClientOriginalExtension();
                $fileName = $bookingCode.'.'.$extension;

                // storage/app/private/ktm/ (tidak publik)
                $ktmPath = $request->file('ktm_file')->storeAs('ktm', $fileName, 'local');
                $ktmStatus = 'pending';
            }

            // ── Simpan Data Booking ───────────────────────────────────────────
$booking = Booking::create([
                'booking_code' => $bookingCode,
                'room_id' => $room?->id,
                'room_name' => $room?->name,
                'venue_package' => $room ? $validated['venue_package'] : null,
                'venue_duration_hours' => $venuePackage['duration_hours'] ?? null,
                'venue_price_per_person' => $venuePricePerPerson,
                'service_charge_rate' => $serviceChargeRate,
                'service_charge' => $serviceCharge,
                'customer_name' => $request->customer_name,
                'institution' => $room ? $validated['institution'] : null,
                'customer_phone' => $normalizedPhone,
                'customer_email' => $normalizedEmail,
                'booking_date' => $firstDate,
                'start_time' => $schedules[$firstDate]['start_time'],
                'end_time' => $schedules[$firstDate]['end_time'],
                'duration' => $duration,
                'visitor_count' => $request->visitor_count,
                'facility_notes' => $request->input('facility_notes'),
                'day_pass_price' => $dayPassPrice,
                'product_total' => $productTotal,
                'total_price' => $totalPrice,
                'status' => 'pending',
                'visitor_category' => $visitorCategory,
                'ktm_path' => $ktmPath,
                'ktm_status' => $ktmStatus,
            ]);

            // Simpan tanggal pilihan satu per satu, bukan sebagai rentang berurutan.
            $booking->bookingDates()->createMany(
                array_map(fn (array $schedule): array => $schedule, array_values($schedules))
            );

            // ── Simpan Item Produk ─────────────────────────────────────────────
            foreach ($itemsToAttach as $item) {
                $booking->items()->create($item);
            }

            // ── Buat Record Payment ───────────────────────────────────────────
            $payment = $booking->payment()->create([
                'booking_id' => $booking->id,
                'amount' => $totalPrice,
                'payment_method' => $paymentMethod,
                'status' => $paymentMethod === 'onsite' ? 'unpaid_onsite' : 'pending',
            ]);
            $booking->setRelation('payment', $payment);

            $redirectUrl = route('booking.success', $booking->booking_code);

            // Jika pembayaran online, buat transaksi ke payment gateway sebelum commit
            if ($paymentMethod === 'online') {
                $redirectUrl = $paymentService->createTransaction($booking);
            }

            // ── Simpan Kode Booking ke Cookie Browser ───────────────────────────
            $history = json_decode($request->cookie('nss_booking_history', '[]'), true);
            if (! is_array($history)) {
                $history = [];
            }
            if (! in_array($booking->booking_code, $history)) {
                $history[] = $booking->booking_code;
            }
            Cookie::queue('nss_booking_history', json_encode($history), 30);

            DB::commit();

            return redirect()->to($redirectUrl);

        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            // Hapus file KTM yatim jika booking dibatalkan
            if ($ktmPath && Storage::disk('local')->exists($ktmPath)) {
                Storage::disk('local')->delete($ktmPath);
            }

            // Catat error ASLI supaya bisa dilacak di storage/logs/laravel.log
            Log::error('Booking gagal: '.$e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'An error occurred while processing your booking. Please try again.');
        }
    }

    // ═══════════════════════════════════════════════
    //  success() — Halaman Sukses Booking
    // ═══════════════════════════════════════════════
    /**
     * Halaman ini menampilkan status booking; untuk pembayaran online, sinkronisasi lunas dilakukan lewat Midtrans.
     */
    public function success($bookingCode, PaymentServiceInterface $paymentService)
    {
        $booking = Booking::with(['items.product', 'payment', 'bookingDates', 'room'])
            ->where('booking_code', $bookingCode)
            ->orWhere('id', $bookingCode)
            ->firstOrFail();

        $isOnsite = ($booking->payment?->payment_method === 'onsite') || ($booking->payment?->status === 'unpaid_onsite');

        // Jika pembayaran online dan masih pending, coba sinkronkan statusnya dari Midtrans
        if (! $isOnsite && $booking->payment && $booking->payment->status === 'pending') {
            try {
                $statusResponse = Transaction::status(
                    $booking->payment->midtrans_order_id ?? $booking->booking_code
                );

                if (isset($statusResponse->transaction_status)) {
                    $status = $statusResponse->transaction_status;
                    $isPaid = $status === 'settlement' || ($status === 'capture' && ($statusResponse->fraud_status ?? null) === 'accept');

                    if ($isPaid) {
                        DB::transaction(function () use ($booking, $statusResponse) {
                            $paidAt = $statusResponse->settlement_time ?? $statusResponse->capture_time ?? now();
                            $booking->payment->update([
                                'status' => 'paid',
                                'payment_method' => $statusResponse->payment_type ?? 'midtrans',
                                'transaction_id' => $statusResponse->transaction_id ?? null,
                                'paid_at' => Carbon::parse($paidAt),
                                'verified_at' => now(),
                            ]);
                            $booking->update(['status' => 'confirmed']);
                        });

                        $booking->load('payment');
                    }
                }
            } catch (\Throwable $e) {
                Log::info('Gagal sinkronisasi status otomatis di halaman success: '.$e->getMessage());
            }
        }

        return view('booking.success', compact('booking'));
    }

    /**
     * Mendukung daftar tanggal baru sekaligus format date/duration booking lama.
     */
    private function resolveBookingDates(array $validated): array
    {
        if (! empty($validated['dates'])) {
            return collect($validated['dates'])
                ->map(fn (string $date): string => Carbon::parse($date)->toDateString())
                ->unique()
                ->sort()
                ->values()
                ->all();
        }

        $startDate = Carbon::parse($validated['date']);

        return collect(range(0, (int) $validated['duration'] - 1))
            ->map(fn (int $offset): string => $startDate->copy()->addDays($offset)->toDateString())
            ->all();
    }

    /**
     * Resolve a time range for each date, while accepting the previous shared-time form payload.
     */
    private function resolveBookingSchedules(array $validated, ?int $venueDurationHours = null): array
    {
        $schedules = [];

        foreach ($this->resolveBookingDates($validated) as $date) {
            $startTime = $validated['arrival_times'][$date] ?? $validated['arrival_time'] ?? null;
            $endTime = $venueDurationHours !== null && $startTime
                ? Carbon::createFromFormat('!H:i', $startTime)->addHours($venueDurationHours)->format('H:i')
                : ($validated['departure_times'][$date] ?? $validated['departure_time'] ?? null);

            if (! $startTime || ! $endTime || $endTime <= $startTime) {
                $errorKey = $venueDurationHours !== null
                    ? (isset($validated['arrival_times']) ? 'arrival_times.'.$date : 'arrival_time')
                    : (isset($validated['arrival_times']) ? 'departure_times.'.$date : 'departure_time');

                throw ValidationException::withMessages([
                    $errorKey => $venueDurationHours !== null
                        ? 'Jam mulai tidak sesuai dengan durasi paket venue.'
                        : 'Pilih jam mulai dan jam selesai yang valid untuk setiap tanggal.',
                ]);
            }

            if ($venueDurationHours !== null && $endTime > '22:00') {
                throw ValidationException::withMessages([
                    (isset($validated['arrival_times']) ? 'arrival_times.'.$date : 'arrival_time') => 'Jadwal paket harus selesai paling lambat pukul 22.00.',
                ]);
            }

            $schedules[$date] = [
                'date' => $date,
                'start_time' => $startTime.':00',
                'end_time' => $endTime.':00',
            ];
        }

        return $schedules;
    }

    private function findBlockedDate(array $dates): ?BlockedDate
    {
        return BlockedDate::where(function ($query) use ($dates): void {
            foreach ($dates as $date) {
                $query->orWhereDate('date', $date);
            }
        })->first();
    }

    // ═══════════════════════════════════════════════
    //  checkStatus() — Cek Status Booking (Tanpa Login)
    // ═══════════════════════════════════════════════
    public function checkStatus(Request $request)
    {
        $bookings = collect();

        $cookieHistory = json_decode($request->cookie('nss_booking_history', '[]'), true);
        if (! is_array($cookieHistory)) {
            $cookieHistory = [];
        }

        $keyword = $request->input('keyword');

        if ($keyword) {
            $bookings = Booking::with(['payment', 'bookingDates', 'room'])
                ->where('booking_code', 'LIKE', "%{$keyword}%")
                ->orWhere('customer_phone', 'LIKE', "%{$keyword}%")
                ->orderBy('created_at', 'desc')
                ->get();

            foreach ($bookings as $b) {
                if (! in_array($b->booking_code, $cookieHistory)) {
                    $cookieHistory[] = $b->booking_code;
                }
            }
            Cookie::queue('nss_booking_history', json_encode($cookieHistory), 3);

        } elseif (! empty($cookieHistory)) {
            $bookings = Booking::with(['payment', 'bookingDates', 'room'])
                ->whereIn('booking_code', $cookieHistory)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('booking.check', compact('bookings'));
    }

    // ═══════════════════════════════════════════════
    //  reuploadKtm() — Upload Ulang KTM yang Ditolak
    // ═══════════════════════════════════════════════
    public function reuploadKtm(Request $request)
    {
        $request->validate([
            'booking_code' => 'required|string',
            'customer_phone' => 'required|string',
            'ktm_file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        // Harus cocok booking_code DAN customer_phone
        $booking = Booking::where('booking_code', $request->booking_code)
            ->where('customer_phone', $request->customer_phone)
            ->firstOrFail();

        if ($booking->ktm_status !== 'rejected') {
            return back()->with('error', 'Upload ulang hanya diizinkan untuk KTM yang ditolak.');
        }

        if ($booking->ktm_path && Storage::disk('local')->exists($booking->ktm_path)) {
            Storage::disk('local')->delete($booking->ktm_path);
        }

        $extension = $request->file('ktm_file')->getClientOriginalExtension();
        $fileName = $booking->booking_code.'.'.$extension;
        $ktmPath = $request->file('ktm_file')->storeAs('ktm', $fileName, 'local');

        $booking->update([
            'ktm_path' => $ktmPath,
            'ktm_status' => 'pending',
            'ktm_reject_reason' => null,
        ]);

        return back()->with('success', 'KTM berhasil diunggah ulang. Menunggu verifikasi admin.');
    }
public function checkAvailability(Request $request)
    {
        // 1. Validasi format input dari frontend (ID venue, paket sewa, daftar tanggal, jam, & jumlah peserta)
        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'venue_package' => ['required', 'in:per_jam,halfday,fullday'],
            'dates' => ['required', 'array', 'min:1', 'max:30'],
            'dates.*' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'distinct'],
            'arrival_times' => ['required', 'array'],
            'arrival_times.*' => ['required', 'date_format:H:i'],
            'departure_times' => ['nullable', 'array'],
            'departure_times.*' => ['nullable', 'date_format:H:i'],
            'visitor_count' => ['required', 'integer', 'min:1'],
        ]);

        // 2. Pastikan venue ditemukan dan statusnya masih aktif (bukan nonaktif/maintenance)
        $room = Room::where('status', 'active')->find($validated['room_id']);

        if (! $room) {
            return response()->json([
                'available' => false,
                'message' => 'Venue ini sedang tidak tersedia untuk pemesanan.',
            ]);
        }

        // 3. Cek batas minimum & maksimum kapasitas peserta sesuai aturan masing-masing ruangan
        if ((int) $validated['visitor_count'] < $room->minimumAttendees() || (int) $validated['visitor_count'] > $room->capacity) {
            return response()->json([
                'available' => false,
                'message' => "Jumlah orang harus antara {$room->minimumAttendees()} sampai {$room->capacity} orang.",
            ]);
        }

        // 4. Cek apakah ada tanggal pilihan user yang masuk daftar tanggal tutup (libur/blokir admin)
        $dates = $this->resolveBookingDates($validated);
        $blocked = $this->findBlockedDate($dates);

        if ($blocked) {
            return response()->json([
                'available' => false,
                'message' => "Tanggal {$blocked->date->format('Y-m-d')} ditutup oleh admin.",
            ]);
        }

        // 5. Hitung jam selesai otomatis berdasarkan durasi paket (per_jam / halfday / fullday)
        $venuePackage = config('booking.venue_packages.'.$validated['venue_package']);
        $schedules = $this->resolveBookingSchedules(
            $validated,
            $venuePackage ? (int) $venuePackage['duration_hours'] : null
        );

        // 6. Cek bentrok jadwal di database lewat BookingService (memastikan tidak overlap dengan booking aktif lain)
        $isAvailable = $this->bookingService->roomIsAvailable($room->id, $schedules);

        // 7. Kembalikan status JSON agar Alpine.js bisa menampilkan pesan hijau/merah & mengaktifkan tombol Lanjutkan
        return response()->json([
            'available' => $isAvailable,
            'message' => $isAvailable
                ? 'Jadwal tersedia.'
                : 'Venue sudah dipesan pada salah satu jadwal pilihan.',
        ]);
    }

}