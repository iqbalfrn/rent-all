<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\Owner\OwnerDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly OwnerDashboardService $dashboard) {}

    public function index(Request $request): View
    {
        return view('owner.dashboard', $this->dashboard->overview($request->user()));
    }
}
