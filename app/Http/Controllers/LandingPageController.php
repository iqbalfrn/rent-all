<?php

namespace App\Http\Controllers;

use App\Services\PublicCatalogService;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function __construct(private readonly PublicCatalogService $catalog) {}

    public function __invoke(): View
    {
        return view('welcome', [
            'featuredListings' => $this->catalog->featured(),
            'rootCategories' => $this->catalog->rootCategories(),
        ]);
    }
}
