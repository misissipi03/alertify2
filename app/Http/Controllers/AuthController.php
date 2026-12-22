<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        return $this->wantsApiResponse($request)
            ? $this->apiLogin($credentials)
            : $this->webLogin($request, $credentials);
    }

    public function logout(Request $request)
    {
        if ($this->wantsApiResponse($request)) {
            $token = $request->user()?->currentAccessToken();

            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            }

            return response()->json(['success' => true, 'message' => 'Logged out successfully!']);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('success', 'Logged out successfully!');
    }

    private function apiLogin(array $credentials)
    {
        // API clients authenticate with a token, so no session is started.
        if (! Auth::guard('web')->once($credentials)) {
            return response()->json(['success' => false, 'message' => 'Invalid credentials'], 401);
        }

        $user = Auth::guard('web')->user();
        $user->tokens()->where('name', 'mobile')->delete();

        return response()->json([
            'success' => true,
            'token' => $user->createToken('mobile')->plainTextToken,
            'user' => $user,
            'message' => 'Logged in successfully!',
        ]);
    }

    private function webLogin(Request $request, array $credentials)
    {
        if (! Auth::guard('web')->attempt($credentials)) {
            return back()->withErrors(['email' => 'Invalid credentials'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return $request->user()->isAdmin()
            ? redirect()->intended(route('admin.dashboard'))->with('success', 'Logged in as Admin!')
            : redirect()->intended(route('home'))->with('success', 'Logged in successfully!');
    }

    private function wantsApiResponse(Request $request): bool
    {
        return $request->is('api/*') || $request->expectsJson();
    }
}
