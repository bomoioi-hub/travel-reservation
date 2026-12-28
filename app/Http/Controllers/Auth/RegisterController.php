<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Pendaftaran mandiri selalu menghasilkan Customer; akun operator hanya dibuat Owner.
     */
    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->merge(['email' => Str::lower((string) $request->string('email'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 \-]{8,}$/'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role_id' => Role::where('name', RoleName::Customer->value)->firstOrFail()->id,
                'is_active' => true,
            ]);
            $user->saveProfile(['phone' => $data['phone']]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $audit->record('auth.register', 'Mendaftar sebagai customer', $user);

        return redirect()->route('dashboard')->with('status', 'Akun Anda sudah dibuat.');
    }
}
