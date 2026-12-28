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
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:50', 'regex:/^[0-9 \-]+$/'],
            'account_holder' => ['required', 'string', 'max:150'],
        ]);

        $changes = $settings->update([
            Settings::BOOKING_EXPIRY => (string) (int) $data['booking_expiry_minutes'],
            Settings::TIMEZONE => $data['timezone'],
            Settings::BANK_NAME => $data['bank_name'],
            Settings::ACCOUNT_NUMBER => $data['account_number'],
            Settings::ACCOUNT_HOLDER => $data['account_holder'],
        ]);

        if ($changes !== []) {
            $audit->record('settings.updated', 'Mengubah pengaturan sistem', changes: $changes);
        }

        return back()->with('status', 'Pengaturan disimpan.');
    }
}
