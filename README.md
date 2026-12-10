# Grove Tutors

Symfony 8.2 / PHP 8.5 rebuild of the Grove Tutors Joomla site. Plan and rulings: `docs/migration/plan.md`,
`docs/decisions.md`.

## Local development

Requirements: Docker, make.

```bash
make install     # composer install + yarn install
make up          # nginx, PHP-FPM, MariaDB 10.11, Mailpit, Vite dev server
```

| Service | URL |
|---|---|
| Site | http://localhost:8090 |
| Vite dev server | http://localhost:5173 |
| Mailpit | http://localhost:8025 |
| MariaDB | localhost:33307 (user `grove`, password `grove`) |

Ports can be changed with `NGINX_PORT`, `VITE_PORT`, `MAILPIT_PORT`, `DB_PORT`.

Without the Vite dev server running, pages use the last production build: `make build`.

## Legacy data

The Joomla database is copied read-only into the `legacy_db` service and imported into the new schema:

```bash
make legacy-load DUMP=~/grove-legacy-files/dumps/<file>.sql.gz   # load a dump of the live database
docker compose run --rm php bin/console app:import-legacy --purge   # import (purge deletes existing data first)
```

The import reconciles row counts per step and stops on an unmapped legacy value (`docs/migration/data-model.md`).

## Quality gates

```bash
make check       # Twig/YAML/container lint, PHP-CS-Fixer, PHPStan (max), PHPUnit
make yarn-check  # ESLint, Prettier, production build
```

Both must pass before work is presented (`docs/decisions.md` D16).

## Deploying

GitHub Actions: `.github/workflows/ci.yml` runs both quality gates on every push and pull request.
`.github/workflows/deploy.yml` deploys `staging` to dev.grovetutors.co.uk and `production` to grovetutors.co.uk once
the gates pass. Setup and rules: `docs/deploy.md`.

On the host, console commands and cron jobs run through `bin/php-host`, which loads the PHP 8.5 extensions the
application needs.
