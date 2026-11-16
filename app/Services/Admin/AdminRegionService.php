<?php

namespace App\Services\Admin;

use App\Models\AuditLog;
use App\Models\Region;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminRegionService
{
    public const PER_PAGE = 10;

    private const STATUSES = ['active', 'inactive'];

    private const HIERARCHIES = ['parent', 'child'];

    /**
     * @return LengthAwarePaginator<int, Region>
     */
    public function paginate(string $search = '', string $status = '', string $hierarchy = ''): LengthAwarePaginator
    {
        return Region::query()
            ->with('parent:id,name,status')
            ->withCount('listings')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when(in_array($hierarchy, self::HIERARCHIES, true), fn ($query) => $hierarchy === 'parent'
                ? $query->whereNull('parent_id')
                : $query->whereNotNull('parent_id'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @return array<int, string>
     */
    public function parentOptions(?Region $except = null): array
    {
        return Region::query()
            ->whereNull('parent_id')
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except->id))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $admin, array $data): Region
    {
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        $this->assertParentIsRoot($parentId);

        try {
            return DB::transaction(function () use ($admin, $data, $parentId): Region {
                $region = Region::create([
                    'parent_id' => $parentId,
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'status' => $data['status'],
                ]);

                $this->audit($admin, 'region.created', $region, null, $this->snapshot($region));

                return $region;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'slug' => 'This slug is already in use by another region.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $admin, Region $region, array $data): Region
    {
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        $this->assertParentChangeAllowed($region, $parentId);

        try {
            return DB::transaction(function () use ($admin, $region, $data, $parentId): Region {
                $old = $this->snapshot($region);

                $region->fill([
                    'parent_id' => $parentId,
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                ]);

                if ($region->isDirty()) {
                    $region->save();

                    $new = $this->snapshot($region);

                    $this->audit(
                        $admin,
                        'region.updated',
                        $region,
                        $this->changed($new, $old),
                        $this->changed($old, $new),
                    );
                }

                return $region;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'slug' => 'This slug is already in use by another region.',
            ]);
        }
    }

    public function activate(User $admin, Region $region): void
    {
        if ($region->status === 'active') {
            throw ValidationException::withMessages([
                'status' => 'This region is already active.',
            ]);
        }

        DB::transaction(function () use ($admin, $region): void {
            $old = ['status' => $region->status];

            $region->status = 'active';
            $region->save();

            $this->audit($admin, 'region.activated', $region, $old, ['status' => 'active']);
        });
    }

    public function deactivate(User $admin, Region $region): void
    {
        if ($region->status === 'inactive') {
            throw ValidationException::withMessages([
                'status' => 'This region is already inactive.',
            ]);
        }

        DB::transaction(function () use ($admin, $region): void {
            $old = ['status' => $region->status];

            $region->status = 'inactive';
            $region->save();

            $this->audit($admin, 'region.deactivated', $region, $old, ['status' => 'inactive']);
        });
    }

    private function assertParentChangeAllowed(Region $region, ?int $parentId): void
    {
        if ($parentId === $region->id) {
            throw ValidationException::withMessages([
                'parent_id' => 'A region cannot be its own parent.',
            ]);
        }

        if ($parentId !== $region->parent_id) {
            if ($region->children()->exists()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A region with sub-regions cannot be moved to another parent.',
                ]);
            }

            if ($region->listings()->exists()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A region used by listings cannot be moved to another parent.',
                ]);
            }
        }

        $this->assertParentIsRoot($parentId);
    }

    private function assertParentIsRoot(?int $parentId): void
    {
        if ($parentId === null) {
            return;
        }

        $parent = Region::find($parentId);

        if ($parent === null) {
            throw ValidationException::withMessages([
                'parent_id' => 'The selected parent region does not exist.',
            ]);
        }

        if ($parent->parent_id !== null) {
            throw ValidationException::withMessages([
                'parent_id' => 'A child region cannot be used as a parent.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Region $region): array
    {
        return [
            'parent_id' => $region->parent_id,
            'name' => $region->name,
            'slug' => $region->slug,
            'status' => $region->status,
        ];
    }

    /**
     * @param  array<string, mixed>  $from
     * @param  array<string, mixed>  $to
     * @return array<string, mixed>
     */
    private function changed(array $from, array $to): array
    {
        $diff = [];

        foreach ($to as $key => $value) {
            if (! array_key_exists($key, $from) || $from[$key] !== $value) {
                $diff[$key] = $value;
            }
        }

        return $diff;
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function audit(User $actor, string $action, Region $target, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'actor_id' => $actor->id,
            'actor_username' => (string) ($actor->username ?? ''),
            'actor_role' => $actor->role,
            'action' => $action,
            'target_type' => Region::class,
            'target_id' => $target->id,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}
