<?php

namespace App\Modules\Core\Http\Requests;

use App\Models\User;
use App\Rules\BdPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user instanceof User
            ? (bool) $this->user()?->can('update', $user)
            : (bool) $this->user()?->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => BdPhone::normalize($this->input('phone')),
            'email' => mb_strtolower((string) $this->input('email')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $id = $user instanceof User ? $user->id : null;
        $assignable = $this->user()?->isSuperAdmin()
            ? Role::query()->pluck('name')->all()
            : Role::query()->where('name', '!=', 'Super Admin')->pluck('name')->all();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($id)],
            'phone' => ['nullable', new BdPhone, Rule::unique('users')->ignore($id)],
            'password' => [$id ? 'nullable' : 'required', 'confirmed', Password::defaults()],
            'status' => ['required', Rule::in([User::STATUS_ACTIVE, User::STATUS_INACTIVE])],
            'locale' => ['nullable', Rule::in(config('app.supported_locales'))],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::in($assignable)],
            'zones' => ['nullable', 'array'],
            'zones.*' => ['integer', 'exists:zones,id'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('Name'),
            'email' => __('Email'),
            'phone' => __('Mobile number'),
            'password' => __('Password'),
            'roles' => __('Role'),
            'avatar' => __('Photo'),
        ];
    }
}
