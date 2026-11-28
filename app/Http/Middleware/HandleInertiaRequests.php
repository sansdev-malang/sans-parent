<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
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

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'systemSettings' => \App\Models\SystemSetting::getSettings(),
            'schoolUnits' => \App\Models\SchoolUnit::where('is_active', true)->orderBy('order')->get(),
            'auth' => [
                'user' => $user,
                'isSuperAdmin' => $user?->isSuperAdmin() ?? false,
                'isAdmin' => $user?->isAdmin() ?? false,
                'isUnitAdmin' => $user?->isUnitAdmin() ?? false,
                'userUnit' => $user?->unit,
                'students' => $user ? $user->students()->get() : [],
                'activeStudent' => $user ? $user->currentStudent() : null,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
