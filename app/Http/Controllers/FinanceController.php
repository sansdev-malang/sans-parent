<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    /**
     * Menampilkan daftar tagihan SPP dan riwayat pembayaran wali murid.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();

        // Tagihan kontekstual ananda aktif
        $activeBills = match ($student?->unit) {
            'paud' => [
                [
                    'id' => 101,
                    'title' => 'SPP & Pengasuhan Daycare (Oktober 2026)',
                    'category' => 'SPP Bulanan',
                    'amount' => 750000,
                    'amount_formatted' => 'Rp 750.000',
                    'due_date' => '10 November 2026',
                    'status' => 'unpaid',
                    'status_label' => 'Menunggu Pembayaran',
                ],
                [
                    'id' => 102,
                    'title' => 'Media Pembelajaran Sentra Bahan Alam',
                    'category' => 'Uang Kegiatan',
                    'amount' => 150000,
                    'amount_formatted' => 'Rp 150.000',
                    'due_date' => '15 November 2026',
                    'status' => 'unpaid',
                    'status_label' => 'Menunggu Pembayaran',
                ],
            ],
            'smp' => [
                [
                    'id' => 201,
                    'title' => 'SPP & Fasilitas Lab Komputer (Oktober 2026)',
                    'category' => 'SPP Bulanan',
                    'amount' => 950000,
                    'amount_formatted' => 'Rp 950.000',
                    'due_date' => '10 November 2026',
                    'status' => 'unpaid',
                    'status_label' => 'Menunggu Pembayaran',
                ],
                [
                    'id' => 202,
                    'title' => 'Science Camp & Ekspedisi Bromo (Konservasi)',
                    'category' => 'Kegiatan Lapangan',
                    'amount' => 350000,
                    'amount_formatted' => 'Rp 350.000',
                    'due_date' => '20 November 2026',
                    'status' => 'unpaid',
                    'status_label' => 'Menunggu Pembayaran',
                ],
            ],
            default => [ // SD
                [
                    'id' => 301,
                    'title' => 'SPP & Komite Sekolah (Oktober 2026)',
                    'category' => 'SPP Bulanan',
                    'amount' => 850000,
                    'amount_formatted' => 'Rp 850.000',
                    'due_date' => '10 November 2026',
                    'status' => 'unpaid',
                    'status_label' => 'Menunggu Pembayaran',
                ],
                [
                    'id' => 302,
                    'title' => 'Kegiatan Outing Class Pertanian Organik',
                    'category' => 'Kegiatan Tematik',
                    'amount' => 175000,
                    'amount_formatted' => 'Rp 175.000',
                    'due_date' => '05 November 2026',
                    'status' => 'unpaid',
                    'status_label' => 'Menunggu Pembayaran',
                ],
            ],
        };

        // Riwayat tagihan lunas
        $paidHistory = [
            [
                'id' => 401,
                'title' => 'SPP & Komite Sekolah (September 2026)',
                'amount_formatted' => 'Rp 850.000',
                'paid_at' => '08 September 2026, 09:14 WIB',
                'method' => 'BSI Virtual Account',
                'receipt_no' => 'KW-SANS-2026-09412',
            ],
            [
                'id' => 402,
                'title' => 'SPP & Komite Sekolah (Agustus 2026)',
                'amount_formatted' => 'Rp 850.000',
                'paid_at' => '05 Agustus 2026, 14:20 WIB',
                'method' => 'Mandiri Virtual Account',
                'receipt_no' => 'KW-SANS-2026-08109',
            ],
            [
                'id' => 403,
                'title' => 'Paket Buku Tematik & Lembar Portofolio Ganjil',
                'amount_formatted' => 'Rp 420.000',
                'paid_at' => '15 Juli 2026, 10:05 WIB',
                'method' => 'BCA Virtual Account',
                'receipt_no' => 'KW-SANS-2026-07005',
            ],
        ];

        // Virtual Account info unik ananda
        $nisClean = preg_replace('/\D/', '', $student?->nis ?? '20210401');
        $virtualAccounts = [
            [
                'bank' => 'Bank Syariah Indonesia (BSI)',
                'va_number' => '98888' . str_pad($nisClean, 8, '0', STR_PAD_LEFT),
                'account_name' => 'YAYASAN ANAK SALEH - ' . strtoupper($student?->name ?? 'SISWA'),
            ],
            [
                'bank' => 'Bank Mandiri',
                'va_number' => '89022' . str_pad($nisClean, 8, '0', STR_PAD_LEFT),
                'account_name' => 'YAYASAN ANAK SALEH - ' . strtoupper($student?->name ?? 'SISWA'),
            ],
            [
                'bank' => 'Bank Central Asia (BCA)',
                'va_number' => '12300' . str_pad($nisClean, 8, '0', STR_PAD_LEFT),
                'account_name' => 'YAYASAN ANAK SALEH - ' . strtoupper($student?->name ?? 'SISWA'),
            ],
        ];

        $totalUnpaid = array_sum(array_column($activeBills, 'amount'));

        $summary = [
            'total_unpaid' => $totalUnpaid,
            'total_unpaid_formatted' => 'Rp ' . number_format($totalUnpaid, 0, ',', '.'),
            'unpaid_count' => count($activeBills),
            'latest_payment_date' => '08 September 2026',
        ];

        return Inertia::render('Finance/Index', [
            'activeBills' => $activeBills,
            'paidHistory' => $paidHistory,
            'virtualAccounts' => $virtualAccounts,
            'summary' => $summary,
        ]);
    }

    /**
     * Mengunduh file kuitansi pembayaran resmi.
     */
    public function downloadReceipt(Request $request, int $billId): StreamedResponse
    {
        $filename = "Kuitansi_Pembayaran_SANS_{$billId}.pdf";
        $pdfContent = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/MediaBox[0 0 612 792]/Parent 2 0 R/Resources<<>>>>endobj\nxref\n0 4\n0000000000 65535 f\n0000000009 00000 n\n0000000052 00000 n\n0000000101 00000 n\ntrailer<</Size 4/Root 1 0 R>>\nstartxref\n178\n%%EOF\n";

        return response()->streamDownload(function () use ($pdfContent) {
            echo $pdfContent;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}

