<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\DataTables\UserDataTable;
use App\Modules\Core\Http\Requests\UserRequest;
use App\Modules\Core\Services\UserService;
use App\Modules\Network\Models\Zone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(Request $request, UserDataTable $table): Response|View
    {
        Gate::authorize('viewAny', User::class);

        return $table->respond($request) ?? view('core.users.index', ['table' => $table]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('core.users.form', ['user' => new User(['status' => User::STATUS_ACTIVE]), 'roles' => $this->assignableRoles(), 'zones' => Zone::treeOptions()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $user = $this->users->create($request->validated());

        return redirect()->route('users.index')->with('success', __(':name has been added.', ['name' => $user->name]));
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('core.users.form', ['user' => $user->load('roles', 'zones'), 'roles' => $this->assignableRoles(), 'zones' => Zone::treeOptions()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        // Nobody can lock themselves out by changing their own roles or status.
        if ($request->user()?->is($user)) {
            unset($data['roles']);
            $data['status'] = $user->status;
        }

        $this->users->update($user, $data);

        return redirect()->route('users.index')->with('success', __('Changes saved.'));
    }

    public function status(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        abort_if($request->user()?->is($user), 403, __('You cannot deactivate your own account.'));

        $status = $user->isActive() ? User::STATUS_INACTIVE : User::STATUS_ACTIVE;
        $this->users->setStatus($user, $status);

        return back()->with('success', $status === User::STATUS_ACTIVE
            ? __(':name is now active.', ['name' => $user->name])
            : __(':name has been deactivated.', ['name' => $user->name]));
    }

    public function resetTwoFactor(User $user): RedirectResponse
    {
        Gate::authorize('update', $user);
        $this->users->resetTwoFactor($user);

        return back()->with('success', __('Two-factor authentication has been turned off for :name.', ['name' => $user->name]));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);
        abort_if($request->user()?->is($user), 403, __('You cannot delete your own account.'));

        $this->users->delete($user);

        return redirect()->route('users.index')->with('success', __(':name has been deleted.', ['name' => $user->name]));
    }

    public function restore(int $id): RedirectResponse
    {
        $user = User::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $user);
        $user->restore();

        return back()->with('success', __(':name has been restored.', ['name' => $user->name]));
    }

    public function bulk(Request $request): RedirectResponse
    {
        Gate::authorize('users.update');

        $data = $request->validate([
            'action' => ['required', Rule::in(['activate', 'deactivate'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $actor = $request->user();
        $count = 0;

        User::query()->whereKey($data['ids'])->whereKeyNot($actor?->id)->get()
            ->each(function (User $user) use ($actor, $data, &$count): void {
                if ($actor?->can('update', $user)) {
                    $this->users->setStatus($user, $data['action'] === 'activate' ? User::STATUS_ACTIVE : User::STATUS_INACTIVE);
                    $count++;
                }
            });

        return back()->with('success', __(':count users updated.', ['count' => num($count)]));
    }

    /**
     * @return Collection<int, string>
     */
    private function assignableRoles(): Collection
    {
        return Role::query()
            ->when(! auth()->user()?->isSuperAdmin(), fn ($q) => $q->where('name', '!=', 'Super Admin'))
            ->orderBy('id')
            ->pluck('name');
    }
}
