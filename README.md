# 5alsen / خلّصنا

Household purchase ledger API. Members record shared purchases, the server locks pairwise debts when a purchase is confirmed, and balances are computed when they are read. The default locale is Arabic. English is available with `X-Locale: en`.

واجهة لتتبع مشتريات السكن المشترك. عند تأكيد عملية الشراء يُثبَّت توزيع الديون بين الأعضاء، وتُحسب الأرصدة عند القراءة. اللغة الافتراضية العربية، والإنجليزية عبر الترويسة `X-Locale: en`.

## Requirements

- PHP 8.2 or newer
- MySQL 8 (this workspace also runs on MariaDB 10.4 through XAMPP)
- Composer
- PHP extensions: `bcmath`, `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create the database, set `DB_*` in `.env`, then:

```bash
php artisan migrate --seed --seeder=DemoSeeder
```

`DemoSeeder` creates one housing, the admin user (`admin` / `password`), three members (`sara`, `omar`, `nour`, same password), five categories, three confirmed purchases, one confirmed settlement, and one pending settlement.

`php artisan db:seed --class=DemoSeeder` loads the same data into the current database. It does nothing if the demo purchase `Demo: Friday lunch` is already present.

The foundation seeder (`php artisan db:seed`) only creates the admin, one housing, and the default categories. It does not create purchases.

## Run

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

The API base path is `/api/v1`.

## Test

```bash
php artisan test
```

The default suite uses SQLite in memory (`phpunit.xml` and `.env.testing`). Performance tests stay skipped unless the group is requested:

```bash
php artisan test --group=performance
```

To run the same suite on MySQL, create an empty database and export `DB_CONNECTION=mysql` plus `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` before `php artisan test`. Use a dedicated database such as `5alsen_testing`. Those process variables override the SQLite values in `phpunit.xml`. Do not point this at the application database: the suite migrates it.

## Documentation

- [LAN setup](docs/lan-setup.md)
- [Error codes](docs/api-error-codes.md)
- [Frontend guide](docs/frontend-guide.md)
- [Purchases](docs/purchases-api.md)
- [Finance](docs/finance-api.md)
- [Settlements](docs/settlements-api.md)
- [Reports](docs/reports-api.md)
- [Modules](docs/modules/README.md)
- [Postman](docs/postman/)
- [Implementation report](docs/final-report.md)

## LAN

See [docs/lan-setup.md](docs/lan-setup.md). Set `APP_ENV=production` and `APP_DEBUG=false` on the host. Set `CORS_ALLOWED_ORIGINS` to the Angular origin. The API does not call external services during normal use.
