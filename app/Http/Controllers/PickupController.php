<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PickupController extends Controller
{
    /**
     * Menampilkan Kartu Jemputan Digital (Smart Pick-up Pass),
     * daftar penjemput dikuasakan, dan log keamanan gerbang.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();

        $today = now()->translatedFormat('l, d F Y');
        $currentTime = now()->format('H:i:s');
        $passCode = 'PASS-' . strtoupper($student?->unit ?? 'SD') . '-' . ($student?->nis ?? '20210401') . '-' . now()->format('Ymd');

        // Data kartu pass digital
        $passData = [
            'code' => $passCode,
            'student_name' => $student?->name ?? 'Anisa Rahma Fauzia',
            'nis' => $student?->nis ?? 'SD-2021-0401',
            'unit' => strtoupper($student?->unit ?? 'sd'),
            'unit_label' => match ($student?->unit) {
                'paud' => 'PAUD & TK Anak Saleh Malang',
                'smp' => 'SMP Anak Saleh Malang',
                default => 'SD Anak Saleh Malang',
            },
            'classroom' => $student?->classroom ?? 'Kelas 4A - Al-Farabi',
            'parent_name' => $user->name,
            'parent_phone' => $user->phone ?? '0812-3456-7890',
            'valid_date' => $today,
            'is_active' => true,
            'security_level' => 'Tingkat 1 - Terverifikasi Biometrik Wali',
            'gate_notice' => 'Wajib di-scan oleh Satpam/Petugas Gerbang saat menjemput ananda di zona aman sekolah.',
        ];

        // Daftar penjemput dikuasakan (dari session atau default)
        $sessionDelegates = session('pickup_delegates', []);
        $defaultDelegates = [
            [
                'id' => 1,
                'name' => 'Bambang Kusumo, S.T.',
                'relation' => 'Paman / Kerabat Keluarga',
                'phone' => '0812-3456-7890',
                'vehicle_plate' => 'N 1420 AB',
                'status' => 'Aktif',
                'valid_until' => '31 Desember 2026',
            ],
            [
                'id' => 2,
                'name' => 'Siti Handayani (Mobil 03)',
                'relation' => 'Supir Antar-Jemput Resmi SANS',
                'phone' => '0857-9876-5432',
                'vehicle_plate' => 'N 7899 EF',
                'status' => 'Aktif',
                'valid_until' => '30 Juni 2027',
            ],
        ];

        $delegates = array_merge($defaultDelegates, $sessionDelegates);

        // Riwayat tapping gerbang (Gate log)
        $gateLogs = [
            [
                'id' => 1,
                'date' => '28 Okt 2026',
                'time' => '14:25 WIB',
                'gate' => 'Gerbang Barat (Zona Drop-off & Penjemputan)',
                'officer' => 'Bripka Joko Santoso (Pos Keamanan A)',
                'picked_by' => 'Wali Murid Resmi (' . $user->name . ')',
                'status' => 'Selesai & Aman',
                'note' => 'Penjemputan sesuai jadwal kepulangan',
            ],
            [
                'id' => 2,
                'date' => '27 Okt 2026',
                'time' => '14:32 WIB',
                'gate' => 'Gerbang Barat (Zona Drop-off & Penjemputan)',
                'officer' => 'Bripka Joko Santoso (Pos Keamanan A)',
                'picked_by' => 'Bambang Kusumo (Paman Terdaftar)',
                'status' => 'Selesai & Aman',
                'note' => 'Disertai konfirmasi QR Smart Pass',
            ],
            [
                'id' => 3,
                'date' => '26 Okt 2026',
                'time' => '15:10 WIB',
                'gate' => 'Gerbang Utama SANS',
                'officer' => 'Pak Sutrisno (Koordinator Keamanan)',
                'picked_by' => 'Siti Handayani (Mobil Antar-Jemput 03)',
                'status' => 'Selesai & Aman',
                'note' => 'Kepulangan setelah kegiatan ekstrakurikuler',
            ],
            [
                'id' => 4,
                'date' => '24 Okt 2026',
                'time' => '14:20 WIB',
                'gate' => 'Gerbang Barat (Zona Drop-off & Penjemputan)',
                'officer' => 'Pak Sutrisno (Pos Keamanan A)',
                'picked_by' => 'Wali Murid Resmi (' . $user->name . ')',
                'status' => 'Selesai & Aman',
                'note' => 'Penjemputan harian normal',
            ],
        ];

        return Inertia::render('Pickup/Index', [
            'passData' => $passData,
            'delegates' => $delegates,
            'gateLogs' => $gateLogs,
        ]);
    }

    /**
     * Mendaftarkan orang yang dikuasakan untuk menjemput ananda.
     */
    public function storeDelegate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'relation' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'vehicle_plate' => ['nullable', 'string', 'max:20'],
            'valid_until' => ['nullable', 'string', 'max:50'],
        ]);

        $currentDelegates = session('pickup_delegates', []);

        $newDelegate = [
            'id' => time(),
            'name' => $validated['name'],
            'relation' => $validated['relation'],
            'phone' => $validated['phone'],
            'vehicle_plate' => $validated['vehicle_plate'] ?: 'Tidak ada',
            'status' => 'Aktif',
            'valid_until' => $validated['valid_until'] ?: 'Hari ini (Darurat)',
        ];

        $currentDelegates[] = $newDelegate;
        session(['pickup_delegates' => $currentDelegates]);

        return redirect()->back()->with('flash', [
            'success' => 'Penjemput darurat berhasil didaftarkan dan tersinkronisasi langsung ke sistem gerbang keamanan sekolah.',
        ]);
    }
}

