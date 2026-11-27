<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Notifications\NewUserSignedUp;
use App\Notifications\WelcomeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create($request->only('name', 'email', 'password'));

        Auth::login($user);

        // After the response, so a slow or failing mail service never holds up sign-up.
        defer(function () use ($user) {
            $user->notify(new WelcomeNotification);

            if (filled($alertEmail = config('app.signup_alert_email'))) {
                Notification::route('mail', $alertEmail)->notify(new NewUserSignedUp($user));
            }
        });

        $request->session()->regenerate();

        return redirect()->intended(route('setup.connect'));
    }
}
