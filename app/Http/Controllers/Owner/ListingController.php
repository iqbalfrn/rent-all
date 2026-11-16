<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreListingRequest;
use App\Http\Requests\Owner\UpdateListingRequest;
use App\Models\Listing;
use App\Services\Owner\OwnerListingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ListingController extends Controller
{
    public function __construct(private readonly OwnerListingService $listings) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Listing::class);

        $listings = $request->user()->listings()
            ->with('images')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('owner.listings.index', ['listings' => $listings]);
    }

    public function create(): View
    {
        Gate::authorize('create', Listing::class);

        return view('owner.listings.create', $this->listings->formOptions());
    }

    public function store(StoreListingRequest $request): RedirectResponse
    {
        Gate::authorize('create', Listing::class);

        $listing = $this->listings->create(
            $request->user(),
            $request->validated(),
            $request->file('photos', []),
        );

        return redirect()
            ->route('owner.listings.show', $listing)
            ->with('success', 'Listing created.');
    }

    public function show(Listing $listing): View
    {
        Gate::authorize('view', $listing);

        $listing->load(['images', 'category.parent', 'region.parent']);

        return view('owner.listings.show', ['listing' => $listing]);
    }

    public function edit(Listing $listing): View
    {
        Gate::authorize('update', $listing);

        $listing->load('images');

        return view('owner.listings.edit', ['listing' => $listing] + $this->listings->formOptions());
    }

    public function update(UpdateListingRequest $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);

        $this->listings->update(
            $request->user(),
            $listing,
            $request->validated(),
            $request->file('photos', []),
        );

        return redirect()
            ->route('owner.listings.show', $listing)
            ->with('success', 'Listing updated.');
    }

    public function updateAvailability(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('updateAvailability', $listing);

        $data = $request->validate([
            'status' => ['required', Rule::in(['published', 'unavailable'])],
        ]);

        $this->listings->updateAvailability($request->user(), $listing, $data['status']);

        return back()->with('success', 'Availability updated.');
    }

    public function archive(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('archive', $listing);

        $this->listings->archive($request->user(), $listing);

        return redirect()
            ->route('owner.listings.show', $listing)
            ->with('success', 'Listing archived. Archived listings cannot be republished.');
    }

    public function destroy(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('delete', $listing);

        $this->listings->delete($request->user(), $listing);

        return redirect()
            ->route('owner.listings.index')
            ->with('success', 'Listing deleted. Existing rental history was preserved.');
    }
}
