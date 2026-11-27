## Local development

Laravel Herd is not installed, so this **overrides** the Boost rules that assume Herd. The app runs as a Docker Compose stack on Kiri (`compose.yaml`, with its image and scripts in `.kiri/`), and is served at https://energymcp.test through the `proxy` (Caddy) service.

- **Running the app:** `docker compose up -d`. The `setup` service installs dependencies, compiles assets and runs migrations before the other services start. The app reads its environment from `.kiri/app-environment`, which is not committed; `.kiri/run` creates it from `.kiri/app-environment.example` the first time.
- **The domain:** `.kiri/serve-energymcp-test` is a one-time machine setup (it asks for an administrator password). It points `energymcp.test` at `127.0.0.3`, redirects that address's ports 80 and 443 to the proxy's 8180 and 8543 so they never clash with Kiri's own router or other stacks, and trusts Caddy's local certificate authority. Run it again if the proxy's `caddy` volume is ever deleted.
- **Artisan:** run it in the stack with `docker compose exec app .kiri/run php artisan <command>`.
- **Tests:** run `php artisan test` on the host, never in a container: `.kiri/run` refuses test commands so they cannot touch the development database.
- **Queue:** restart it after modifying queued job classes with `docker compose restart queue`.
- **Mail:** Mailpit catches every email at http://localhost:8026.
