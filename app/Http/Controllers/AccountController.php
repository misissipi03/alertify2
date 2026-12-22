<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function signup(Request $request)
    {
        // Validate form inputs
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:accounts,email',
            'password' => 'required|min:6|confirmed',
        ]);

        // Create a new account
        Account::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password), // Hash the password
            'role' => 'user',  // Default role set to 'user'
        ]);

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Account created successfully! Please log in.']);
        } else {
            return redirect()->route('login')->with('success', 'Account created successfully! Please log in.');
        }
    }
    
}
