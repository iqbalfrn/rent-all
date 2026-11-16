<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RentalRecord;
use App\Services\Admin\AdminRentalRecordService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RentalRecordController extends Controller
{
    public function __construct(private readonly AdminRentalRecordService $rentals) {}

    public function index(Request $request): View
    {
        Gate::authorize('rentals.viewAny');

        $records = $this->rentals->paginate(
            Str::trim($this->queryString($request, 'search')),
            Str::trim($this->queryString($request, 'status')),
            Str::trim($this->queryString($request, 'owner')),
        )->withQueryString();

        return view('admin.rentals.index', [
            'records' => $records,
            'owners' => $this->rentals->ownerOptions(),
        ]);
    }

    public function show(RentalRecord $rentalRecord): View
    {
        Gate::authorize('rentals.view', $rentalRecord);

        return view('admin.rentals.show', [
            'record' => $this->rentals->detail($rentalRecord),
        ]);
    }
}
