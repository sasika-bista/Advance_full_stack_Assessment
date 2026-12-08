<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Model\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\support\Facades\Password;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required','string', 'max:255'],
            'email'=>['required','string','email','max:255','unique:user'],
            'password' => ['required','confirmed', Password::min(8)],
        ]);

        $user = USer::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'], 
        ]);

        Auth::login($user);

        $request->session()->register();

        return response()->json([
            'message' => 'Registeration Successful.',
            'user' => $user,
        ],201);
    }
}
