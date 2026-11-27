<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\AuthCode;
use Laravel\Passport\RefreshToken;

class AccountController extends Controller
{
    /**
     * Delete the account, its Octopus details and meters, and every token an
     * AI assistant was given, so nothing can reach Octopus on the user's behalf.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::guard('web')->logout();

        DB::transaction(function () use ($user) {
            RefreshToken::query()->whereIn('access_token_id', $user->tokens()->select('id'))->delete();
            $user->tokens()->delete();
            AuthCode::query()->where('user_id', $user->getKey())->delete();
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
