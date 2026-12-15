<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\Student;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $impersonatedProfile = null;
        $linkedStudents = collect();

        if ($user->isAdmin() && ($impersonatingId = $request->session()->get('impersonating_student_id'))) {
            $candidate = Student::with('parents')->find($impersonatingId);

            if ($candidate && $user->canAccessUnit($candidate->unit)) {
                $parentUser = $candidate->parents->first();

                if ($parentUser) {
                    $impersonatedProfile = [
                        'id' => $parentUser->id,
                        'name' => $parentUser->name,
                        'email' => $parentUser->email,
                        'phone' => $parentUser->phone,
                        'avatar' => $parentUser->avatar,
                        'email_verified_at' => $parentUser->email_verified_at?->toISOString(),
                        'role' => 'parent',
                        'has_account' => true,
                    ];

                    $siblingQuery = $parentUser->students();
                    if (! $user->isSuperAdmin() && $user->unit) {
                        $siblingQuery->where('students.unit', strtolower($user->unit));
                    }

                    $linkedStudents = $siblingQuery->get()
                        ->map(fn ($s) => $this->formatLinkedStudent($s, $candidate->id === $s->id))
                        ->values();
                } else {
                    $impersonatedProfile = [
                        'id' => null,
                        'name' => $candidate->parent_name ?: 'Wali Murid (' . $candidate->name . ')',
                        'email' => $candidate->parent_email,
                        'phone' => $candidate->parent_phone,
                        'email_verified_at' => null,
                        'role' => 'parent',
                        'has_account' => false,
                    ];

                    $linkedStudents = collect([$this->formatLinkedStudent($candidate, true)]);
                }

                return mobile_inertia('settings/Profile', [
                    'mustVerifyEmail' => false,
                    'status' => $request->session()->get('status'),
                    'linkedStudents' => $linkedStudents,
                    'impersonatedProfile' => $impersonatedProfile,
                ]);
            }
        }

        $linkedStudents = $user->students()
            ->get()
            ->map(fn ($s) => $this->formatLinkedStudent($s, $user->active_student_id === $s->id))
            ->values();

        return mobile_inertia('settings/Profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'linkedStudents' => $linkedStudents,
            'impersonatedProfile' => null,
        ]);
    }

    /**
     * Format student record for linked students card.
     *
     * @return array<string, mixed>
     */
    private function formatLinkedStudent(Student $student, bool $isActive): array
    {
        return [
            'id' => $student->id,
            'name' => $student->name,
            'nis' => $student->nis,
            'unit' => strtolower((string) $student->unit),
            'unit_label' => $student->unit_label ?: strtoupper((string) $student->unit),
            'classroom' => $student->classroom,
            'academic_year' => $student->academic_year,
            'is_active' => $isActive,
        ];
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        if ($request->user()->isAdmin() && $request->session()->has('impersonating_student_id')) {
            return to_route('profile.edit')->with('error', 'Mode impersonasi bersifat pratinjau. Perubahan akun tidak dapat dilakukan saat impersonasi.');
        }

        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return to_route('profile.edit')->with('success', 'Profil akun berhasil diperbarui.');
    }

    /**
     * Upload or replace user profile avatar (supports direct parent or impersonated parent account).
     */
    public function updateAvatar(Request $request): RedirectResponse
    {
        $targetUser = $this->resolveTargetUserForAvatar($request);
        if (! $targetUser) {
            return to_route('profile.edit')->with('error', 'Siswa ini belum memiliki akun wali murid yang terhubung.');
        }

        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $file = $request->file('avatar');
        $ext = strtolower((string) $file->extension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $this->deleteLocalAvatarFile($targetUser->avatar);

        $filename = 'avatar_' . $targetUser->id . '_' . time() . '.' . $ext;
        $path = $file->storeAs('avatars', $filename, 'public');

        $targetUser->avatar = '/storage/' . $path;
        $targetUser->save();

        return to_route('profile.edit')->with('success', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Remove user profile avatar.
     */
    public function destroyAvatar(Request $request): RedirectResponse
    {
        $targetUser = $this->resolveTargetUserForAvatar($request);
        if (! $targetUser) {
            return to_route('profile.edit')->with('error', 'Siswa ini belum memiliki akun wali murid yang terhubung.');
        }

        $this->deleteLocalAvatarFile($targetUser->avatar);
        $targetUser->avatar = null;
        $targetUser->save();

        return to_route('profile.edit')->with('success', 'Foto profil dihapus.');
    }

    private function resolveTargetUserForAvatar(Request $request): ?\App\Models\User
    {
        $user = $request->user();

        if ($user->isAdmin() && ($impersonatingId = $request->session()->get('impersonating_student_id'))) {
            $candidate = Student::with('parents')->find($impersonatingId);
            if ($candidate && $user->canAccessUnit($candidate->unit)) {
                return $candidate->parents->first();
            }

            return null;
        }

        return $user;
    }

    private function deleteLocalAvatarFile(?string $avatarUrl): void
    {
        if (! $avatarUrl || ! str_starts_with($avatarUrl, '/storage/avatars/')) {
            return;
        }

        $rel = ltrim(substr($avatarUrl, strlen('/storage/')), '/');
        if ($rel !== '' && Storage::disk('public')->exists($rel)) {
            Storage::disk('public')->delete($rel);
        }
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
