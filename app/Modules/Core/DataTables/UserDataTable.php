<?php

namespace App\Modules\Core\DataTables;

use App\Models\User;
use App\Support\DataTables\Column;
use App\Support\DataTables\DataTable;
use App\Support\DataTables\Filter;
use App\Support\Format;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/**
 * @extends DataTable<User>
 */
class UserDataTable extends DataTable
{
    public function title(): string
    {
        return __('Staff Users');
    }

    public function query(Request $request): Builder
    {
        $query = User::query()->with('roles:id,name');

        if ($request->input('filters.trashed') === 'only') {
            $query->onlyTrashed();
        }

        return $query;
    }

    public function columns(): array
    {
        $actor = auth()->user();

        return [
            Column::make('name', __('Name'))->searchable()->orderable()
                ->render(fn (User $u): string => '<div class="d-flex align-items-center gap-2">'.Html::avatar($u->avatarUrl(), $u->initials())
                    .'<div><a class="fw-medium text-reset" href="'.e(route('users.edit', $u)).'">'.e($u->name).'</a><div class="small text-body-secondary">'.e($u->email).'</div></div></div>')
                ->exportUsing(fn (User $u): string => $u->name),
            Column::make('email', __('Email'))->searchable()->orderable()->hidden(),
            Column::make('phone', __('Mobile'))->searchable()->orderable()
                ->render(fn (User $u): string => e(Format::digits($u->phone ?? '—')))
                ->exportUsing(fn (User $u): ?string => $u->phone),
            Column::make('roles', __('Role'))->column(null)
                ->searchable(fn (Builder $q, string $s) => $q->whereHas('roles', fn (Builder $r) => $r->where('name', 'like', "%{$s}%")))
                ->render(fn (User $u): string => $u->getRoleNames()->map(fn (string $name): string => '<span class="badge text-bg-light border me-1">'.e(__($name)).'</span>')->implode(''))
                ->exportUsing(fn (User $u): string => $u->getRoleNames()->implode(', ')),
            Column::make('two_factor', __('2FA'))->column(null)
                ->render(fn (User $u): string => $u->hasTwoFactorEnabled()
                    ? '<i class="bi bi-shield-check text-success" title="'.e(__('Enabled')).'"></i>'
                    : '<i class="bi bi-shield text-body-tertiary" title="'.e(__('Off')).'"></i>')
                ->exportUsing(fn (User $u): string => $u->hasTwoFactorEnabled() ? __('Enabled') : __('Off')),
            Column::make('status', __('Status'))->orderable()
                ->render(fn (User $u): string => $u->trashed() ? Html::badge('terminated', __('Deleted')) : Html::badge($u->status))
                ->exportUsing(fn (User $u): string => $u->trashed() ? __('Deleted') : __(ucfirst($u->status))),
            Column::make('last_login_at', __('Last login'))->orderable()
                ->render(fn (User $u): string => $u->last_login_at ? '<span title="'.e(Format::dateTime($u->last_login_at)).'">'.e(Format::ago($u->last_login_at)).'</span>' : '<span class="text-body-tertiary">'.e(__('Never')).'</span>')
                ->exportUsing(fn (User $u): string => $u->last_login_at ? $u->last_login_at->format('Y-m-d H:i') : ''),
            Column::make('actions', '')->column(null)->notExportable()->class('text-end')
                ->render(fn (User $u): string => Html::actions($this->actionsFor($u, $actor))),
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private function actionsFor(User $user, mixed $actor): array
    {
        if (! $actor instanceof User) {
            return [];
        }

        if ($user->trashed()) {
            return $actor->can('restore', $user)
                ? [['label' => __('Restore'), 'icon' => 'arrow-counterclockwise', 'url' => route('users.restore', $user->id), 'method' => 'patch']]
                : [];
        }

        $items = [];

        if ($actor->can('update', $user)) {
            $items[] = ['label' => __('Edit'), 'icon' => 'pencil', 'url' => route('users.edit', $user)];

            if (! $actor->is($user)) {
                $items[] = $user->isActive()
                    ? ['label' => __('Deactivate'), 'icon' => 'pause-circle', 'url' => route('users.status', $user), 'method' => 'patch', 'confirm' => __('Deactivate :name? They will be signed out.', ['name' => $user->name])]
                    : ['label' => __('Activate'), 'icon' => 'play-circle', 'url' => route('users.status', $user), 'method' => 'patch'];
            }

            if ($user->hasTwoFactorEnabled()) {
                $items[] = ['label' => __('Reset 2FA'), 'icon' => 'shield-x', 'url' => route('users.reset-2fa', $user), 'method' => 'patch', 'confirm' => __('Turn off two-factor authentication for :name?', ['name' => $user->name])];
            }
        }

        if ($actor->can('delete', $user)) {
            $items[] = ['label' => __('Delete'), 'icon' => 'trash', 'class' => 'text-danger', 'url' => route('users.destroy', $user), 'method' => 'delete', 'confirm' => __('Delete :name? You can restore them later.', ['name' => $user->name])];
        }

        return $items;
    }

    public function filters(): array
    {
        return [
            Filter::select('role', __('Role'), Role::query()->orderBy('name')->pluck('name', 'name')->map(fn (string $n): string => __($n))->all())
                ->using(fn (Builder $q, mixed $v) => $q->whereHas('roles', fn (Builder $r) => $r->where('name', $v))),
            Filter::select('status', __('Status'), [User::STATUS_ACTIVE => __('Active'), User::STATUS_INACTIVE => __('Inactive')]),
            Filter::select('trashed', __('Show'), ['only' => __('Deleted users')])
                ->using(fn (Builder $q, mixed $v) => null),
        ];
    }

    public function bulkActions(): array
    {
        $actor = auth()->user();

        if (! $actor instanceof User || ! $actor->can('users.update')) {
            return [];
        }

        return [
            'activate' => ['label' => __('Activate'), 'url' => route('users.bulk'), 'confirm' => __('Activate the selected users?')],
            'deactivate' => ['label' => __('Deactivate'), 'url' => route('users.bulk'), 'confirm' => __('Deactivate the selected users? They will be signed out.'), 'class' => 'text-danger'],
        ];
    }

    public function defaultOrder(): array
    {
        return ['name', 'asc'];
    }
}
