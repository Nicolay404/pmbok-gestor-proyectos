<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use DomainException;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Lógica de negocio de gestión de usuarios (exclusiva del Superadmin) con auditoría obligatoria.
 */
class UserManagementService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{search?: string|null, role?: string|null, status?: string|null}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function list(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = User::query()->orderBy('name');

        if (! empty($filters['search'])) {
            $query->searchTerm((string) $filters['search']);
        }

        if (! empty($filters['role']) && in_array($filters['role'], UserRole::values(), true)) {
            $query->role((string) $filters['role']);
        }

        if (($filters['status'] ?? null) === 'active') {
            $query->where('active', true);
        } elseif (($filters['status'] ?? null) === 'inactive') {
            $query->where('active', false);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array{name: string, email: string, password: string, role: string}  $data
     */
    public function create(array $data, User $actor): User
    {
        $user = User::query()->create([
            'name' => trim($data['name']),
            'email' => User::normalizeEmail($data['email']),
            'password' => $data['password'],
            'role' => UserRole::from($data['role'])->value,
            'active' => true,
        ]);

        $this->auditLogger->record(
            action: 'user.created',
            subjectType: 'user',
            subjectId: (string) $user->getKey(),
            before: null,
            after: $this->snapshot($user),
            actor: $actor,
        );

        return $user;
    }

    /**
     * @param  array{name: string, email: string, role: string}  $data
     */
    public function update(User $target, array $data, User $actor): User
    {
        $newRole = UserRole::from($data['role']);

        if (
            $target->isSuperadmin()
            && $target->isActive()
            && $newRole !== UserRole::Superadmin
            && $this->activeSuperadminCount() <= 1
        ) {
            throw new DomainException('No puedes cambiar el rol del único Superadmin activo del sistema.');
        }

        $beforeProfile = [
            'name' => $target->name,
            'email' => $target->email,
        ];
        $beforeRole = $target->role->value;

        $target->name = trim($data['name']);
        $target->email = User::normalizeEmail($data['email']);
        $target->role = $newRole;

        $afterProfile = [
            'name' => $target->name,
            'email' => $target->email,
        ];
        $afterRole = $target->role->value;

        $profileChanged = $beforeProfile !== $afterProfile;
        $roleChanged = $beforeRole !== $afterRole;

        if (! $profileChanged && ! $roleChanged) {
            return $target;
        }

        $target->save();

        if ($profileChanged) {
            $this->auditLogger->record(
                action: 'user.updated',
                subjectType: 'user',
                subjectId: (string) $target->getKey(),
                before: $beforeProfile,
                after: $afterProfile,
                actor: $actor,
            );
        }

        if ($roleChanged) {
            $this->auditLogger->record(
                action: 'user.role_changed',
                subjectType: 'user',
                subjectId: (string) $target->getKey(),
                before: ['role' => $beforeRole],
                after: ['role' => $afterRole],
                actor: $actor,
            );
        }

        return $target;
    }

    public function deactivate(User $target, User $actor): User
    {
        if ((string) $target->getKey() === (string) $actor->getKey()) {
            throw new DomainException('No puedes desactivar tu propia cuenta.');
        }

        if (! $target->isActive()) {
            return $target;
        }

        if ($target->isSuperadmin() && $this->activeSuperadminCount() <= 1) {
            throw new DomainException('Debe permanecer al menos un Superadmin activo en el sistema.');
        }

        $target->active = false;
        $target->save();

        $this->auditLogger->record(
            action: 'user.deactivated',
            subjectType: 'user',
            subjectId: (string) $target->getKey(),
            before: ['active' => true],
            after: ['active' => false],
            actor: $actor,
        );

        return $target;
    }

    public function reactivate(User $target, User $actor): User
    {
        if ($target->isActive()) {
            return $target;
        }

        $target->active = true;
        $target->save();

        $this->auditLogger->record(
            action: 'user.reactivated',
            subjectType: 'user',
            subjectId: (string) $target->getKey(),
            before: ['active' => false],
            after: ['active' => true],
            actor: $actor,
        );

        return $target;
    }

    private function activeSuperadminCount(): int
    {
        return User::query()->superadmins()->active()->count();
    }

    /**
     * @return array{name: string, email: string, role: string, active: bool}
     */
    private function snapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'active' => $user->isActive(),
        ];
    }
}
