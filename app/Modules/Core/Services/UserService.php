<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UserService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'status' => $data['status'] ?? User::STATUS_ACTIVE,
                'locale' => $data['locale'] ?? null,
                'email_verified_at' => now(),
            ]);

            $this->storeAvatar($user, $data['avatar'] ?? null);
            $user->syncRoles($data['roles'] ?? []);
            $user->zones()->sync($data['zones'] ?? []);

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $user->fill([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? $user->status,
                'locale' => $data['locale'] ?? null,
            ]);

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();
            $this->storeAvatar($user, $data['avatar'] ?? null);

            if (array_key_exists('roles', $data)) {
                $before = $user->getRoleNames()->sort()->values()->all();
                $user->syncRoles($data['roles'] ?? []);
                $after = $user->getRoleNames()->sort()->values()->all();

                if ($before !== $after) {
                    activity('users')->performedOn($user)->event('roles_changed')
                        ->withProperties(['old' => $before, 'new' => $after])
                        ->log('Roles changed');
                }

                // The admin user form always sends roles; an empty area list means "all areas".
                $user->zones()->sync($data['zones'] ?? []);
            }

            return $user;
        });
    }

    public function setStatus(User $user, string $status): void
    {
        $user->update(['status' => $status]);

        if ($status === User::STATUS_INACTIVE) {
            // End their sessions and API tokens right away.
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->tokens()->delete();
        }
    }

    public function resetTwoFactor(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        activity('users')->performedOn($user)->event('2fa_reset')->log('Two-factor authentication reset');
    }

    public function delete(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->tokens()->delete();
        $user->delete();
    }

    private function storeAvatar(User $user, mixed $file): void
    {
        if (! $file instanceof UploadedFile) {
            return;
        }

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->forceFill(['avatar_path' => $file->store('avatars', 'public')])->saveQuietly();
    }
}
