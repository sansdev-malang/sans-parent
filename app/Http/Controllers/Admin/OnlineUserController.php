<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Response;

class OnlineUserController extends Controller
{
    /**
     * Allowed active time windows in minutes.
     */
    private const ALLOWED_WINDOWS = [5, 15, 30, 60, 1440];

    public function index(Request $request): Response|JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat memantau pengguna online.');

        $window = (int) $request->input('window', 15);
        if (! in_array($window, self::ALLOWED_WINDOWS, true)) {
            $window = 15;
        }

        $roleFilter = (string) $request->input('role', 'all');
        if (! in_array($roleFilter, ['all', 'parent', 'admin', 'super_admin', 'anomalies'], true)) {
            $roleFilter = 'all';
        }

        $search = trim((string) $request->input('search', ''));

        $payload = $this->collectOnlineSessions(
            currentSessionId: $request->session()->getId(),
            windowMinutes: $window,
            roleFilter: $roleFilter,
            search: $search,
        );

        if ($request->boolean('ajax')) {
            return response()->json($payload);
        }

        return mobile_inertia('Admin/OnlineUsers/Index', $payload);
    }

    public function forceLogout(Request $request): RedirectResponse|JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat mengeluarkan sesi pengguna.');

        $validated = $request->validate([
            'session_id' => ['required', 'string', 'max:255'],
        ]);

        $targetSessionId = $validated['session_id'];
        if ($targetSessionId === $request->session()->getId()) {
            $message = 'Anda tidak dapat mengeluarkan sesi login Anda sendiri.';
            if ($request->expectsJson() || $request->boolean('ajax')) {
                return response()->json(['message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $deleted = DB::table('sessions')->where('id', $targetSessionId)->delete();
        $message = $deleted > 0
            ? 'Sesi pengguna berhasil dikeluarkan.'
            : 'Sesi sudah berakhir atau tidak ditemukan.';

        if ($request->expectsJson() || $request->boolean('ajax')) {
            return response()->json([
                'ok' => true,
                'deleted' => $deleted,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Collect active logged-in sessions from `sans-parent` database.
     *
     * @return array<string, mixed>
     */
    public function collectOnlineSessions(
        string $currentSessionId,
        int $windowMinutes = 15,
        string $roleFilter = 'all',
        string $search = '',
    ): array {
        $cutoff = now()->subMinutes($windowMinutes)->getTimestamp();

        $rawSessions = DB::table('sessions')
            ->select(['id', 'user_id', 'ip_address', 'user_agent', 'last_activity'])
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $cutoff)
            ->orderByDesc('last_activity')
            ->get();

        $userIds = $rawSessions->pluck('user_id')->filter()->unique()->values()->all();

        $users = empty($userIds)
            ? collect()
            : User::query()
                ->whereIn('id', $userIds)
                ->get(['id', 'name', 'email', 'role', 'unit', 'phone'])
                ->keyBy('id');

        $studentLinks = empty($userIds)
            ? collect()
            : DB::table('parent_student as ps')
                ->join('students as s', 's.id', '=', 'ps.student_id')
                ->whereIn('ps.user_id', $userIds)
                ->select(['ps.user_id', 's.name as student_name', 's.unit as student_unit', 's.classroom'])
                ->get()
                ->groupBy('user_id');

        // Hitung jumlah IP unik per user_id pada rentang aktif untuk deteksi Multi-IP bersamaan
        $ipCountsByUser = $rawSessions
            ->filter(fn ($row) => ! empty($row->user_id) && ! empty($row->ip_address))
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->pluck('ip_address')->unique()->count());

        $sessions = $rawSessions->map(function ($row) use ($users, $studentLinks, $ipCountsByUser, $currentSessionId) {
            $user = $users->get($row->user_id);
            $parsedUa = $this->parseUserAgent((string) ($row->user_agent ?? ''));

            $rawRole = $user ? strtolower(trim((string) ($user->role ?? ''))) : '';
            $normalizedRole = match (true) {
                $user === null => 'unknown',
                $rawRole === 'super_admin' => 'super_admin',
                $rawRole === 'admin' => 'admin',
                $rawRole === 'parent' || $rawRole === '' => 'parent',
                default => 'unknown',
            };

            $roleLabel = match ($normalizedRole) {
                'super_admin' => 'Super Admin',
                'admin' => 'Admin Unit' . ($user?->unit ? ' (' . strtoupper($user->unit) . ')' : ''),
                'parent' => 'Wali Murid',
                default => $user ? ('Role: ' . ($user->role ?: '-')) : 'Akun Tidak Dikenal',
            };

            $linkedStudents = $studentLinks->get($row->user_id, collect());
            $studentsCount = $linkedStudents->count();
            $studentsPreview = $linkedStudents->take(3)->map(fn ($s) => [
                'name' => $s->student_name,
                'unit' => strtoupper((string) ($s->student_unit ?? '')),
                'classroom' => $s->classroom,
            ])->values()->all();

            $anomalies = [];
            if ($user === null) {
                $anomalies[] = [
                    'code' => 'orphan_user',
                    'label' => 'Akun Tidak Ditemukan',
                    'severity' => 'critical',
                    'reason' => "Sesi merujuk user_id #{$row->user_id} yang tidak ada di tabel users.",
                ];
            } elseif (! in_array($rawRole, ['super_admin', 'admin', 'parent', ''], true)) {
                $anomalies[] = [
                    'code' => 'unknown_role',
                    'label' => 'Role Tidak Dikenal',
                    'severity' => 'critical',
                    'reason' => "Role \"{$user->role}\" bukan role resmi portal sans-parent.",
                ];
            }

            if ($normalizedRole === 'parent' && $studentsCount === 0) {
                $anomalies[] = [
                    'code' => 'unlinked_parent',
                    'label' => 'Wali Tanpa Data Anak',
                    'severity' => 'warning',
                    'reason' => 'Akun wali murid ini tidak terhubung ke data siswa mana pun.',
                ];
            }

            if ($parsedUa['is_bot']) {
                $anomalies[] = [
                    'code' => 'bot_user_agent',
                    'label' => 'User-Agent Bot / Script',
                    'severity' => 'critical',
                    'reason' => 'Terdeteksi akses non-browser: ' . Str::limit((string) ($row->user_agent ?? '-'), 90),
                ];
            }

            $ipCount = (int) ($ipCountsByUser->get($row->user_id) ?? 0);
            if ($ipCount >= 2) {
                $anomalies[] = [
                    'code' => 'multi_ip',
                    'label' => "Multi-IP ({$ipCount} IP)",
                    'severity' => 'warning',
                    'reason' => "Akun ini memiliki sesi aktif bersamaan dari {$ipCount} alamat IP berbeda.",
                ];
            }

            $hasCritical = collect($anomalies)->contains(fn ($a) => $a['severity'] === 'critical');
            $highestSeverity = empty($anomalies) ? null : ($hasCritical ? 'critical' : 'warning');

            $lastActivity = Carbon::createFromTimestamp((int) $row->last_activity, 'Asia/Jakarta');

            return [
                'session_id' => $row->id,
                'user_id' => (int) $row->user_id,
                'name' => $user?->name ?? "Pengguna Tidak Dikenal (#{$row->user_id})",
                'email' => $user?->email ?? null,
                'phone' => $user?->phone ?? null,
                'role' => $normalizedRole,
                'role_label' => $roleLabel,
                'unit' => $user?->unit ? strtoupper($user->unit) : null,
                'students_count' => $studentsCount,
                'students_preview' => $studentsPreview,
                'ip_address' => $row->ip_address ?: '-',
                'user_agent' => (string) ($row->user_agent ?? ''),
                'device_type' => $parsedUa['device_type'],
                'device_label' => $parsedUa['device_label'],
                'os_label' => $parsedUa['os_label'],
                'browser_label' => $parsedUa['browser_label'],
                'last_activity_ts' => (int) $row->last_activity,
                'last_activity_human' => $this->formatRelativeTime((int) $row->last_activity),
                'last_activity_clock' => $lastActivity->format('H:i:s') . ' WIB',
                'is_current_session' => $row->id === $currentSessionId,
                'anomalies' => $anomalies,
                'is_suspicious' => ! empty($anomalies),
                'highest_severity' => $highestSeverity,
            ];
        });

        // Apply search before counting role tabs so tab badges reflect search query
        $searched = $search === ''
            ? $sessions
            : $sessions->filter(function (array $item) use ($search) {
                $needle = mb_strtolower($search);
                $studentNames = collect($item['students_preview'])->pluck('name')->implode(' ');
                $haystack = mb_strtolower(implode(' ', [
                    $item['name'],
                    $item['email'] ?? '',
                    $item['phone'] ?? '',
                    $item['role_label'],
                    $item['ip_address'],
                    $item['device_label'],
                    $item['os_label'],
                    $item['browser_label'],
                    $studentNames,
                ]));

                return str_contains($haystack, $needle);
            });

        $counts = [
            'all' => $searched->count(),
            'parent' => $searched->where('role', 'parent')->count(),
            'admin' => $searched->where('role', 'admin')->count(),
            'super_admin' => $searched->where('role', 'super_admin')->count(),
            'anomalies' => $searched->where('is_suspicious', true)->count(),
        ];

        $filtered = match ($roleFilter) {
            'parent' => $searched->where('role', 'parent'),
            'admin' => $searched->where('role', 'admin'),
            'super_admin' => $searched->where('role', 'super_admin'),
            'anomalies' => $searched->where('is_suspicious', true),
            default => $searched,
        };

        return [
            'sessions' => $filtered->values()->all(),
            'counts' => $counts,
            'filters' => [
                'window' => $windowMinutes,
                'role' => $roleFilter,
                'search' => $search,
            ],
            'refreshedAt' => now('Asia/Jakarta')->format('H:i:s') . ' WIB',
        ];
    }

    /**
     * @return array{device_type: string, device_label: string, os_label: string, browser_label: string, is_bot: bool}
     */
    private function parseUserAgent(string $ua): array
    {
        if ($ua === '') {
            return [
                'device_type' => 'unknown',
                'device_label' => 'Tidak Diketahui',
                'os_label' => '-',
                'browser_label' => '-',
                'is_bot' => false,
            ];
        }

        $isBot = (bool) preg_match('/\b(curl|wget|python|postman|insomnia|httpie|scrapy|bot|spider|crawler|headless|phantom|selenium|playwright|go-http-client|node-fetch|axios)\b/i', $ua);

        $deviceType = 'desktop';
        $deviceLabel = 'Desktop / Laptop';
        if ($isBot) {
            $deviceType = 'bot';
            $deviceLabel = 'Bot / Script';
        } elseif (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobile))/i', $ua)) {
            $deviceType = 'tablet';
            $deviceLabel = 'Tablet';
        } elseif (preg_match('/mobile|iphone|ipod|android.*mobile|blackberry|opera mini|iemobile/i', $ua)) {
            $deviceType = 'mobile';
            $deviceLabel = 'HP / Mobile';
        }

        $os = 'Lainnya';
        if (preg_match('/Windows NT 10\.0/i', $ua)) {
            $os = 'Windows 10/11';
        } elseif (preg_match('/Windows NT/i', $ua)) {
            $os = 'Windows';
        } elseif (preg_match('/Android\s*([\d.]+)?/i', $ua, $m)) {
            $os = 'Android' . (! empty($m[1]) ? ' ' . $m[1] : '');
        } elseif (preg_match('/iPhone|iPad|iPod/i', $ua)) {
            $os = str_contains(strtolower($ua), 'ipad') ? 'iPadOS' : 'iOS (iPhone)';
        } elseif (preg_match('/Mac OS X/i', $ua)) {
            $os = 'macOS';
        } elseif (preg_match('/Linux/i', $ua)) {
            $os = 'Linux';
        }

        $browser = 'Browser';
        if ($isBot) {
            $browser = 'Automated Client';
        } elseif (preg_match('/Edg(?:A|iOS)?\/([\d.]+)/i', $ua, $m)) {
            $browser = 'Edge ' . explode('.', $m[1])[0];
        } elseif (preg_match('/OPR\/([\d.]+)/i', $ua, $m)) {
            $browser = 'Opera ' . explode('.', $m[1])[0];
        } elseif (preg_match('/SamsungBrowser\/([\d.]+)/i', $ua, $m)) {
            $browser = 'Samsung Browser ' . explode('.', $m[1])[0];
        } elseif (preg_match('/Chrome\/([\d.]+)/i', $ua, $m) && ! str_contains($ua, 'Edg')) {
            $browser = 'Chrome ' . explode('.', $m[1])[0];
        } elseif (preg_match('/Firefox\/([\d.]+)/i', $ua, $m)) {
            $browser = 'Firefox ' . explode('.', $m[1])[0];
        } elseif (preg_match('/Version\/([\d.]+).*Safari/i', $ua, $m)) {
            $browser = 'Safari ' . explode('.', $m[1])[0];
        } elseif (preg_match('/Safari/i', $ua)) {
            $browser = 'Safari';
        }

        return [
            'device_type' => $deviceType,
            'device_label' => $deviceLabel,
            'os_label' => $os,
            'browser_label' => $browser,
            'is_bot' => $isBot,
        ];
    }

    private function formatRelativeTime(int $timestamp): string
    {
        $diff = max(0, time() - $timestamp);
        if ($diff < 30) {
            return 'Baru saja';
        }
        if ($diff < 60) {
            return $diff . ' dtk lalu';
        }
        $minutes = (int) floor($diff / 60);
        if ($minutes < 60) {
            return $minutes . ' mnt lalu';
        }
        $hours = (int) floor($minutes / 60);

        return $hours . ' jam lalu';
    }
}
