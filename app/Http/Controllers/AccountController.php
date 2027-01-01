<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'=>'required|string|max:60',
            'email'=>'required|email|max:191|unique:users,email',
            'password'=>'required|string|min:8|max:72|confirmed',
        ]);
        Auth::login(User::create($data));
        $request->session()->regenerate();
        return redirect('/');
    }

    public function login(Request $request)
    {
        if (!Auth::attempt($request->validate(['email'=>'required|email','password'=>'required|string']))) {
            return back()->withErrors(['email'=>'Email atau kata sandi salah.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        return redirect()->intended(auth()->user()->is_admin ? '/admin' : '/');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
