<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateProfileRequest;
use App\Services\Owner\OwnerProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly OwnerProfileService $profiles) {}

    public function edit(): View
    {
        return view('owner.profile.edit', ['owner' => auth()->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->profiles->update($request->user(), $request->validated());

        return redirect()->route('owner.profile.edit')->with('success', 'Profile updated.');
    }
}
