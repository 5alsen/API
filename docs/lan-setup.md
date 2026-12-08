# LAN setup

The API runs on the host machine. After Composer dependencies are installed, normal operation uses only that machine and the local MySQL server. It does not call external APIs, send email, or require an internet connection.

Do not put a LAN address in `.env`. Set hostnames through the environment variables below.

## MySQL

On the host, create a database and a user that can connect from the machine running PHP. Replace the password before running this:

```sql
CREATE DATABASE 5alsen CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '5alsen'@'localhost' IDENTIFIED BY 'choose-a-password';
GRANT ALL PRIVILEGES ON 5alsen.* TO '5alsen'@'localhost';
FLUSH PRIVILEGES;
```

`utf8mb4_unicode_ci` keeps category-name uniqueness case-insensitive, matching the application check.

Copy `.env.example` to `.env` and set:

```
APP_URL=http://localhost
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=5alsen
DB_USERNAME=5alsen
DB_PASSWORD=choose-a-password
```

If PHP and MySQL are on the same machine, `DB_HOST=localhost` is enough. Use a hostname that resolves on the LAN only when MySQL runs on another machine on that network.

Generate the application key, then migrate and seed:

```
php artisan key:generate
php artisan migrate --seed
```

The seeder creates the admin user from `SEED_ADMIN_USERNAME` and `SEED_ADMIN_PASSWORD`, one housing from `SEED_HOUSING_NAME`, and the default categories. Change the seed password before the first seed on a shared machine.

Automated tests do not use this database. `phpunit.xml` forces SQLite in memory, and `.env.testing` keeps the same SQLite settings when `APP_ENV=testing`.

## Angular on the LAN

Set `CORS_ALLOWED_ORIGINS` to the origin the Angular app is served from, including the scheme and port. For a local dev server that is:

```
CORS_ALLOWED_ORIGINS=http://localhost:4200
```

Several origins are separated by commas. No IP address belongs in this value; use the hostname the browsers on the network already use.

`APP_URL` is the URL of this Laravel app as the browsers reach it, for example `http://localhost` when PHP is bound on the host. Keep it aligned with the host you pass to `php artisan serve --host`.

## Production on the host

In `.env`:

```
APP_ENV=production
APP_DEBUG=false
```

Enable OPcache in the host `php.ini`:

```
opcache.enable=1
opcache.validate_timestamps=1
```

Leave `opcache.enable_cli=0` so Artisan commands do not keep a stale cache. Restart PHP after changing `php.ini`.

Run `php artisan config:cache` and `php artisan route:cache` only after `.env` is final. Clear those caches after any later environment change.
