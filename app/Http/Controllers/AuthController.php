<?php

namespace App\Http\Controllers;

use App\Services\Auth\DbUserAuthenticator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(private readonly DbUserAuthenticator $authenticator) {}

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login' => 'required|string',
            'password' => 'required',
        ], [
            'login.required' => 'Kolom username atau email wajib diisi.',
            'password.required' => 'Kolom password wajib diisi.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $result = $this->authenticator->attempt(
            (string) $request->input('login'),
            (string) $request->input('password')
        );

        if (! $result['user']) {
            return back()->withErrors(['login' => $result['error'] ?? 'Login gagal.'])->withInput();
        }

        Auth::login($result['user']);
        $request->session()->regenerate();

        return redirect()->intended('/dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
