<?php

namespace App\Http\Controllers;

use App\Enums\RoleName;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user(), 'profile' => $request->user()->profile()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $rules = ['name' => ['required', 'string', 'max:255']];

        if ($user->roleName() !== RoleName::Owner) {
            $rules['phone'] = ['required', 'string', 'max:30', 'regex:/^\+?[0-9 \-]{8,}$/'];
        }

        if ($user->roleName() === RoleName::Customer) {
            $rules['address'] = ['nullable', 'string', 'max:500'];
        }

        $data = $request->validate($rules);

        DB::transaction(function () use ($user, $data): void {
            $user->update(['name' => $data['name']]);
            $user->saveProfile(collect($data)->except('name')->all());
        });

        return back()->with('status', 'Profil disimpan.');
    }

    public function updatePassword(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update(['password' => $data['password']]);
        $audit->record('auth.password_changed', 'Mengganti password sendiri', $request->user());

        return back()->with('status', 'Password diganti. Perangkat lain yang memakai akun ini otomatis keluar.');
    }
}
