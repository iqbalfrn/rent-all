<?php

namespace App\Services\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminUserService
{
    public const PER_PAGE = 10;

    private const ROLES = ['admin', 'owner'];

    private const STATUSES = ['active', 'inactive'];

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(string $search = '', string $role = '', string $status = ''): LengthAwarePaginator
    {
        return User::query()
            ->select(['id', 'username', 'name', 'full_name', 'email', 'role', 'status', 'created_at'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('username', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($role, self::ROLES, true), fn ($query) => $query->where('role', $role))
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }

    public function deactivate(User $admin, User $target, string $reason): void
    {
        $this->ensureOwnerTarget($target);

        if (! $target->isActive()) {
            throw ValidationException::withMessages([
                'status' => 'This owner account is already inactive.',
            ]);
        }

        DB::transaction(function () use ($admin, $target, $reason): void {
            $old = $this->snapshot($target);

            $target->status = 'inactive';
            $target->deactivation_reason = $reason;
            $target->deactivated_at = now();
            $target->remember_token = null;
            $target->save();

            DB::table('sessions')->where('user_id', $target->id)->delete();

            $this->audit($admin, 'user.deactivated', $target, $old, $this->snapshot($target), ['reason' => $reason]);
        });
    }

    public function activate(User $admin, User $target): void
    {
        $this->ensureOwnerTarget($target);

        if ($target->isActive()) {
            throw ValidationException::withMessages([
                'status' => 'This owner account is already active.',
            ]);
        }

        DB::transaction(function () use ($admin, $target): void {
            $old = $this->snapshot($target);

            $target->status = 'active';
            $target->deactivation_reason = null;
            $target->deactivated_at = null;
            $target->save();

            $this->audit($admin, 'user.activated', $target, $old, $this->snapshot($target));
        });
    }

    private function ensureOwnerTarget(User $target): void
    {
        if (! $target->isOwner()) {
            throw ValidationException::withMessages([
                'status' => 'Only owner accounts can be deactivated or reactivated.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(User $target): array
    {
        return [
            'status' => $target->status,
            'deactivation_reason' => $target->deactivation_reason,
            'deactivated_at' => $target->deactivated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @param  array<string, mixed>|null  $metadata
     */
    private function audit(User $actor, string $action, User $target, array $old, array $new, ?array $metadata = null): void
    {
        AuditLog::create([
            'actor_id' => $actor->id,
            'actor_username' => (string) ($actor->username ?? ''),
            'actor_role' => $actor->role,
            'action' => $action,
            'target_type' => User::class,
            'target_id' => $target->id,
            'old_values' => $old,
            'new_values' => $new,
            'metadata' => $metadata,
        ]);
    }
}
