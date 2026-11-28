<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PermitController extends Controller
{
    /**
     * Menampilkan daftar riwayat surat izin dan formulir pengajuan izin baru.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $student = $user->currentStudent();

        // Riwayat izin tersimpan di session atau default mock
        $sessionPermits = session('student_permits', []);

        $defaultPermits = match ($student?->unit) {
            'paud' => [
                [
                    'id' => 1,
                    'type' => 'sakit',
                    'type_label' => 'Sakit (Demam & Flu)',
                    'start_date' => '14 Oktober 2026',
                    'end_date' => '15 Oktober 2026',
                    'duration' => '2 Hari',
                    'reason' => 'Ananda mengalami demam tinggi dan flu batuk sejak semalam. Disarankan dokter istirahat di rumah.',
                    'doctor_note' => 'Ada Surat Dokter (Klinik Anak Bunda)',
                    'attachment_url' => '/sample-surat-dokter.pdf',
                    'status' => 'approved',
                    'status_label' => 'Disetujui Walikelas',
                    'teacher_note' => 'Syafakallah ananda Zidna, semoga lekas sehat dan ceria kembali.',
                    'approved_at' => '14 Okt 2026, 07:30 WIB',
                    'approved_by' => 'Ustadzah Nurul Hidayati, S.Pd.',
                ],
            ],
            'smp' => [
                [
                    'id' => 1,
                    'type' => 'lomba',
                    'type_label' => 'Dispensasi Lomba / Olimpiade',
                    'start_date' => '05 Oktober 2026',
                    'end_date' => '06 Oktober 2026',
                    'duration' => '2 Hari',
                    'reason' => 'Mewakili kontingen SMP Anak Saleh dalam Olimpiade Sains Nasional (OSN) Tingkat Kota Malang.',
                    'doctor_note' => 'Surat Tugas Sekolah & Dinas Pendidikan',
                    'attachment_url' => '/sample-surat-tugas.pdf',
                    'status' => 'approved',
                    'status_label' => 'Disetujui Walikelas',
                    'teacher_note' => 'Bismillah, semoga meraih hasil terbaik dan mengharumkan nama sekolah.',
                    'approved_at' => '04 Okt 2026, 13:15 WIB',
                    'approved_by' => 'Ustadz Danang Wicaksono, M.Pd.',
                ],
            ],
            default => [ // SD
                [
                    'id' => 1,
                    'type' => 'sakit',
                    'type_label' => 'Sakit (Radang Tenggorokan)',
                    'start_date' => '20 Oktober 2026',
                    'end_date' => '21 Oktober 2026',
                    'duration' => '2 Hari',
                    'reason' => 'Ananda demam dan radang tenggorokan setelah pemeriksaan di RSIA Puri Bunda Malang.',
                    'doctor_note' => 'Surat Istirahat Dokter No. 412/PB/X/2026',
                    'attachment_url' => '/sample-surat-dokter.pdf',
                    'status' => 'approved',
                    'status_label' => 'Disetujui Walikelas',
                    'teacher_note' => 'Semoga lekas sembuh ananda Anisa. Tugas tematik halaman 42 bisa disusulkan saat masuk.',
                    'approved_at' => '20 Okt 2026, 07:15 WIB',
                    'approved_by' => 'Ustadzah Siti Fatimah, S.Pd.',
                ],
                [
                    'id' => 2,
                    'type' => 'izin',
                    'type_label' => 'Izin Keluarga / Keperluan Penting',
                    'start_date' => '02 September 2026',
                    'end_date' => '02 September 2026',
                    'duration' => '1 Hari',
                    'reason' => 'Menghadiri agenda pernikahan keluarga inti di Surabaya.',
                    'doctor_note' => 'Pemberitahuan Resmi Wali Murid',
                    'attachment_url' => null,
                    'status' => 'approved',
                    'status_label' => 'Disetujui Walikelas',
                    'teacher_note' => 'Izin diterima. Tetap jaga hafalan surat pendeknya selama di perjalanan ya.',
                    'approved_at' => '01 Sep 2026, 19:40 WIB',
                    'approved_by' => 'Ustadzah Siti Fatimah, S.Pd.',
                ],
            ],
        };

        // Gabungkan riwayat session
        $permits = array_merge($sessionPermits, $defaultPermits);

        $summary = [
            'total_permits' => count($permits),
            'approved_count' => count(array_filter($permits, fn ($p) => ($p['status'] ?? '') === 'approved')),
            'pending_count' => count(array_filter($permits, fn ($p) => ($p['status'] ?? '') === 'pending')),
            'homeroom_teacher' => match ($student?->unit) {
                'paud' => 'Ustadzah Nurul Hidayati, S.Pd.',
                'smp' => 'Ustadz Danang Wicaksono, M.Pd.',
                default => 'Ustadzah Siti Fatimah, S.Pd.',
            },
        ];

        return Inertia::render('Permits/Index', [
            'permits' => $permits,
            'summary' => $summary,
            'student' => $student,
        ]);
    }

    /**
     * Menyimpan surat izin digital baru yang diajukan wali murid.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:sakit,izin,lomba'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $student = $request->user()->currentStudent();

        $typeLabels = [
            'sakit' => 'Sakit',
            'izin' => 'Izin Acara / Keluarga',
            'lomba' => 'Dispensasi Lomba / Tugas',
        ];

        // Format tanggal Indonesia sederhana
        $startFormatted = date('d M Y', strtotime($validated['start_date']));
        $endFormatted = date('d M Y', strtotime($validated['end_date']));
        $diffDays = (int) ceil((strtotime($validated['end_date']) - strtotime($validated['start_date'])) / 86400) + 1;

        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $attachmentName = $request->file('attachment')->getClientOriginalName();
        }

        $newPermit = [
            'id' => time(),
            'type' => $validated['type'],
            'type_label' => $typeLabels[$validated['type']] ?? 'Izin',
            'start_date' => $startFormatted,
            'end_date' => $endFormatted,
            'duration' => $diffDays . ' Hari',
            'reason' => $validated['reason'],
            'doctor_note' => $attachmentName ? "Lampiran: {$attachmentName}" : 'Tanpa Lampiran Dokumen',
            'attachment_url' => $attachmentName ? '#' : null,
            'status' => 'pending',
            'status_label' => 'Menunggu Verifikasi Walikelas',
            'teacher_note' => 'Surat telah diterima sistem presensi dan menunggu verifikasi walikelas.',
            'approved_at' => 'Diajukan baru saja (' . now()->format('d M Y, H:i') . ' WIB)',
            'approved_by' => 'Menunggu verifikasi guru kelas',
        ];

        $currentPermits = session('student_permits', []);
        array_unshift($currentPermits, $newPermit);
        session(['student_permits' => $currentPermits]);

        return redirect()->back()->with('flash', [
            'success' => 'Surat izin digital berhasil diajukan! Data telah diteruskan langsung ke walikelas dan sistem presensi sekolah.',
        ]);
    }
}

