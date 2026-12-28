# Trims ERP

Back office for a garments accessories trading company: multi-company, multi-branch, multi-warehouse, with roles and an audit trail. Laravel 13, PHP 8.3, MySQL, Tabler panel without a build step.

## Setup

```sh
cp .env.example .env
php artisan key:generate
# set DB_* and SEED_ADMIN_PASSWORD="..." (quoted) in .env
php artisan migrate --seed
php artisan serve --port=8200
```

Sign in at `/admin` as `admin@meghnatrims.com` with `SEED_ADMIN_PASSWORD`. Change every seeded password after the first sign in.

## Tests

```sh
php artisan test
vendor/bin/pint
```

Project notes for developers are in `CLAUDE.md`.

Developed by Fara IT Fusion Ltd.
