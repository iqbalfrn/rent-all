<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Region;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PublicCatalogService
{
    public const PER_PAGE = 12;

    public const SORTS = [
        'newest' => 'Newest first',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ];

    /**
     * Single public eligibility boundary: published listings owned by active
     * owners, under effectively active categories and regions.
     *
     * @return Builder<Listing>
     */
    public function query(): Builder
    {
        return Listing::query()
            ->where('status', 'published')
            ->whereHas('owner', fn (Builder $owner): Builder => $owner
                ->where('role', 'owner')
                ->where('status', 'active'))
            ->whereHas('category', fn (Builder $category): Builder => $this->whereEffectivelyActive($category))
            ->whereHas('region', fn (Builder $region): Builder => $this->whereEffectivelyActive($region));
    }

    /**
     * @param  array{search?: string, category?: int, region?: int, sort?: string}  $filters
     * @return LengthAwarePaginator<int, Listing>
     */
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $search = trim($filters['search'] ?? '');
        $category = (int) ($filters['category'] ?? 0);
        $region = (int) ($filters['region'] ?? 0);
        $sort = $filters['sort'] ?? 'newest';

        $query = $this->query()
            ->with([
                'category:id,name',
                'region:id,name',
                'images:id,listing_id,image_path,sort_order',
                'owner:id,full_name,username,address,whatsapp_number',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('equipment_name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('area_detail', 'like', "%{$search}%");
                });
            })
            ->when($category > 0, fn (Builder $query): Builder => $query->where(fn (Builder $where): Builder => $where
                ->where('category_id', $category)
                ->orWhereIn('category_id', Category::query()->select('id')->where('parent_id', $category))))
            ->when($region > 0, fn (Builder $query): Builder => $query->where(fn (Builder $where): Builder => $where
                ->where('region_id', $region)
                ->orWhereIn('region_id', Region::query()->select('id')->where('parent_id', $region))));

        match ($sort) {
            'price_asc' => $query->orderBy('rental_price'),
            'price_desc' => $query->orderByDesc('rental_price'),
            default => $query->orderByDesc('created_at'),
        };

        return $query->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * @return array{categories: array<int, string>, regions: array<int, string>}
     */
    public function filterOptions(): array
    {
        return [
            'categories' => $this->taxonomyOptions(Category::query()),
            'regions' => $this->taxonomyOptions(Region::query()),
        ];
    }

    /**
     * @return Collection<int, Listing>
     */
    public function featured(int $limit = 6): Collection
    {
        return $this->query()
            ->with([
                'category:id,name',
                'region:id,name',
                'images:id,listing_id,image_path,sort_order',
                'owner:id,full_name,username,address,whatsapp_number',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Root-first grouped taxonomy options for the cascading catalog filters.
     *
     * @return array{categories: array<int, array{id: int, name: string, children: array<int, array{id: int, name: string}>}>, regions: array<int, array{id: int, name: string, children: array<int, array{id: int, name: string}>}>}
     */
    public function filterGroups(): array
    {
        return [
            'categories' => $this->taxonomyGroups(Category::query()),
            'regions' => $this->taxonomyGroups(Region::query()),
        ];
    }

    /**
     * @return Collection<int, Category>
     */
    public function rootCategories(int $limit = 8): Collection
    {
        return Category::query()
            ->whereNull('parent_id')
            ->where('status', 'active')
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'description']);
    }

    public function detail(Listing $listing): Listing
    {
        return $this->query()
            ->whereKey($listing->id)
            ->with([
                'images',
                'category.parent',
                'region.parent',
                'owner:id,full_name,username,address,whatsapp_number,created_at',
            ])
            ->firstOrFail();
    }

    /**
     * @param  Builder<Category|Region>  $query
     * @return Builder<Category|Region>
     */
    private function whereEffectivelyActive(Builder $query): Builder
    {
        return $query
            ->where('status', 'active')
            ->where(fn (Builder $where): Builder => $where
                ->whereNull('parent_id')
                ->orWhereHas('parent', fn (Builder $parent): Builder => $parent->where('status', 'active')));
    }

    /**
     * @param  Builder<Category|Region>  $query
     * @return array<int, string>
     */
    private function taxonomyOptions(Builder $query): array
    {
        return $query
            ->with('parent:id,name,status')
            ->where('status', 'active')
            ->get()
            ->filter(fn (Category|Region $term): bool => $term->isEffectivelyActive())
            ->sortBy(fn (Category|Region $term): string => ($term->parent?->name ?? $term->name)
                .'|'.($term->parent_id === null ? '0' : '1')
                .'|'.$term->name)
            ->mapWithKeys(fn (Category|Region $term): array => [
                $term->id => $term->parent !== null
                    ? $term->parent->name.' — '.$term->name
                    : $term->name,
            ])
            ->all();
    }

    /**
     * @param  Builder<Category|Region>  $query
     * @return array<int, array{id: int, name: string, children: array<int, array{id: int, name: string}>}>
     */
    private function taxonomyGroups(Builder $query): array
    {
        $terms = $query
            ->with('parent:id,name,status')
            ->where('status', 'active')
            ->get()
            ->filter(fn (Category|Region $term): bool => $term->isEffectivelyActive());

        return $terms
            ->whereNull('parent_id')
            ->sortBy('name')
            ->map(fn (Category|Region $root): array => [
                'id' => $root->id,
                'name' => $root->name,
                'children' => $terms
                    ->where('parent_id', $root->id)
                    ->sortBy('name')
                    ->map(fn (Category|Region $child): array => ['id' => $child->id, 'name' => $child->name])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
