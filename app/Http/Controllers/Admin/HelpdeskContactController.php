<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HelpdeskContact;
use App\Models\PortalSetting;
use App\Models\SchoolUnit;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HelpdeskContactController extends Controller
{
    /**
     * Menampilkan halaman CRUD Kontak Helpdesk & Nomor Layanan Sekolah.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isSuperAdmin = $user->isSuperAdmin();
        $userUnit = strtolower((string) $user->unit);

        $contactsQuery = HelpdeskContact::query()
            ->orderBy('order')
            ->orderBy('id');

        if (! $isSuperAdmin) {
            $contactsQuery->where('unit', $userUnit);
        } elseif ($request->filled('unit') && $request->input('unit') !== 'all_filter') {
            $contactsQuery->where('unit', strtolower((string) $request->input('unit')));
        }

        $contacts = $contactsQuery->get();
        $schoolUnits = SchoolUnit::where('is_active', true)->orderBy('order')->get();
        $systemSettings = SystemSetting::getSettings();

        $portalContacts = [];
        $targetUnits = $isSuperAdmin ? ['paud', 'sd', 'smp'] : [$userUnit];
        foreach ($targetUnits as $u) {
            $portal = PortalSetting::getForUnit($u);
            $portalContacts[$u] = [
                'unit' => $u,
                'contact_whatsapp' => $portal->contact_whatsapp,
                'contact_email' => $portal->contact_email,
            ];
        }

        return Inertia::render('Admin/HelpdeskContacts/Index', [
            'isSuperAdmin' => $isSuperAdmin,
            'userUnit' => $userUnit,
            'contacts' => $contacts,
            'schoolUnits' => $schoolUnits,
            'primaryHelpdesk' => [
                'helpdesk_whatsapp' => $systemSettings->helpdesk_whatsapp,
                'helpdesk_hours' => $systemSettings->helpdesk_hours,
                'foundation_phone' => $systemSettings->foundation_phone,
                'foundation_email' => $systemSettings->foundation_email,
            ],
            'portalContacts' => $portalContacts,
            'unitFilter' => $request->input('unit', 'all_filter'),
        ]);
    }

    /**
     * Memperbarui nomor Helpdesk utama Login/Pusat dan kontak unit.
     */
    public function updatePrimary(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isSuperAdmin()) {
            $validated = $request->validate([
                'helpdesk_whatsapp' => 'nullable|string|max:30',
                'helpdesk_hours' => 'nullable|string|max:120',
                'foundation_phone' => 'nullable|string|max:50',
                'foundation_email' => 'nullable|email|max:100',
                'unit_contacts' => 'nullable|array',
                'unit_contacts.*.contact_whatsapp' => 'nullable|string|max:30',
                'unit_contacts.*.contact_email' => 'nullable|email|max:100',
            ]);

            $system = SystemSetting::getSettings();
            $system->update([
                'helpdesk_whatsapp' => $validated['helpdesk_whatsapp'] ?? null,
                'helpdesk_hours' => $validated['helpdesk_hours'] ?? null,
                'foundation_phone' => $validated['foundation_phone'] ?? $system->foundation_phone,
                'foundation_email' => $validated['foundation_email'] ?? $system->foundation_email,
            ]);

            foreach ($validated['unit_contacts'] ?? [] as $unitKey => $item) {
                $unitSlug = strtolower((string) $unitKey);
                if (! in_array($unitSlug, ['paud', 'sd', 'smp'], true)) {
                    continue;
                }
                $portal = PortalSetting::getForUnit($unitSlug);
                $portal->update([
                    'contact_whatsapp' => $item['contact_whatsapp'] ?? null,
                    'contact_email' => $item['contact_email'] ?? null,
                ]);
            }

            return back()->with('success', 'Kontak Helpdesk Pusat & seluruh unit berhasil diperbarui.');
        }

        $unitSlug = strtolower((string) $user->unit);
        $validated = $request->validate([
            'contact_whatsapp' => 'nullable|string|max:30',
            'contact_email' => 'nullable|email|max:100',
        ]);

        $portal = PortalSetting::getForUnit($unitSlug);
        $portal->update([
            'contact_whatsapp' => $validated['contact_whatsapp'] ?? null,
            'contact_email' => $validated['contact_email'] ?? null,
        ]);

        return back()->with('success', 'Kontak layanan unit ' . strtoupper($unitSlug) . ' berhasil diperbarui.');
    }

    /**
     * Menambahkan nomor layanan / helpdesk baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isSuperAdmin = $user->isSuperAdmin();

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'category' => ['required', Rule::in(['helpdesk', 'tata_usaha', 'keuangan', 'penjemputan', 'kantin', 'lainnya'])],
            'unit' => ['required', Rule::in(['all', 'paud', 'sd', 'smp'])],
            'whatsapp' => 'required|string|max:30',
            'service_hours' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:255',
            'show_on_login' => 'boolean',
            'is_active' => 'boolean',
            'order' => 'nullable|integer|min:0|max:999',
        ]);

        if (! $isSuperAdmin) {
            $validated['unit'] = strtolower((string) $user->unit);
            $validated['show_on_login'] = false;
        }

        $validated['order'] = $validated['order'] ?? 0;

        HelpdeskContact::create($validated);

        return back()->with('success', "Kontak layanan \"{$validated['name']}\" berhasil ditambahkan.");
    }

    /**
     * Memperbarui nomor layanan / helpdesk.
     */
    public function update(Request $request, HelpdeskContact $helpdeskContact): RedirectResponse
    {
        $user = $request->user();
        $isSuperAdmin = $user->isSuperAdmin();

        if (! $isSuperAdmin && ! $user->canAccessUnit($helpdeskContact->unit)) {
            abort(403, 'Akses ditolak: Anda tidak berwenang mengubah kontak unit ini.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'category' => ['required', Rule::in(['helpdesk', 'tata_usaha', 'keuangan', 'penjemputan', 'kantin', 'lainnya'])],
            'unit' => ['required', Rule::in(['all', 'paud', 'sd', 'smp'])],
            'whatsapp' => 'required|string|max:30',
            'service_hours' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:255',
            'show_on_login' => 'boolean',
            'is_active' => 'boolean',
            'order' => 'nullable|integer|min:0|max:999',
        ]);

        if (! $isSuperAdmin) {
            $validated['unit'] = strtolower((string) $user->unit);
            $validated['show_on_login'] = $helpdeskContact->show_on_login;
        }

        $validated['order'] = $validated['order'] ?? 0;

        $helpdeskContact->update($validated);

        return back()->with('success', "Kontak layanan \"{$helpdeskContact->name}\" berhasil diperbarui.");
    }

    /**
     * Menghapus nomor layanan / helpdesk.
     */
    public function destroy(Request $request, HelpdeskContact $helpdeskContact): RedirectResponse
    {
        $user = $request->user();

        if (! $user->isSuperAdmin() && ! $user->canAccessUnit($helpdeskContact->unit)) {
            abort(403, 'Akses ditolak.');
        }

        $name = $helpdeskContact->name;
        $helpdeskContact->delete();

        return back()->with('success', "Kontak layanan \"{$name}\" berhasil dihapus.");
    }
}
