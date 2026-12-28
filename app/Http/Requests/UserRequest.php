<?php

namespace App\Http\Requests;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Dipakai Owner untuk membuat dan mengubah pengguna.
 */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('users.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower((string) $this->string('email'))]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isOperator = RoleName::tryFrom((string) $this->string('role'))?->isOperator() ?? false;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->editedUser())],
            'role' => ['required', Rule::enum(RoleName::class), $this->ownRoleIsLocked()],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 \-]{8,}$/'],
            'company_name' => [Rule::requiredIf($isOperator), 'nullable', 'string', 'max:150'],
            'password' => [$this->editedUser() ? 'nullable' : 'required', 'string', 'confirmed', Password::defaults()],
        ];
    }

    private function editedUser(): ?User
    {
        return $this->route('user');
    }

    /**
     * Owner tidak boleh menurunkan perannya sendiri, agar sistem selalu punya Owner.
     */
    private function ownRoleIsLocked(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if ($this->user()->is($this->editedUser()) && $value !== $this->user()->role->name) {
                $fail('Anda tidak dapat mengubah peran akun sendiri.');
            }
        };
    }
}
