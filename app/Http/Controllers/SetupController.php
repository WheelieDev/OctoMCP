<?php

namespace App\Http\Controllers;

use App\Energy\NightWindow;
use App\Http\Requests\ConnectOctopusRequest;
use App\Models\Meter;
use App\Octopus\AccountMeters;
use App\Octopus\OctopusCredentialsRejected;
use App\Octopus\OctopusMeter;
use App\Rules\NightTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;

/**
 * The two-step wizard that connects a user's Octopus account: their API key
 * and account number, then which of the account's meters to use.
 */
class SetupController extends Controller
{
    private const UNREACHABLE = 'We could not reach Octopus just now. Please try again in a moment.';

    public function __construct(private readonly AccountMeters $accountMeters) {}

    public function connect(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('setup/connect', [
            'hasApiKey' => filled($user->octopus_api_key),
            'accountNumber' => $user->octopus_account_number,
        ]);
    }

    public function storeConnection(ConnectOctopusRequest $request): RedirectResponse
    {
        $apiKey = $request->apiKey();
        $accountNumber = $request->string('octopus_account_number')->value();

        $this->lookUpMeters($apiKey, $accountNumber, errorField: 'octopus_account_number');

        $request->user()->update([
            'octopus_api_key' => $apiKey,
            'octopus_account_number' => $accountNumber,
        ]);

        return to_route('setup.meters');
    }

    public function meters(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasConnectedOctopus()) {
            return to_route('setup.connect');
        }

        try {
            $meters = $this->accountMeters->lookUp($user->octopus_api_key, $user->octopus_account_number);
        } catch (OctopusCredentialsRejected) {
            return to_route('setup.connect')->withErrors([
                'octopus_account_number' => 'Octopus no longer accepts these details. Please check them.',
            ]);
        } catch (RequestException|FatalRequestException) {
            return Inertia::render('setup/meters', ['meters' => [], 'selected' => [], 'unavailable' => self::UNREACHABLE]);
        }

        $saved = $user->meters->keyBy(fn ($meter) => self::keyOf($meter));

        return Inertia::render('setup/meters', [
            'meters' => $meters->map->toArray()->values(),
            'selected' => $saved->isEmpty()
                ? $meters->map->key()->values()
                : $meters->map->key()->intersect($saved->keys())->values(),
            // Night hours for Economy 7 meters: as saved before, or the default.
            'nightWindows' => $meters->filter->isTwoRate->mapWithKeys(function (OctopusMeter $meter) use ($saved) {
                $window = $saved->get($meter->key())?->nightWindow() ?? NightWindow::default();

                return [$meter->key() => ['start' => $window->start(), 'end' => $window->end()]];
            }),
            'unavailable' => null,
        ]);
    }

    public function storeMeters(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'meters' => ['required', 'array', 'min:1'],
            'meters.*' => ['string', 'distinct'],
            'night_windows' => ['sometimes', 'array'],
            'night_windows.*.start' => ['required', 'string', new NightTime],
            'night_windows.*.end' => ['required', 'string', new NightTime, 'different:night_windows.*.start'],
        ], [
            'meters.required' => 'Choose at least one meter.',
            'meters.min' => 'Choose at least one meter.',
        ]);

        $user = $request->user();

        if (! $user->hasConnectedOctopus()) {
            return to_route('setup.connect');
        }

        // Look the meters up again rather than trusting what the browser sent back.
        $chosen = $this->lookUpMeters($user->octopus_api_key, $user->octopus_account_number, errorField: 'meters')
            ->filter(fn (OctopusMeter $meter) => in_array($meter->key(), $validated['meters'], true));

        if ($chosen->isEmpty()) {
            throw ValidationException::withMessages(['meters' => 'Choose at least one meter.']);
        }

        $nightWindows = $validated['night_windows'] ?? [];

        DB::transaction(function () use ($user, $chosen, $nightWindows) {
            $user->meters()->delete();
            $user->meters()->createMany($chosen->map(fn (OctopusMeter $meter) => [
                ...$meter->attributes(),
                // Kept only for Economy 7 meters, where the user has seen them.
                'night_starts_at' => $meter->isTwoRate ? ($nightWindows[$meter->key()]['start'] ?? null) : null,
                'night_ends_at' => $meter->isTwoRate ? ($nightWindows[$meter->key()]['end'] ?? null) : null,
            ]));
        });

        Inertia::flash('success', 'Your Octopus account is connected.');

        return to_route('settings');
    }

    private static function keyOf(Meter $meter): string
    {
        return (new OctopusMeter($meter->fuel, $meter->point_number, $meter->serial_number, $meter->is_export))->key();
    }

    /**
     * @return Collection<int, OctopusMeter>
     *
     * @throws ValidationException
     */
    private function lookUpMeters(string $apiKey, string $accountNumber, string $errorField): Collection
    {
        try {
            return $this->accountMeters->lookUp($apiKey, $accountNumber);
        } catch (OctopusCredentialsRejected) {
            throw ValidationException::withMessages([
                $errorField => 'Octopus did not accept this API key and account number together.',
            ]);
        } catch (RequestException|FatalRequestException) {
            throw ValidationException::withMessages([$errorField => self::UNREACHABLE]);
        }
    }
}
