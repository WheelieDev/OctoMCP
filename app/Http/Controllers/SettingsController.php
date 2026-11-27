<?php

namespace App\Http\Controllers;

use App\Enums\Fuel;
use App\Models\Meter;
use App\Rules\NightTime;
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
            'meters' => $user->meters()->oldest('id')->get()->map(fn (Meter $meter) => [
                'id' => $meter->id,
                'fuel' => $meter->fuel->value,
                'point_number' => $meter->point_number,
                'serial_number' => $meter->serial_number,
                'is_export' => $meter->is_export,
                'night_window' => $meter->fuel === Fuel::Electricity && ! $meter->is_export
                    ? ['start' => $meter->nightWindow()->start(), 'end' => $meter->nightWindow()->end(), 'is_default' => $meter->nightWindow()->isDefault]
                    : null,
            ]),
        ]);
    }

    /**
     * Saves an electricity meter's Economy 7 night hours.
     */
    public function updateNightWindow(Request $request, Meter $meter): RedirectResponse
    {
        abort_unless($meter->user()->is($request->user()) && $meter->fuel === Fuel::Electricity && ! $meter->is_export, 404);

        $validated = $request->validate([
            'start' => ['required', 'string', new NightTime],
            'end' => ['required', 'string', new NightTime, 'different:start'],
        ], [
            'end.different' => 'The night hours must not start and end at the same time.',
        ]);

        $meter->update(['night_starts_at' => $validated['start'], 'night_ends_at' => $validated['end']]);

        Inertia::flash('success', 'Night hours saved.');

        return to_route('settings');
    }
}
