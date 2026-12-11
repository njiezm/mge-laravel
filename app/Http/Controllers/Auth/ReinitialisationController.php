<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class ReinitialisationController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.reinitialiser', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [], ['password' => 'nouveau mot de passe']);

        $statut = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'doit_changer_mdp' => false,
                    'remember_token' => Str::random(60),
                ])->save();
                event(new PasswordReset($user));
            }
        );

        return $statut === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('statut', 'Mot de passe réinitialisé : vous pouvez vous connecter.')
            : back()->withInput($request->only('email'))->withErrors(['email' => 'Ce lien est invalide ou a expiré.']);
    }
}
