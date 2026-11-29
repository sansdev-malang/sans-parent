<?php

namespace App\Http\Controllers;

use App\Services\ParentSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ParentLinkChildController extends Controller
{
    /**
     * Menghubungkan anak ke akun wali murid yang sedang aktif.
     */
    public function __invoke(Request $request, ParentSyncService $service): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'identifier' => 'required|string|max:50',
            'verification_key' => 'nullable|string|max:50',
        ]);

        $result = $service->linkChildToParent(
            $user,
            $validated['identifier'],
            $validated['verification_key'] ?? null
        );

        if (! $result['success']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }
}
