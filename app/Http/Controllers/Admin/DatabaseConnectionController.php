<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UnitDatabaseConnection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DatabaseConnectionController extends Controller
{
    /**
     * Menampilkan daftar koneksi database ekosistem yayasan.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'Akses ditolak: Pengaturan integrasi multi-database hanya dapat dikelola oleh Super Admin Yayasan.');
        }

        // Pastikan koneksi default sudah terinisialisasi
        if (UnitDatabaseConnection::count() === 0) {
            UnitDatabaseConnection::seedDefaults();
        } else {
            UnitDatabaseConnection::ensureRaporDefault();
        }

        $connections = UnitDatabaseConnection::orderBy('id')->get()->map(function ($conn) {
            return [
                'id' => $conn->id,
                'unit_key' => $conn->unit_key,
                'name' => $conn->name,
                'app_url' => $conn->app_url,
                'category' => $conn->category,
                'driver' => $conn->driver,
                'host' => $conn->host,
                'port' => $conn->port,
                'database' => $conn->database,
                'username' => $conn->username,
                'has_password' => ! empty($conn->password),
                'is_active' => $conn->is_active,
                'status' => $conn->status,
                'latency_ms' => $conn->latency_ms,
                'table_count' => $conn->table_count,
                'records_count' => $conn->records_count,
                'last_connected_at' => $conn->last_connected_at?->diffForHumans() ?? 'Belum pernah',
                'last_connected_at_formatted' => $conn->last_connected_at?->format('d M Y H:i:s'),
                'last_error' => $conn->last_error,
            ];
        });

        $totalDatabases = $connections->count();
        $connectedCount = $connections->where('status', 'connected')->count();
        $totalStudents = $connections->sum('records_count');

        return Inertia::render('Admin/DatabaseConnections/Index', [
            'connections' => $connections,
            'summary' => [
                'total_databases' => $totalDatabases,
                'connected_count' => $connectedCount,
                'total_students' => $totalStudents,
                'all_online' => $connectedCount === $totalDatabases && $totalDatabases > 0,
            ],
        ]);
    }

    /**
     * Menguji koneksi spesifik satu database.
     */
    public function test(Request $request, UnitDatabaseConnection $connection): RedirectResponse
    {
        $res = $connection->testConnection();

        if ($res['success']) {
            return back()->with('success', $res['message']);
        }

        return back()->with('error', $res['message']);
    }

    /**
     * Menguji seluruh koneksi database sekaligus.
     */
    public function testAll(Request $request): RedirectResponse
    {
        $connections = UnitDatabaseConnection::where('is_active', true)->get();
        $successCount = 0;
        $failedCount = 0;

        foreach ($connections as $conn) {
            $res = $conn->testConnection();
            if ($res['success']) {
                $successCount++;
            } else {
                $failedCount++;
            }
        }

        if ($failedCount === 0) {
            return back()->with('success', "Seluruh {$successCount} database unit berhasil terhubung dengan normal.");
        }

        return back()->with('warning', "Pemeriksaan selesai: {$successCount} terhubung, {$failedCount} gagal terkoneksi.");
    }

    /**
     * Memperbarui kredensial atau parameter koneksi database unit.
     */
    public function update(Request $request, UnitDatabaseConnection $connection): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'app_url' => 'nullable|url|max:255',
            'host' => 'required|string|max:100',
            'port' => 'required|integer|min:1|max:65535',
            'database' => 'required|string|max:100',
            'username' => 'required|string|max:100',
            'password' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ], [
            'app_url.url' => 'Format URL aplikasi harus valid dan diawali http:// atau https://.',
        ]);

        if (isset($validated['app_url'])) {
            $trimmedUrl = rtrim(trim((string) $validated['app_url']), '/');
            $validated['app_url'] = $trimmedUrl !== '' ? $trimmedUrl : null;
        }

        // Jika password tidak diubah (kosong), pertahankan password lama
        if ($request->input('password') === null || $request->input('password') === '') {
            unset($validated['password']);
        }

        $connection->update($validated);

        // Uji koneksi seketika setelah disimpan
        $testResult = $connection->testConnection();

        if ($testResult['success']) {
            return back()->with('success', "Pengaturan koneksi '{$connection->name}' berhasil disimpan dan terhubung ({$testResult['latency']} ms).");
        }

        return back()->with('warning', "Pengaturan '{$connection->name}' tersimpan, namun koneksi gagal: {$testResult['message']}");
    }

    /**
     * Menambahkan koneksi database baru (misal unit SMA baru, Keuangan, dll).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_key' => 'required|string|max:50|unique:unit_database_connections,unit_key',
            'name' => 'required|string|max:100',
            'app_url' => 'nullable|url|max:255',
            'category' => 'required|string|in:unit,academic,service',
            'driver' => 'required|string|max:30',
            'host' => 'required|string|max:100',
            'port' => 'required|integer|min:1|max:65535',
            'database' => 'required|string|max:100',
            'username' => 'required|string|max:100',
            'password' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ], [
            'app_url.url' => 'Format URL aplikasi harus valid dan diawali http:// atau https://.',
        ]);

        if (isset($validated['app_url'])) {
            $trimmedUrl = rtrim(trim((string) $validated['app_url']), '/');
            $validated['app_url'] = $trimmedUrl !== '' ? $trimmedUrl : null;
        }

        $connection = UnitDatabaseConnection::create($validated);
        $testResult = $connection->testConnection();

        return back()->with('success', "Koneksi database baru '{$connection->name}' berhasil ditambahkan.");
    }

    /**
     * Menghapus koneksi database tambahan.
     */
    public function destroy(Request $request, UnitDatabaseConnection $connection): RedirectResponse
    {
        $name = $connection->name;
        $connection->delete();

        return back()->with('success', "Koneksi database '{$name}' telah dihapus.");
    }
}
