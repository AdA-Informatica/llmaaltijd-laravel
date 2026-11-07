# LLMaaltijd

LLMaaltijd is a meal-prep app (BP5 AI Food Prep). Users look up and scan products, see a Prep-score and healthier
alternatives, and plan their meals per week. The interface is Dutch only and works as an installable PWA.

This repository is the web app. It gets all product data from the Python nutrition service in
[llmaaltijd-python](https://github.com/AdA-Informatica/llmaaltijd-python), which talks to Open Food Facts. Search,
product pages, the scanner and recommendations need that service running.

| Part | Technology |
| --- | --- |
| Backend | Laravel 13 on PHP 8.4, served by FrankenPHP |
| Database | MongoDB 8 via `mongodb/laravel-mongodb` (no SQL, no SQL migrations) |
| Interface | Blade, Livewire 4, BladewindUI components, Tailwind CSS 4, TypeScript |
| Build | Vite, pnpm |
| Tests | PHPUnit |

## Quick start

You need Docker (Docker Desktop on macOS and Windows) and Git. PHP, Composer, Node and MongoDB all run in
containers.

1. Start the Python service first, see its README. It listens on <http://localhost:8100>.
2. Start this app:

   ```sh
   git clone git@github.com:AdA-Informatica/llmaaltijd-laravel.git
   cd llmaaltijd-laravel
   docker compose up --build
   ```

3. Open <http://localhost:5678> and register an account.

The first start takes a few minutes. Later starts only need `docker compose up`.

`docker compose up` starts three containers:

| Service | What it does | Port |
| --- | --- | --- |
| `app` | Runs `composer install` and `php artisan migrate`, then serves the app with FrankenPHP | 5678 |
| `mongo` | MongoDB, data kept in the `mongodb_data` volume | not published |
| `vite` | Runs `pnpm install` and the Vite dev server, so CSS and TypeScript changes show up straight away | 5173 |

Your checkout is mounted into the containers, so code changes apply without a rebuild. `vendor`, `node_modules`
and `storage` live in Docker volumes and not in your checkout.

## Configuration

The development settings are in `compose.yaml`, so the app runs without a `.env` file. To change something,
create a `.env` file in the project root. Docker Compose reads it for the `${…}` variables in `compose.yaml`.

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_PORT` | `5678` | Host port of the app |
| `VITE_PORT` | `5173` | Host port of the Vite dev server |
| `PYTHON_API_URL` | `http://host.docker.internal:8100` | Where the app reaches the Python service |
| `MONGODB_DATABASE` | `llmaaltijd` | Database for development |

`host.docker.internal` is your own computer as seen from inside a container. That's how the app container
reaches the Python container's published port.

Tests use their own database, `llmaaltijd_test`. They never touch your development data (see [Tests](#tests)).

## Daily commands

Run these in a second terminal while `docker compose up` is running. Artisan, Composer and the test runner run
inside the `app` container. pnpm runs inside the `vite` container.

```sh
docker compose exec app php artisan test --compact              # all tests
docker compose exec app php artisan test --compact --filter=ProductSearchTest
docker compose exec app vendor/bin/pint --dirty                 # format changed PHP files
docker compose exec vite pnpm run typecheck                     # TypeScript check
docker compose exec app php artisan route:list --except-vendor
docker compose exec app php artisan tinker
docker compose exec app php artisan db:seed                     # 5 users and 3 meals
docker compose exec app php artisan make:livewire ProductCard   # always generate new files with make:
```

Logs: `docker compose logs -f app`. Laravel's own log is `storage/logs/laravel.log` inside the container.

To start over with an empty database: `docker compose down -v`. This also removes the `vendor` and `node_modules`
volumes, so the next start takes a few minutes again.

## Tests

The tests use the `llmaaltijd_test` database. `phpunit.xml` forces it with `<server … force="true">`, because the
environment variables from `compose.yaml` would otherwise win and the tests would wipe your development data.
Keep `force="true"` on every variable you add there.

Create the indexes of the test database once, after the first start:

```sh
docker compose exec -e MONGODB_DATABASE=llmaaltijd_test app php artisan migrate --force
```

Calls to the Python service are faked with `Http::fake()` in every test, so the tests don't need Python or
Open Food Facts.

## Project structure

| Path | Contents |
| --- | --- |
| `app/Http/Controllers` | Page controllers; most pages are a thin controller around a Livewire component |
| `app/Livewire` | Interactive parts: search, product page, scanner, alternatives, recommendations, week planning |
| `app/Services/PythonService.php` | The only gateway to the Python service. It turns API answers into the arrays the views use |
| `app/Services` | Other domain logic: week menus, meal nutrition, the dashboard, saved products |
| `app/Models` | MongoDB models: `User`, `Product`, `Ingredient`, `Meal`, `WeekMenu`, `ProductInteraction` |
| `app/Enums` | Fixed values: NOVA groups, nutrients, prep days, and `ProductInteractionType` for the recommender's implicit feedback |
| `config/prep_score.php` | Prep-score labels and thresholds as shown in the interface |
| `lang/nl` | All interface text. Never put Dutch text directly in views |
| `resources/views` | Blade pages, `components/` (our components) and `livewire/` (component views) |
| `resources/js` | TypeScript: the app shell, barcode scanner, drawer |
| `public/manifest.webmanifest`, `public/sw.js` | PWA manifest and service worker |
| `tests/Feature` | Feature tests per controller and Livewire component |

## Conventions

- **Interface:** use BladewindUI components and icons, never hand-made SVGs. Write natural Dutch copy and put it
  in `lang/nl/ui.php`.
- **Code:** use typed parameters and return types, PHPDoc instead of inline comments, and generate new files with
  `php artisan make:… --no-interaction`.
- **Before a PR:** run Pint, the tests and the TypeScript check.
- **Branches:** branch from `develop` (`feature/…`, `hotfix/…`, `docs/…`) and open a PR into `develop`.
- **AI tools:** `AGENTS.md` and `CLAUDE.md` hold the Laravel Boost guidelines for AI assistants, and `.mcp.json`
  starts the Boost MCP server (`php artisan boost:mcp`).

## Testing on your phone

To try the scanner or the PWA on a phone, open the app via your computer's network address, for example
`http://192.168.1.20:5678`. Browsers only allow the camera, the service worker and installing the app on HTTPS
or `localhost`, so scanning and installing work only in production.

In Chrome on Android, install the app with ⋮ → *Add to home screen* → *Install*. *Create shortcut* only adds a
link. On an iPhone, use Share → *Add to Home Screen*.

## Production

Production uses the `production` stage of the `Dockerfile`: PHP dependencies without dev packages, built assets,
OPcache, and migrations on start. Build and publish the image (amd64 and arm64), then start it on the server:

```sh
docker compose -f compose.build.yaml build --push app
docker compose -f compose.production.yaml up -d
```

`compose.production.yaml` requires `APP_KEY` and `PYTHON_API_URL`, set them in the server's environment or
`.env`. Make a key with `docker compose exec app php artisan key:generate --show`. The server's proxy must
provide HTTPS, because the PWA and the scanner don't work without it.

## Troubleshooting

| Problem | Fix |
| --- | --- |
| *Unable to locate file in Vite manifest* | The `vite` container isn't running. Start it with `docker compose up vite` |
| The page has no styling and the console shows errors for port 5173 | A crashed Vite left `public/hot` behind. Delete that file, or restart the `vite` container |
| Search or product pages show a service error | The Python service isn't running, or `PYTHON_API_URL` is wrong. Check <http://localhost:8100/health> |
| Search fails with Open Food Facts errors (HTTP 429) | Open Food Facts is rate-limiting your network. Wait a few minutes |
| *Class not found* right after `git checkout` | Docker Desktop's file sharing sometimes misses files that Git re-creates. Re-create the file on your computer (copy it away and back), or restart Docker Desktop |
| Your development data is gone after running tests | `phpunit.xml` lost a `force="true"`. Restore it (see [Tests](#tests)) |
| Port 5678 or 5173 is taken | Set `APP_PORT` or `VITE_PORT` in `.env` |
