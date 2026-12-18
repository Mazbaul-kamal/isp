<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Rules\BdPhone;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $input['phone'] = BdPhone::normalize($input['phone'] ?? null);

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', new BdPhone, Rule::unique('users')->ignore($user->id)],
            'locale' => ['required', Rule::in(config('app.supported_locales'))],
            'theme' => ['required', Rule::in(User::THEMES)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
        ])->validateWithBag('updateProfileInformation');

        $data = [
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'],
            'locale' => $input['locale'],
            'theme' => $input['theme'],
        ];

        if (($input['avatar'] ?? null) instanceof UploadedFile) {
            $data['avatar_path'] = $input['avatar']->store('avatars', 'public');
        }

        $user->forceFill($data)->save();
    }
}
