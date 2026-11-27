<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    /**
     * First-time users go through the setup wizard instead.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasConnectedOctopus() || $user->meters()->doesntExist()) {
            return to_route($user->hasConnectedOctopus() ? 'setup.meters' : 'setup.connect');
        }

        return Inertia::render('settings', [
            'accountNumber' => $user->octopus_account_number,
            'mcpUrl' => url('/mcp'),
            'meters' => $user->meters()->oldest('id')->get()->map(fn ($meter) => [
                'fuel' => $meter->fuel->value,
                'point_number' => $meter->point_number,
                'serial_number' => $meter->serial_number,
                'is_export' => $meter->is_export,
            ]),
        ]);
    }
}
