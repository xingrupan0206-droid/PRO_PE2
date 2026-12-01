<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Happy: a new account is created with the role patient and a confirmation is shown.
     * Unhappy: an e-mail address that already exists is rejected with a clear message.
     * Unhappy: when the account cannot be saved because of a database error a clear message is shown.
     */
    public function store(RegisterUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            User::create([
                'role_id' => Role::where('name', 'patient')->value('id'),
                'name' => trim(implode(' ', array_filter([
                    $validated['first_name'],
                    $validated['prefix'] ?? null,
                    $validated['last_name'],
                ]))),
                'first_name' => $validated['first_name'],
                'prefix' => $validated['prefix'] ?? null,
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'is_active' => true,
            ]);
        } catch (QueryException $exception) {
            Log::error('Account kon niet worden aangemaakt.', ['exception' => $exception]);

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->with('error', 'Je account kon niet worden aangemaakt door een databasefout. Probeer het opnieuw.');
        }

        return redirect()->route('login')->with('status', 'Je account is succesvol aangemaakt.');
    }
}
