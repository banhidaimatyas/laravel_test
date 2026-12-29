<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    // Regisztrációs űrlap megjelenítése
    public function showRegister()
    {
        return view('auth.register');
    }

    // Új felhasználó mentése, majd automatikus bejelentkeztetése
    public function register(RegisterRequest $request)
    {
        // A jelszót nem kell kézzel hash-elni:
        // a User modell casts() metódusában a 'password' => 'hashed' ezt elvégzi.
        $user = User::create($request->validated());

        Auth::login($user);

        // Új session azonosító (session fixation elleni védelem)
        $request->session()->regenerate();

        return redirect()
            ->route('home')
            ->with('success', 'Sikeres regisztráció! Üdvözöljük, ' . $user->name . '!');
    }

    // Bejelentkezési űrlap megjelenítése
    public function showLogin()
    {
        return view('auth.login');
    }

    // Bejelentkezés: a session "létrehozása"
    public function login(LoginRequest $request)
    {
        $credentials = $request->validated();

        // Auth::attempt() megkeresi a felhasználót e-mail alapján,
        // és ellenőrzi a jelszót a tárolt hash-sel.
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Hibás e-mail cím vagy jelszó.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        // intended(): oda visz vissza, ahová a felhasználó eredetileg menni akart
        // (pl. /events/create), ha nincs ilyen, akkor az események listájára.
        return redirect()
            ->intended(route('home'))
            ->with('success', 'Sikeres bejelentkezés!');
    }

    // Kijelentkezés: a session "törlése"
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();      // session adatainak törlése
        $request->session()->regenerateToken(); // új CSRF token

        return redirect()
            ->route('home')
            ->with('success', 'Sikeresen kijelentkezett.');
    }
}
