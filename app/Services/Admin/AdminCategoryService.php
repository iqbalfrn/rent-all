<?php

namespace App\Services\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminCategoryService
{
    public const PER_PAGE = 10;

    private const STATUSES = ['active', 'inactive'];

    private const HIERARCHIES = ['parent', 'child'];

    /**
     * @return LengthAwarePaginator<int, Category>
     */
    public function paginate(string $search = '', string $status = '', string $hierarchy = ''): LengthAwarePaginator
    {
        return Category::query()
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
    public function parentOptions(?Category $except = null): array
    {
        return Category::query()
            ->whereNull('parent_id')
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except->id))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $admin, array $data): Category
    {
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        $this->assertParentIsRoot($parentId);

        try {
            return DB::transaction(function () use ($admin, $data, $parentId): Category {
                $category = Category::create([
                    'parent_id' => $parentId,
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'],
                    'icon' => $data['icon'],
                    'status' => $data['status'],
                ]);

                $this->audit($admin, 'category.created', $category, null, $this->snapshot($category));

                return $category;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'slug' => 'This slug is already in use by another category.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $admin, Category $category, array $data): Category
    {
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        $this->assertParentChangeAllowed($category, $parentId);

        try {
            return DB::transaction(function () use ($admin, $category, $data, $parentId): Category {
                $old = $this->snapshot($category);

                $category->fill([
                    'parent_id' => $parentId,
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'],
                    'icon' => $data['icon'],
                ]);

                if ($category->isDirty()) {
                    $category->save();

                    $new = $this->snapshot($category);

                    $this->audit(
                        $admin,
                        'category.updated',
                        $category,
                        $this->changed($new, $old),
                        $this->changed($old, $new),
                    );
                }

                return $category;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'slug' => 'This slug is already in use by another category.',
            ]);
        }
    }

    public function activate(User $admin, Category $category): void
    {
        if ($category->status === 'active') {
            throw ValidationException::withMessages([
                'status' => 'This category is already active.',
            ]);
        }

        DB::transaction(function () use ($admin, $category): void {
            $old = ['status' => $category->status];

            $category->status = 'active';
            $category->save();

            $this->audit($admin, 'category.activated', $category, $old, ['status' => 'active']);
        });
    }

    public function deactivate(User $admin, Category $category): void
    {
        if ($category->status === 'inactive') {
            throw ValidationException::withMessages([
                'status' => 'This category is already inactive.',
            ]);
        }

        DB::transaction(function () use ($admin, $category): void {
            $old = ['status' => $category->status];

            $category->status = 'inactive';
            $category->save();

            $this->audit($admin, 'category.deactivated', $category, $old, ['status' => 'inactive']);
        });
    }

    private function assertParentChangeAllowed(Category $category, ?int $parentId): void
    {
        if ($parentId === $category->id) {
            throw ValidationException::withMessages([
                'parent_id' => 'A category cannot be its own parent.',
            ]);
        }

        if ($parentId !== $category->parent_id) {
            if ($category->children()->exists()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A category with subcategories cannot be moved to another parent.',
                ]);
            }

            if ($category->listings()->exists()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'A category used by listings cannot be moved to another parent.',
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

        $parent = Category::find($parentId);

        if ($parent === null) {
            throw ValidationException::withMessages([
                'parent_id' => 'The selected parent category does not exist.',
            ]);
        }

        if ($parent->parent_id !== null) {
            throw ValidationException::withMessages([
                'parent_id' => 'A child category cannot be used as a parent.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Category $category): array
    {
        return [
            'parent_id' => $category->parent_id,
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'icon' => $category->icon,
            'status' => $category->status,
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
    private function audit(User $actor, string $action, Category $target, ?array $old, ?array $new): void
    {
        AuditLog::create([
            'actor_id' => $actor->id,
            'actor_username' => (string) ($actor->username ?? ''),
            'actor_role' => $actor->role,
            'action' => $action,
            'target_type' => Category::class,
            'target_id' => $target->id,
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}
