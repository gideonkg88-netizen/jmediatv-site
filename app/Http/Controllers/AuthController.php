<?php

namespace App\Http\Controllers;

use App\Exceptions\ApiException;
use App\Services\Jammo;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private Jammo $jammo) {}

    public function signInForm(Request $request)
    {
        if ($request->query('next') === 'delete-account') {
            $request->session()->put('url.intended', route('delete-account'));
        }
        return view('auth.signin', ['expired' => (bool) session('expired')]);
    }

    public function signIn(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required']);
        try {
            $this->jammo->signIn($data['email'], $data['password']);
        } catch (ApiException $e) {
            return back()->withInput($request->only('email'))->withErrors(['form' => $e->getMessage()]);
        }
        return redirect()->intended(route('home'));
    }

    public function registerForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'email' => 'required|email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8',
        ], ['password.min' => 'Use at least 8 characters for your password.']);
        try {
            $this->jammo->register($data['name'], $data['email'], $data['password'], $data['phone'] ?? null);
        } catch (ApiException $e) {
            return back()->withInput($request->except('password'))->withErrors(['form' => $e->getMessage()]);
        }
        return redirect()->route('home');
    }

    /** Google Identity Services posts its ID token here. */
    public function google(Request $request)
    {
        $data = $request->validate(['credential' => 'required|string']);
        try {
            $this->jammo->signInWithGoogle($data['credential']);
        } catch (ApiException $e) {
            return redirect()->route('signin')->withErrors(['form' => $e->getMessage()]);
        }
        return redirect()->intended(route('home'));
    }

    public function signOut()
    {
        $this->jammo->signOut();
        return redirect()->route('signin');
    }

    public function signOutEverywhere()
    {
        try {
            $this->jammo->signOutEverywhere();
        } catch (ApiException) {
            // Signed out here regardless.
        }
        return redirect()->route('signin');
    }
}
