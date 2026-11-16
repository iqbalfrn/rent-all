<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\PublicCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicCatalogController extends Controller
{
    public function __construct(private readonly PublicCatalogService $catalog) {}

    public function index(Request $request): View
    {
        $filters = [
            'search' => trim($this->queryString($request, 'search')),
            'category' => (int) $request->query('category', 0),
            'region' => (int) $request->query('region', 0),
            'sort' => $this->queryString($request, 'sort', 'newest'),
        ];

        $groups = $this->catalog->filterGroups();

        return view('catalog.index', [
            'listings' => $this->catalog->paginate($filters),
            'groups' => $groups,
            'selected' => [
                'category' => $this->selection($groups['categories'], $filters['category']),
                'region' => $this->selection($groups['regions'], $filters['region']),
            ],
            'sorts' => PublicCatalogService::SORTS,
            'current' => $filters,
        ]);
    }

    /**
     * @param  array<int, array{id: int, name: string, children: array<int, array{id: int, name: string}>}>  $groups
     * @return array{root: string, child: string}
     */
    private function selection(array $groups, int $id): array
    {
        foreach ($groups as $group) {
            if ($group['id'] === $id) {
                return ['root' => (string) $id, 'child' => ''];
            }

            foreach ($group['children'] as $child) {
                if ($child['id'] === $id) {
                    return ['root' => (string) $group['id'], 'child' => (string) $id];
                }
            }
        }

        return ['root' => '', 'child' => ''];
    }

    public function show(Listing $listing): View
    {
        return view('catalog.show', [
            'listing' => $this->catalog->detail($listing),
        ]);
    }
}
