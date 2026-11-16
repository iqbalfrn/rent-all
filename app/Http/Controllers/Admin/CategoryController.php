<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Services\Admin\AdminCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly AdminCategoryService $categories) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Category::class);

        return view('admin.categories.index', [
            'categories' => $this->categories->paginate(
                Str::trim($this->queryString($request, 'search')),
                Str::trim($this->queryString($request, 'status')),
                Str::trim($this->queryString($request, 'hierarchy')),
            ),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Category::class);

        return view('admin.categories.create', [
            'parents' => $this->categories->parentOptions(),
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        Gate::authorize('create', Category::class);

        $category = $this->categories->create($request->user(), $request->validated());

        return redirect()
            ->route('admin.categories.show', $category)
            ->with('success', 'Category created.');
    }

    public function show(Category $category): View
    {
        Gate::authorize('view', $category);

        $category->load(['parent', 'children'])->loadCount('listings');

        return view('admin.categories.show', ['category' => $category]);
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('admin.categories.edit', [
            'category' => $category,
            'parents' => $this->categories->parentOptions($category),
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);

        $this->categories->update($request->user(), $category, $request->validated());

        return redirect()
            ->route('admin.categories.show', $category)
            ->with('success', 'Category updated.');
    }

    public function activate(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('activate', $category);

        $this->categories->activate($request->user(), $category);

        return redirect()
            ->route('admin.categories.show', $category)
            ->with('success', 'Category activated.');
    }

    public function deactivate(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize('deactivate', $category);

        $this->categories->deactivate($request->user(), $category);

        return redirect()
            ->route('admin.categories.show', $category)
            ->with('success', 'Category deactivated.');
    }
}
