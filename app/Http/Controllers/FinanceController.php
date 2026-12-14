<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class FinanceController extends Controller
{
    /**
     * Menampilkan ringkasan tagihan SPP dan riwayat pembayaran resmi tanpa data dummy.
     * Database unit PAUD/SD/SMP belum memiliki tabel billing/SPP sehingga menampilkan status riil kosong.
     */
    public function index(Request $request): Response
    {
        $student = $request->user()?->currentStudent();

        return mobile_inertia('Finance/Index', [
            'isIntegrated' => false,
            'unitName' => $student?->unit_label ?: strtoupper((string) ($student?->unit ?? '')),
            'activeBills' => [],
            'paidHistory' => [],
            'virtualAccounts' => [],
            'summary' => [
                'total_unpaid' => 0,
                'total_unpaid_formatted' => 'Rp 0',
                'unpaid_count' => 0,
                'latest_payment_date' => '-',
            ],
        ]);
    }

    /**
     * Mengunduh kuitansi pembayaran resmi (belum tersedia bila sistem keuangan unit belum terhubung).
     */
    public function downloadReceipt(Request $request, int $billId): RedirectResponse
    {
        return back()->with('info', 'Kuitansi digital belum tersedia karena sistem keuangan unit belum terintegrasi.');
    }
}
