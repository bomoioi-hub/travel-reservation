<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('cari'));
        $role = RoleName::tryFrom((string) $request->string('peran'));
        $status = in_array($request->query('status'), ['aktif', 'nonaktif'], true) ? $request->query('status') : null;

        $users = User::query()
            ->with('role')
            ->when($search !== '', fn (Builder $query) => $query->whereAny(['name', 'email'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($role, fn (Builder $query) => $query->whereRelation('role', 'name', '=', $role->value))
            ->when($status, fn (Builder $query) => $query->where('is_active', $status === 'aktif'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'role', 'status'));
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User, 'profile' => null]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $data = $request->validated();
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role_id' => $this->roleId($data['role']),
                'is_active' => true,
            ]);
            $user->saveProfile($this->profileAttributes($data));
            $this->audit->record('user.created', "Membuat akun {$user->email} sebagai {$user->role->label}", $user);

            return $user;
        });

        return redirect()->route('admin.users.index')->with('status', "Akun {$user->name} dibuat.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user, 'profile' => $user->profile()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user): void {
            $data = $request->validated();
            $before = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role->name];

            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'role_id' => $this->roleId($data['role']),
            ]);

            $passwordChanged = filled($data['password'] ?? null);

            if ($passwordChanged) {
                $user->password = $data['password'];
                $user->setRememberToken(Str::random(60));
            }

            $user->save();
            $user->load('role');
            $user->saveProfile($this->profileAttributes($data));

            $changes = [];

            foreach (['name' => $user->name, 'email' => $user->email, 'role' => $user->role->name] as $field => $value) {
                if ($before[$field] !== $value) {
                    $changes[$field] = ['from' => $before[$field], 'to' => $value];
                }
            }

            $this->audit->record(
                'user.updated',
                "Mengubah akun {$user->email}".($passwordChanged ? ' dan mengganti passwordnya' : ''),
                $user,
                $changes,
            );
        });

        return redirect()->route('admin.users.index')->with('status', "Akun {$user->name} disimpan.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return back()->withErrors(['status' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        $verb = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->audit->record($user->is_active ? 'user.activated' : 'user.deactivated', "Akun {$user->email} {$verb}", $user);

        return back()->with('status', "Akun {$user->name} {$verb}.");
    }

    private function roleId(string $role): int
    {
        return Role::where('name', $role)->firstOrFail()->id;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{phone: ?string, company_name: ?string}
     */
    private function profileAttributes(array $data): array
    {
        return ['phone' => $data['phone'] ?? null, 'company_name' => $data['company_name'] ?? null];
    }
}
