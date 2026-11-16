<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SuspendListingRequest;
use App\Models\Listing;
use App\Services\Admin\AdminListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function __construct(private readonly AdminListingService $listings) {}

    public function index(Request $request): View
    {
        Gate::authorize('listings.viewAny');

        $listings = $this->listings->paginate(
            Str::trim($this->queryString($request, 'search')),
            Str::trim($this->queryString($request, 'status')),
            Str::trim($this->queryString($request, 'category')),
            Str::trim($this->queryString($request, 'region')),
        )->withQueryString();

        return view('admin.listings.index', [
            'listings' => $listings,
            'filters' => $this->listings->filterOptions(),
        ]);
    }

    public function show(Listing $listing): View
    {
        Gate::authorize('listings.view', $listing);

        $listing->load([
            'owner',
            'category.parent',
            'region.parent',
            'images',
        ])->loadCount('rentalRecords');

        return view('admin.listings.show', ['listing' => $listing]);
    }

    public function suspend(SuspendListingRequest $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('listings.suspend', $listing);

        $this->listings->suspend($request->user(), $listing, $request->validated());

        return redirect()
            ->route('admin.listings.show', $listing)
            ->with('success', 'Listing suspended.');
    }

    public function restore(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('listings.restore', $listing);

        $this->listings->restore($request->user(), $listing);

        return redirect()
            ->route('admin.listings.show', $listing)
            ->with('success', 'Listing restored.');
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('listings.delete', $listing);

        $this->listings->delete($request->user(), $listing);

        return redirect()
            ->route('admin.listings.index')
            ->with('success', 'Listing permanently deleted.');
    }
}
