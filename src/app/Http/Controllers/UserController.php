<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UserFilterRequest;
use App\Models\User;
use App\Services\UserManagementService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $service,
    ) {}

    public function index(UserFilterRequest $request): View
    {
        /** @var array{search?: string|null, role?: string|null, status?: string|null} $filters */
        $filters = $request->validated();

        return view('users.index', [
            'users' => $this->service->list($filters),
            'filters' => $filters,
            'roles' => UserRole::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{name: string, email: string, password: string, role: string} $data */
        $data = $request->validated();

        $created = $this->service->create($data, $actor);

        return redirect()
            ->route('users.index')
            ->with('status', "Usuario {$created->name} creado correctamente.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.edit', [
            'managedUser' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        /** @var array{name: string, email: string, role: string} $data */
        $data = $request->validated();

        try {
            $this->service->update($user, $data, $actor);
        } catch (DomainException $exception) {
            return back()
                ->withInput()
                ->withErrors(['role' => $exception->getMessage()]);
        }

        return redirect()
            ->route('users.index')
            ->with('status', "Cambios guardados para {$user->name}.");
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('deactivate', $user);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->service->deactivate($user, $actor);
        } catch (DomainException $exception) {
            return redirect()
                ->route('users.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('users.index')
            ->with('status', "Usuario {$user->name} desactivado correctamente.");
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('reactivate', $user);

        /** @var User $actor */
        $actor = $request->user();
        $this->service->reactivate($user, $actor);

        return redirect()
            ->route('users.index')
            ->with('status', "Usuario {$user->name} reactivado correctamente.");
    }
}
