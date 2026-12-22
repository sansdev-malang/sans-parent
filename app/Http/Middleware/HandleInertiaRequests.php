<?php

namespace App\Http\Middleware;

use App\Models\HelpdeskContact;
use App\Models\PortalSetting;
use App\Models\SchoolUnit;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;
        $isImpersonating = false;
        $students = [];
        $activeStudent = null;
        $impersonatedParent = null;

        if ($user) {
            if ($isAdmin) {
                $impersonatingStudentId = $request->session()->get('impersonating_student_id');
                if ($impersonatingStudentId) {
                    $candidate = Student::with('parents')->find($impersonatingStudentId);
                    if ($candidate && $user->canAccessUnit($candidate->unit)) {
                        $isImpersonating = true;
                        $activeStudent = $candidate;
                        $parentUser = $candidate->parents->first();

                        if ($parentUser) {
                            $impersonatedParent = [
                                'id' => $parentUser->id,
                                'name' => $parentUser->name,
                                'email' => $parentUser->email,
                                'phone' => $parentUser->phone,
                                'avatar' => $parentUser->avatar,
                            ];

                            $siblingQuery = $parentUser->students();
                            if (! $user->isSuperAdmin() && $user->unit) {
                                $siblingQuery->where('students.unit', strtolower($user->unit));
                            }
                            $students = User::groupEnrollmentsByPerson($siblingQuery->get(), $candidate);
                        }

                        if (empty($students)) {
                            $students = User::groupEnrollmentsByPerson([$candidate], $candidate);
                        }
                    } else {
                        $request->session()->forget('impersonating_student_id');
                    }
                }
            } else {
                $activeStudent = $user->currentStudent();
                $students = $user->groupedStudentsForPortal($activeStudent);
            }
        }

        $activeStudentPayload = null;
        $isAlumni = false;
        if ($activeStudent) {
            $samePerson = $activeStudent->samePersonEnrollments();
            if ($isAdmin && ! $user?->isSuperAdmin() && $user?->unit) {
                $samePerson = $samePerson->filter(fn ($s) => strtolower((string) $s->unit) === strtolower((string) $user->unit));
            }
            $activeStudentPayload = $activeStudent->toArray();
            $activeStudentPayload['enrollments'] = $samePerson->map(fn ($e) => [
                'id' => $e->id,
                'unit' => $e->unit,
                'unit_label' => $e->unit_label ?: strtoupper((string) $e->unit),
                'sub_unit' => $e->sub_unit,
                'nis' => $e->nis,
                'classroom' => $e->classroom,
                'academic_year' => $e->academic_year,
                'status' => $e->status,
                'status_label' => $e->status_label,
                'is_alumni' => $e->is_alumni,
                'graduation_year' => $e->graduation_year,
                'continued_school' => $e->continued_school,
            ])->values()->all();
            $isAlumni = $activeStudent->isAlumni();
        }

        $helpdeskContacts = Schema::hasTable('helpdesk_contacts')
            ? HelpdeskContact::where('is_active', true)->orderBy('order')->orderBy('id')->get()
            : [];

        $portalFeatures = ['canteen' => false];
        $portalMaintenance = false;

        if ($activeStudent && ! empty($activeStudent->unit)) {
            $unitPortal = PortalSetting::getForUnit($activeStudent->unit);
            $portalFeatures = array_merge($unitPortal->resolvedFeatures(), ['canteen' => false]);
            $portalMaintenance = (bool) $unitPortal->is_maintenance;
        }

        $flashSuccess = $request->session()->get('success');
        $flashError = $request->session()->get('error');
        $flashInfo = $request->session()->get('info');
        $flashWarning = $request->session()->get('warning');
        $hasFlash = $flashSuccess || $flashError || $flashInfo || $flashWarning;

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'systemSettings' => SystemSetting::getSettings(),
            'schoolUnits' => SchoolUnit::where('is_active', true)->orderBy('order')->get(),
            'helpdeskContacts' => $helpdeskContacts,
            'auth' => [
                'user' => $user,
                'isSuperAdmin' => $user?->isSuperAdmin() ?? false,
                'isAdmin' => $isAdmin,
                'isUnitAdmin' => $user?->isUnitAdmin() ?? false,
                'userUnit' => $user?->unit,
                'isImpersonating' => $isImpersonating,
                'impersonatedParent' => $impersonatedParent,
                'students' => $students,
                'activeStudent' => $activeStudentPayload,
                'isAlumni' => $isAlumni,
                'portalFeatures' => $portalFeatures,
                'portalMaintenance' => $portalMaintenance,
            ],
            'flash' => [
                'id' => $hasFlash ? uniqid('flash_', true) : null,
                'success' => $flashSuccess,
                'error' => $flashError,
                'info' => $flashInfo,
                'warning' => $flashWarning,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'uiMode' => is_mobile_ui() ? 'mobile' : 'desktop',
            'nativeDevice' => native_ui_device($request),
        ];
    }
}
