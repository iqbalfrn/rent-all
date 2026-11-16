<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\StoreRentalRecordRequest;
use App\Http\Requests\Owner\UpdateRentalRecordRequest;
use App\Models\RentalRecord;
use App\Services\Owner\OwnerRentalRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RentalRecordController extends Controller
{
    public function __construct(private readonly OwnerRentalRecordService $rentals) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', RentalRecord::class);

        $records = $this->rentals->paginate(
            $request->user(),
            Str::trim($this->queryString($request, 'search')),
            $this->queryString($request, 'status'),
        );

        return view('owner.rentals.index', ['records' => $records]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', RentalRecord::class);

        return view('owner.rentals.create', ['listings' => $this->rentals->listingOptions($request->user())]);
    }

    public function store(StoreRentalRecordRequest $request): RedirectResponse
    {
        Gate::authorize('create', RentalRecord::class);

        $record = $this->rentals->create($request->user(), $request->validated());

        return redirect()
            ->route('owner.rentals.show', $record)
            ->with('success', 'Rental record created.');
    }

    public function show(RentalRecord $rentalRecord): View
    {
        Gate::authorize('view', $rentalRecord);

        $rentalRecord->load('listing');

        return view('owner.rentals.show', ['record' => $rentalRecord]);
    }

    public function edit(RentalRecord $rentalRecord): View
    {
        Gate::authorize('update', $rentalRecord);

        $rentalRecord->load('listing');

        return view('owner.rentals.edit', ['record' => $rentalRecord]);
    }

    public function update(UpdateRentalRecordRequest $request, RentalRecord $rentalRecord): RedirectResponse
    {
        Gate::authorize('update', $rentalRecord);

        $this->rentals->update($request->user(), $rentalRecord, $request->validated());

        return redirect()
            ->route('owner.rentals.show', $rentalRecord)
            ->with('success', 'Rental record updated.');
    }

    public function updateStatus(Request $request, RentalRecord $rentalRecord): RedirectResponse
    {
        Gate::authorize('updateStatus', $rentalRecord);

        $data = $request->validate([
            'status' => ['required', Rule::in(['planned', 'ongoing', 'completed', 'cancelled'])],
        ]);

        $this->rentals->updateStatus($request->user(), $rentalRecord, $data['status']);

        return back()->with('success', 'Rental status updated.');
    }

    public function destroy(Request $request, RentalRecord $rentalRecord): RedirectResponse
    {
        Gate::authorize('delete', $rentalRecord);

        $this->rentals->delete($request->user(), $rentalRecord);

        return redirect()
            ->route('owner.rentals.index')
            ->with('success', 'Rental record deleted.');
    }
}
