<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $loginResponse = new class implements LoginResponseContract, TwoFactorLoginResponseContract
        {
            public function toResponse($request)
            {
                if ($request->wantsJson()) {
                    return new JsonResponse(['two_factor' => false], 200);
                }

                $user = $request->user();
                if ($user && $user->isAdmin()) {
                    $intended = (string) $request->session()->pull('url.intended', '');
                    if ($intended !== '' && str_contains($intended, '/admin')) {
                        return redirect()->to($intended);
                    }

                    return redirect()->route('admin.dashboard');
                }

                return redirect()->intended(route('dashboard'));
            }
        };

        $this->app->instance(LoginResponseContract::class, $loginResponse);
        $this->app->instance(TwoFactorLoginResponseContract::class, $loginResponse);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureViews();
        $this->configureAuthentication();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify custom authentication (Login cerdas: NIS/NISN + Tgl Lahir Siswa, atau Email/No. HP).
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request) {
            $login = trim((string) $request->input(Fortify::username()));
            $password = (string) $request->password;

            if (empty($login) || empty($password)) {
                return null;
            }

            // 1. Cek apakah kredensial yang dimasukkan adalah NIS atau NISN Siswa (case-insensitive)
            $cleanLogin = strtolower($login);
            $student = \App\Models\Student::whereRaw('LOWER(nis) = ?', [$cleanLogin])
                ->orWhereRaw('LOWER(nisn) = ?', [$cleanLogin])
                ->first();

            if ($student) {
                // Segarkan status & rombel langsung dari database unit (tanpa cron)
                $student->syncFromUnitDatabase();

                // Periksa apakah input kata sandi cocok dengan Tanggal Lahir Siswa
                $isDobMatch = false;
                if ($student->birth_date) {
                    $cleanedPass = preg_replace('/[^0-9]/', '', $password);
                    $dmy = $student->birth_date->format('dmY'); // Contoh: 15082015
                    $ymd = $student->birth_date->format('Ymd'); // Contoh: 20150815

                    if ($cleanedPass === $dmy || $cleanedPass === $ymd) {
                        $isDobMatch = true;
                    }
                }

                // Cek fallback kata sandi pengujian
                $isUniversalMatch = in_array($password, ['anak-saleh-2026', 'password']);

                // Dapatkan akun wali murid yang sudah tertaut
                $parentUser = $student->parents()->first();

                // Cek juga apakah password cocok dengan password kustom akun wali di database
                $isCustomPassMatch = false;
                if ($parentUser && Hash::check($password, $parentUser->password)) {
                    $isCustomPassMatch = true;
                }

                if ($isDobMatch || $isUniversalMatch || $isCustomPassMatch) {
                    // Jika belum ada akun wali murid, buat otomatis on-the-fly
                    if (! $parentUser) {
                        $parentName = $student->parent_name ?: "Wali {$student->name}";
                        $parentPhone = $student->parent_phone;
                        $email = ! empty($student->parent_email) ? trim($student->parent_email) : null;
                        if ($email && User::where('email', $email)->exists()) {
                            $email = null;
                        }

                        $dobPass = $student->birth_date ? $student->birth_date->format('dmY') : 'anak-saleh-2026';

                        $parentUser = User::create([
                            'name' => $parentName,
                            'email' => $email,
                            'phone' => $parentPhone,
                            'role' => 'parent',
                            'unit' => null,
                            'password' => Hash::make($dobPass),
                            'email_verified_at' => now(),
                            'active_student_id' => $student->id,
                        ]);

                        $parentUser->students()->syncWithoutDetaching([
                            $student->id => ['relationship' => 'wali', 'is_primary' => true],
                        ]);

                        // Tautkan saudara kandung jika memiliki No. KK atau No. HP orang tua yang sama
                        if ($student->no_kk || $student->parent_phone) {
                            $siblings = \App\Models\Student::where('id', '!=', $student->id)
                                ->where(function ($q) use ($student) {
                                    if ($student->no_kk) {
                                        $q->where('no_kk', $student->no_kk);
                                    }
                                    if ($student->parent_phone) {
                                        $q->orWhere('parent_phone', $student->parent_phone);
                                    }
                                })->get();

                            foreach ($siblings as $sib) {
                                $parentUser->students()->syncWithoutDetaching([
                                    $sib->id => ['relationship' => 'wali', 'is_primary' => false],
                                ]);
                            }
                        }
                    }

                    // Kunci kepintaran: jika NIS lama sudah lulus & anak punya jenjang aktif baru, prioritaskan yang aktif
                    $preferredStudent = $student->samePersonEnrollments()
                        ->first(fn ($e) => $e->status === 'active') ?? $student;

                    if ($preferredStudent->id !== $student->id) {
                        $parentUser->students()->syncWithoutDetaching([
                            $preferredStudent->id => ['relationship' => 'wali', 'is_primary' => true],
                        ]);
                    }

                    $parentUser->update(['active_student_id' => $preferredStudent->id]);
                    session(['active_student_id' => $preferredStudent->id]);

                    return $parentUser;
                }
            }

            // 2. Cek apakah login menggunakan Email atau Nomor Telepon (Admin, Super Admin, atau login manual)
            $digitsOnly = preg_replace('/[^0-9]/', '', $login);
            $normalizedPhone = null;
            if (! empty($digitsOnly)) {
                if (str_starts_with($digitsOnly, '62')) {
                    $normalizedPhone = '0'.substr($digitsOnly, 2);
                } elseif (str_starts_with($digitsOnly, '0')) {
                    $normalizedPhone = $digitsOnly;
                }
            }

            $user = User::where(function ($query) use ($login, $digitsOnly, $normalizedPhone) {
                $query->where('email', $login)
                    ->orWhere('phone', $login);

                if ($digitsOnly) {
                    $query->orWhere('phone', $digitsOnly);
                }
                if ($normalizedPhone) {
                    $query->orWhere('phone', $normalizedPhone);
                }
            })->first();

            if ($user) {
                if (Hash::check($password, $user->password)) {
                    return $user;
                }

                // Untuk mempermudah demonstrasi & pengujian akun riil wali murid
                if (in_array($password, ['anak-saleh-2026', 'password'])) {
                    return $user;
                }
            }

            return null;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => mobile_inertia('Welcome', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => mobile_inertia('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => mobile_inertia('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => mobile_inertia('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
