### Start

1. Copy `.env.example` to `.env` and adjust paths for your machine.
2. Add to `hosts` (only domain, without `http://` and without `/`):
   `127.0.0.1 docker-porto.loc`
   Then run: `ipconfig /flushdns`
   Host **:80** is shared edge proxy (`../local-edge`): `docker-porto.loc` → this stack
   Use **http://docker-porto.loc** (not `https://` and not bare `localhost` if IPv6 breaks routing on Windows).
3. In `laravel/.env` set:
   - `APP_URL=http://docker-porto.loc`
   - `API_URL=http://docker-porto.loc`
   - `API_PREFIX=api`
   - `DB_HOST=mysql`, `REDIS_HOST=redis` (Compose service names)
4. Start edge, then this stack:

```bash
docker compose -f ../local-edge/docker-compose.yml up -d --build
docker compose up -d --build
```

5. Backend setup (inside `hp-php` / service `app`):

```bash
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan storage:link
docker compose exec app php artisan migrate
```

`hp-php` starts Reverb (`php artisan reverb:start`, port 8080) and three `php artisan queue:work` processes together with php-fpm. Apply the entrypoint and drop the old `php-queue` container:

```bash
docker compose up -d --force-recreate --remove-orphans app
```

6. Laravel Passport (fix `Invalid key supplied` on login/register):

```bash
docker compose exec app php artisan passport:keys --force
docker compose exec app php artisan passport:client --password --no-interaction --name="Home Portal Password Grant"
```

Copy **Client ID** and **Client secret** from the command output into `laravel/.env`:

```env
PASSPORT_PERSONAL_ACCESS_CLIENT_ID=<Client ID>
PASSPORT_PERSONAL_ACCESS_CLIENT_SECRET=<Client secret>
```

Keys are stored in `laravel/storage/oauth-private.key` and `laravel/storage/oauth-public.key`.
Generate them as root (`docker compose exec app`, without `-u www-data`): `www-data` cannot write `storage/` or overwrite root-owned keys.
Then make the keys readable by php-fpm and restart:

```bash
docker compose exec app sh -c 'chgrp www-data storage/oauth-private.key storage/oauth-public.key && chmod 640 storage/oauth-private.key storage/oauth-public.key'
docker compose up -d --build app
```

7. Open app: http://docker-porto.loc

Routing via nginx:

- `/` — Quasar frontend (dev server with HMR)
- `/api` — Laravel API
- `/storage` — Laravel public static files
- `/app` — Laravel Reverb (WebSocket)
