<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Auth\RegistrationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly RegistrationService $registrationService)
    {
    }

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        try {
            $this->registrationService->register($request->validated());
        } catch (UniqueConstraintViolationException $exception) {
            // A concurrent request won the unique-key race after validation passed.
            $field = str_contains($exception->getMessage(), 'username') ? 'username' : 'email';

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors([$field => __('validation.unique', ['attribute' => $field])]);
        }

        return redirect()->route('login')->with('success', __('Account created. Please log in.'));
    }
}