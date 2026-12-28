<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(Settings $settings): View
    {
        return view('admin.settings', ['settings' => $settings]);
    }

    public function update(Request $request, Settings $settings, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'booking_expiry_minutes' => ['required', 'integer', 'between:5,1440'],
            'timezone' => ['required', Rule::in(array_keys(Settings::TIMEZONES))],
        ]);

        $changes = $settings->update([
            Settings::BOOKING_EXPIRY => (string) (int) $data['booking_expiry_minutes'],
            Settings::TIMEZONE => $data['timezone'],
        ]);

        if ($changes !== []) {
            $audit->record('settings.updated', 'Mengubah pengaturan sistem', changes: $changes);
        }

        return back()->with('status', 'Pengaturan disimpan.');
    }
}
