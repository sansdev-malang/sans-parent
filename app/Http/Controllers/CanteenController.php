<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CanteenController extends Controller
{
    /**
     * Menampilkan dashboard Kartu Kantin Sehat, saldo saku digital,
     * batas belanja harian, pantauan alergi, dan riwayat transaksi jajan.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();

        $sessionBalance = session('canteen_balance', 78500);
        $sessionLimit = session('canteen_daily_limit', 25000);
        $sessionAllergies = session('canteen_allergies', 'Kacang tanah, udang/seafood, MSG berlebih');

        $nisClean = preg_replace('/\D/', '', $student?->nis ?? '20210401');
        $cardNumber = 'SANS-PAY-' . strtoupper($student?->unit ?? 'SD') . '-' . str_pad($nisClean, 6, '0', STR_PAD_LEFT);

        $cardInfo = [
            'card_number' => $cardNumber,
            'balance' => $sessionBalance,
            'balance_formatted' => 'Rp ' . number_format($sessionBalance, 0, ',', '.'),
            'daily_limit' => $sessionLimit,
            'daily_limit_formatted' => 'Rp ' . number_format($sessionLimit, 0, ',', '.'),
            'today_spent' => 16000,
            'today_spent_formatted' => 'Rp 16.000',
            'status' => 'Aktif & Terlindungi',
            'allergies' => $sessionAllergies,
            'last_used' => 'Hari ini, 09:45 WIB (Istirahat 1)',
        ];

        // Riwayat transaksi jajan sehat
        $sessionTransactions = session('canteen_transactions', []);
        $defaultTransactions = [
            [
                'id' => 1,
                'datetime' => '28 Okt 2026, 09:45 WIB',
                'outlet' => 'Stan Barokah 02 (Makanan Utama Sehat)',
                'items' => 'Nasi Bento Ayam Teriyaki Sehat + Sayur Brokoli',
                'category' => 'Makan Siang Bergizi',
                'amount' => 12000,
                'amount_formatted' => 'Rp 12.000',
                'balance_after' => 'Rp 78.500',
                'status' => 'Selesai',
            ],
            [
                'id' => 2,
                'datetime' => '28 Okt 2026, 09:46 WIB',
                'outlet' => 'Stan Al-Kautsar (Minuman & Buah Alami)',
                'items' => 'Susu Kedelai Murni Tanpa Pemanis Buatan',
                'category' => 'Minuman Sehat',
                'amount' => 4000,
                'amount_formatted' => 'Rp 4.000',
                'balance_after' => 'Rp 90.500',
                'status' => 'Selesai',
            ],
            [
                'id' => 3,
                'datetime' => '27 Okt 2026, 12:15 WIB',
                'outlet' => 'Stan Barokah 02 (Makanan Utama Sehat)',
                'items' => 'Sup Ayam Kampung Sayur Bening + Nasi Merah',
                'category' => 'Makan Siang Bergizi',
                'amount' => 14000,
                'amount_formatted' => 'Rp 14.000',
                'balance_after' => 'Rp 94.500',
                'status' => 'Selesai',
            ],
            [
                'id' => 4,
                'datetime' => '27 Okt 2026, 09:50 WIB',
                'outlet' => 'Stan Al-Kautsar (Minuman & Buah Alami)',
                'items' => 'Potongan Buah Semangka & Pepaya Segar',
                'category' => 'Buah & Serat',
                'amount' => 5000,
                'amount_formatted' => 'Rp 5.000',
                'balance_after' => 'Rp 108.500',
                'status' => 'Selesai',
            ],
            [
                'id' => 5,
                'datetime' => '26 Okt 2026, 12:10 WIB',
                'outlet' => 'Stan Ibu Siti (Kudapan Higienis)',
                'items' => 'Puding Susu Buah Naga & Roti Gandum Cokelat Rendah Gula',
                'category' => 'Kudapan Sehat',
                'amount' => 8000,
                'amount_formatted' => 'Rp 8.000',
                'balance_after' => 'Rp 113.500',
                'status' => 'Selesai',
            ],
        ];

        $transactions = array_merge($sessionTransactions, $defaultTransactions);

        $summary = [
            'month_spent' => 'Rp 185.000',
            'transaction_count' => count($transactions),
            'avg_daily_spent' => 'Rp 14.500',
            'healthy_score' => '96% Menu Terakreditasi Sehat & Bebas Pengawet',
        ];

        return Inertia::render('Canteen/Index', [
            'cardInfo' => $cardInfo,
            'transactions' => $transactions,
            'summary' => $summary,
            'student' => $student,
        ]);
    }

    /**
     * Memperbarui batas belanja harian anak dan pantauan alergi di kantin.
     */
    public function updateLimit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'daily_limit' => ['required', 'integer', 'min:5000', 'max:100000'],
            'allergies' => ['nullable', 'string', 'max:255'],
        ]);

        session([
            'canteen_daily_limit' => $validated['daily_limit'],
            'canteen_allergies' => $validated['allergies'] ?? 'Tidak ada pantangan alergi',
        ]);

        return redirect()->back()->with('flash', [
            'success' => 'Batas belanja harian dan pantauan alergi berhasil diperbarui di sistem kasir kantin sehat.',
        ]);
    }

    /**
     * Top up saldo kartu kantin saku digital (simulasi instant via VA/saldo).
     */
    public function topUp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:500000'],
        ]);

        $currentBalance = session('canteen_balance', 78500);
        $newBalance = $currentBalance + $validated['amount'];
        session(['canteen_balance' => $newBalance]);

        $topUpTransaction = [
            'id' => time(),
            'datetime' => now()->translatedFormat('d M Y, H:i') . ' WIB',
            'outlet' => 'Top Up Saldo Saku Digital (Wali Murid)',
            'items' => 'Isi Ulang Saldo Kartu Kantin via BSI Virtual Account',
            'category' => 'Top Up Saldo',
            'amount' => -$validated['amount'],
            'amount_formatted' => '+Rp ' . number_format($validated['amount'], 0, ',', '.'),
            'balance_after' => 'Rp ' . number_format($newBalance, 0, ',', '.'),
            'status' => 'Berhasil Masuk',
        ];

        $currentTx = session('canteen_transactions', []);
        array_unshift($currentTx, $topUpTransaction);
        session(['canteen_transactions' => $currentTx]);

        return redirect()->back()->with('flash', [
            'success' => 'Saldo kartu kantin ananda berhasil ditambahkan sebesar Rp ' . number_format($validated['amount'], 0, ',', '.') . '!',
        ]);
    }
}

