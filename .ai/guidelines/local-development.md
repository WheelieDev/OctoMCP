## Local development

Laravel Herd is not installed, so this **overrides** the Boost rules that assume Herd. The app runs as a Docker Compose stack on Kiri (`compose.yaml`, with its image and scripts in `.kiri/`), and is served at https://energymcp.test through the `proxy` (Caddy) service.

- **Running the app:** `docker compose up -d`. The `setup` service installs dependencies, compiles assets and runs migrations before the other services start. The app reads its environment from `.kiri/app-environment`, which is not committed; `.kiri/run` creates it from `.kiri/app-environment.example` the first time.
- **The domain:** `.kiri/serve-energymcp-test` is a one-time machine setup (it asks for an administrator password). It points `energymcp.test` at `127.0.0.3`, redirects that address's ports 80 and 443 to the proxy's 8180 and 8543 so they never clash with Kiri's own router or other stacks, and trusts Caddy's local certificate authority. Run it again if the proxy's `caddy` volume is ever deleted.
- **Artisan:** run it in the stack with `docker compose exec app .kiri/run php artisan <command>`.
- **Tests:** run `php artisan test` on the host, never in a container: `.kiri/run` refuses test commands so they cannot touch the development database.
- **Queue:** restart it after modifying queued job classes with `docker compose restart queue`.
- **Mail:** Mailpit catches every email at http://localhost:8026.

## Octopus API client

The Octopus REST client is a Saloon SDK. `app/Octopus/Generated` is generated from Octopus's OpenAPI spec and must never be edited by hand: regenerate it with `tools/saloon-sdk-generator/generate-octopus-sdk`, which downloads the spec, fixes what the generator cannot read, generates and runs Pint. The generator lives in its own Composer project under `tools/` because it needs Guzzle 7 and the app is on Guzzle 8.

- **Hand-written code** lives in `app/Octopus` outside `Generated/`: `OctopusConnector` (base URL from `config('services.octopus.url')`, the API key as the Basic auth username, no auth without a key) and requests the spec leaves out, such as `Requests/RetrieveAccount` (`GET /v1/accounts/{account_number}/`).
- **Usage:** `(new OctopusConnector($user->octopus_api_key))->electricityMeterPoints()->electricityConsumption($mpan, $serial)`; `new OctopusConnector()` for public endpoints such as products and tariffs.
- **Tests:** fake Octopus with `Saloon::fake([...])`. `tests/TestCase.php` prevents stray requests, so an unfaked request fails the test.
