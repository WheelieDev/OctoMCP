<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings', [
            'hasApiKey' => filled($user->octopus_api_key),
            'meters' => $user->meters()->oldest('id')->get()->map(fn ($meter) => [
                'fuel' => $meter->fuel->value,
                'point_number' => $meter->point_number,
                'serial_number' => $meter->serial_number,
            ]),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user) {
            if ($request->filled('octopus_api_key')) {
                $user->update(['octopus_api_key' => $request->string('octopus_api_key')->trim()->value()]);
            }

            $user->meters()->delete();
            $user->meters()->createMany($request->validated('meters'));
        });

        Inertia::flash('success', 'Settings saved.');

        return to_route('settings');
    }
}
