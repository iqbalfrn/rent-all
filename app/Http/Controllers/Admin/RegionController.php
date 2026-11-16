<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRegionRequest;
use App\Http\Requests\Admin\UpdateRegionRequest;
use App\Models\Region;
use App\Services\Admin\AdminRegionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegionController extends Controller
{
    public function __construct(private readonly AdminRegionService $regions) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Region::class);

        return view('admin.regions.index', [
            'regions' => $this->regions->paginate(
                Str::trim($this->queryString($request, 'search')),
                Str::trim($this->queryString($request, 'status')),
                Str::trim($this->queryString($request, 'hierarchy')),
            ),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Region::class);

        return view('admin.regions.create', [
            'parents' => $this->regions->parentOptions(),
        ]);
    }

    public function store(StoreRegionRequest $request): RedirectResponse
    {
        Gate::authorize('create', Region::class);

        $region = $this->regions->create($request->user(), $request->validated());

        return redirect()
            ->route('admin.regions.show', $region)
            ->with('success', 'Region created.');
    }

    public function show(Region $region): View
    {
        Gate::authorize('view', $region);

        $region->load(['parent', 'children'])->loadCount('listings');

        return view('admin.regions.show', ['region' => $region]);
    }

    public function edit(Region $region): View
    {
        Gate::authorize('update', $region);

        return view('admin.regions.edit', [
            'region' => $region,
            'parents' => $this->regions->parentOptions($region),
        ]);
    }

    public function update(UpdateRegionRequest $request, Region $region): RedirectResponse
    {
        Gate::authorize('update', $region);

        $this->regions->update($request->user(), $region, $request->validated());

        return redirect()
            ->route('admin.regions.show', $region)
            ->with('success', 'Region updated.');
    }

    public function activate(Request $request, Region $region): RedirectResponse
    {
        Gate::authorize('activate', $region);

        $this->regions->activate($request->user(), $region);

        return redirect()
            ->route('admin.regions.show', $region)
            ->with('success', 'Region activated.');
    }

    public function deactivate(Request $request, Region $region): RedirectResponse
    {
        Gate::authorize('deactivate', $region);

        $this->regions->deactivate($request->user(), $region);

        return redirect()
            ->route('admin.regions.show', $region)
            ->with('success', 'Region deactivated.');
    }
}
