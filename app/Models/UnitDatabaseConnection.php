<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use Throwable;

class UnitDatabaseConnection extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit_key',
        'name',
        'app_url',
        'category',
        'driver',
        'host',
        'port',
        'database',
        'username',
        'password',
        'is_active',
        'status',
        'latency_ms',
        'table_count',
        'records_count',
        'last_connected_at',
        'last_error',
    ];

    protected $casts = [
        'port' => 'integer',
        'is_active' => 'boolean',
        'latency_ms' => 'integer',
        'table_count' => 'integer',
        'records_count' => 'integer',
        'last_connected_at' => 'datetime',
    ];

    /**
     * Inisialisasi daftar koneksi default database ekosistem Yayasan Anak Saleh.
     */
    public static function seedDefaults(): void
    {
        $defaultPassword = env('DB_PASSWORD', '331501Gp#mysql');
        $defaultHost = env('DB_HOST', '127.0.0.1');
        $defaultPort = (int) env('DB_PORT', 3306);
        $defaultUser = env('DB_USERNAME', 'root');

        $defaults = [
            [
                'unit_key' => 'sd',
                'name' => 'SIM SD Anak Saleh',
                'category' => 'unit',
                'host' => env('DB_SD_HOST', $defaultHost),
                'port' => (int) env('DB_SD_PORT', $defaultPort),
                'database' => env('DB_SD_DATABASE', 'sans-sd'),
                'username' => env('DB_SD_USERNAME', $defaultUser),
                'password' => env('DB_SD_PASSWORD', $defaultPassword),
            ],
            [
                'unit_key' => 'smp',
                'name' => 'SIM SMP Anak Saleh',
                'category' => 'unit',
                'host' => env('DB_SMP_HOST', $defaultHost),
                'port' => (int) env('DB_SMP_PORT', $defaultPort),
                'database' => env('DB_SMP_DATABASE', 'sans-smp'),
                'username' => env('DB_SMP_USERNAME', $defaultUser),
                'password' => env('DB_SMP_PASSWORD', $defaultPassword),
            ],
            [
                'unit_key' => 'paud',
                'name' => 'SIM PAUD / TK Anak Saleh',
                'category' => 'unit',
                'host' => env('DB_PAUD_HOST', $defaultHost),
                'port' => (int) env('DB_PAUD_PORT', $defaultPort),
                'database' => env('DB_PAUD_DATABASE', 'sans-paud'),
                'username' => env('DB_PAUD_USERNAME', $defaultUser),
                'password' => env('DB_PAUD_PASSWORD', $defaultPassword),
            ],
            [
                'unit_key' => 'rapor',
                'name' => 'SAANS E-Rapor Yayasan',
                'app_url' => rtrim((string) env('SANS_RAPOR_URL', 'https://erapor.sans.sch.id'), '/'),
                'category' => 'academic',
                'host' => env('DB_RAPOR_HOST', $defaultHost),
                'port' => (int) env('DB_RAPOR_PORT', $defaultPort),
                'database' => env('DB_RAPOR_DATABASE', 'sans-rapor'),
                'username' => env('DB_RAPOR_USERNAME', $defaultUser),
                'password' => env('DB_RAPOR_PASSWORD', $defaultPassword),
            ],
        ];

        foreach ($defaults as $item) {
            static::firstOrCreate(
                ['unit_key' => $item['unit_key']],
                [
                    'name' => $item['name'],
                    'app_url' => $item['app_url'] ?? null,
                    'category' => $item['category'],
                    'driver' => 'mysql',
                    'host' => $item['host'],
                    'port' => $item['port'],
                    'database' => $item['database'],
                    'username' => $item['username'],
                    'password' => $item['password'],
                    'is_active' => true,
                    'status' => 'unknown',
                ]
            );
        }
    }

    /**
     * Pastikan entri koneksi database E-Rapor tersedia pada panel integrasi.
     */
    public static function ensureRaporDefault(): void
    {
        $exists = static::whereIn('unit_key', ['rapor', 'erapor'])->exists();
        if ($exists) {
            return;
        }

        static::create([
            'unit_key' => 'rapor',
            'name' => 'SAANS E-Rapor Yayasan',
            'app_url' => rtrim((string) env('SANS_RAPOR_URL', 'https://erapor.sans.sch.id'), '/'),
            'category' => 'academic',
            'driver' => 'mysql',
            'host' => env('DB_RAPOR_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => (int) env('DB_RAPOR_PORT', env('DB_PORT', 3306)),
            'database' => env('DB_RAPOR_DATABASE', 'sans-rapor'),
            'username' => env('DB_RAPOR_USERNAME', env('DB_USERNAME', 'root')),
            'password' => env('DB_RAPOR_PASSWORD', env('DB_PASSWORD', '')),
            'is_active' => true,
            'status' => 'unknown',
        ]);
    }

    /**
     * Resolve base URL aplikasi E-Rapor dari pengaturan Koneksi Database, .env, atau domain aktif.
     */
    public static function resolveRaporAppUrl(?string $requestHost = null): string
    {
        try {
            if (Schema::hasTable('unit_database_connections') && Schema::hasColumn('unit_database_connections', 'app_url')) {
                $conn = static::whereIn('unit_key', ['rapor', 'erapor'])
                    ->where('is_active', true)
                    ->first();
                $dbUrl = rtrim(trim((string) ($conn?->app_url ?? '')), '/');
                if ($dbUrl !== '') {
                    return $dbUrl;
                }
            }
        } catch (Throwable) {
            // Gunakan fallback config/domain jika database belum siap
        }

        $configured = rtrim(trim((string) config('services.rapor.url', '')), '/');
        if ($configured !== '') {
            return $configured;
        }

        if ($requestHost && str_contains(strtolower($requestHost), '.sans.sch.id')) {
            return 'https://erapor.sans.sch.id';
        }

        return 'http://sans-rapor.test';
    }

    /**
     * Terapkan seluruh koneksi unit & akademik aktif ke config runtime Laravel.
     */
    public static function applyAllRuntimeConfigs(): void
    {
        try {
            if (! Schema::hasTable('unit_database_connections')) {
                return;
            }

            $connections = static::where('is_active', true)->get();
            foreach ($connections as $conn) {
                // Jika baris rapor belum berhasil terhubung dan .env mengonfigurasi DB_RAPOR_DATABASE secara eksplisit,
                // pertahankan fallback dari .env agar tidak tertimpa nilai default yang belum diuji.
                if (in_array($conn->unit_key, ['rapor', 'erapor'], true)
                    && $conn->status !== 'connected'
                    && ! empty(env('DB_RAPOR_DATABASE'))) {
                    continue;
                }

                $conn->applyRuntimeConfig();
            }
        } catch (Throwable $e) {
            // Abaikan bila tabel belum tersedia saat instalasi/migrasi awal
        }
    }

    /**
     * Menerapkan konfigurasi database ini ke config runtime Laravel.
     */
    public function applyRuntimeConfig(): void
    {
        $connectionConfig = [
            'driver' => $this->driver ?: 'mysql',
            'host' => $this->host ?: '127.0.0.1',
            'port' => $this->port ?: 3306,
            'database' => $this->database,
            'username' => $this->username ?: 'root',
            'password' => $this->password ?? '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => false,
        ];

        config(["database.connections.{$this->unit_key}" => $connectionConfig]);

        if ($this->unit_key === 'erapor') {
            config(['database.connections.rapor' => $connectionConfig]);
        }

        if (app()->resolved('db')) {
            DB::purge($this->unit_key);
            if ($this->unit_key === 'erapor') {
                DB::purge('rapor');
            }
        }
    }

    /**
     * Menguji koneksi langsung ke server database dan mengukur latensi (ping).
     */
    public function testConnection(): array
    {
        $startTime = microtime(true);

        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->database};charset=utf8mb4";
            $pdo = new PDO($dsn, $this->username, $this->password ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 3,
            ]);

            $latency = (int) round((microtime(true) - $startTime) * 1000);

            // Hitung jumlah tabel
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?");
            $stmt->execute([$this->database]);
            $tableCount = (int) $stmt->fetchColumn();

            // Cek data riil spesifik (misal jumlah siswa jika ada tabel students)
            $recordsCount = 0;
            $hasStudentsStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = 'students'");
            $hasStudentsStmt->execute([$this->database]);
            if ((int) $hasStudentsStmt->fetchColumn() > 0) {
                $countStmt = $pdo->query("SELECT COUNT(*) FROM `students`");
                $recordsCount = (int) $countStmt->fetchColumn();
            }

            $this->update([
                'status' => 'connected',
                'latency_ms' => $latency,
                'table_count' => $tableCount,
                'records_count' => $recordsCount,
                'last_connected_at' => now(),
                'last_error' => null,
            ]);

            $this->applyRuntimeConfig();

            return [
                'success' => true,
                'status' => 'connected',
                'latency' => $latency,
                'table_count' => $tableCount,
                'records_count' => $recordsCount,
                'message' => "Terhubung dengan sukses ke database '{$this->database}' ({$latency} ms, {$tableCount} tabel).",
            ];
        } catch (Throwable $e) {
            $this->update([
                'status' => 'error',
                'last_error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'status' => 'error',
                'message' => "Gagal terhubung ke '{$this->database}': " . $e->getMessage(),
            ];
        }
    }
}
