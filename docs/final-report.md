# 5alsen — Implementation Report

## Summary

- Phases delivered: 0 → 7
- Test suite on MariaDB (mysql driver): 242 passed, 2 skipped, 6023 assertions
- Database tables: 19, created by 14 migration files (includes cache, jobs, sessions, and `migrations`)
- API endpoints: 57 under `/api`
- Locales: Arabic (default), English
- Money precision: `DECIMAL(12,2)`, bcmath-based arithmetic
- Phase 7 server: MariaDB 10.4.32 (XAMPP) on `127.0.0.1:3306`, database `5alsen_testing`, collation `utf8mb4_unicode_ci`. The installed MySQL 8 service is stopped because port 3306 is already in use.

## Architecture

- Modular structure (`app/Modules/{Authentication,Housing,Members,Categories,Purchases,Finance,Settlements,Reports,ActivityLogs}`)
- Shared envelope, error codes, `DomainException`
- Financial engine: confirmation-time pairwise debt allocation, immutable ledger
- All money computed on read (no stored balances)

## Test Coverage

Counts are from `php artisan test` with `DB_CONNECTION=mysql` and `DB_DATABASE=5alsen_testing`. PHPUnit does not split assertions per module. The two skipped tests are the performance group, which stays skipped unless `--group=performance` is passed.

| Module | Tests | Skipped |
| --- | ---: | ---: |
| Authentication | 8 | 0 |
| Housing | 7 | 0 |
| Members | 9 | 0 |
| Categories | 9 | 0 |
| Purchases | 71 | 0 |
| Finance | 44 | 1 |
| Settlements | 25 | 0 |
| Reports | 16 | 1 |
| Activity logs | 12 | 0 |
| Acceptance (scenarios B, E, redaction) | 3 | 0 |
| Localization | 22 | 0 |
| Contract | 2 | 0 |
| Shared | 14 | 0 |
| **Total** | **242 passed** | **2** |

Assertions for that run: **6023**.

## Verified Scenarios

Run on the same MariaDB database. Output: 5 passed, 278 assertions.

- Scenario A: pass — `Tests\Feature\Modules\Purchases\EndToEndScenarioATest::test_scenario_a_confirms_the_locked_debts`
- Scenario B: pass — `Tests\Feature\Acceptance\EndToEndScenarioBTest::test_a_second_purchase_aggregates_balances_without_rewriting_the_first_ledger`
- Scenario C: pass — `Tests\Feature\Modules\Settlements\EndToEndScenarioCTest::test_partial_payments_close_one_direction_and_leave_the_other`
- Scenario D: pass — `Tests\Feature\Modules\Settlements\EndToEndScenarioDTest::test_a_cancelled_purchase_does_not_make_outstanding_negative`
- Scenario E: pass — `Tests\Feature\Acceptance\EndToEndScenarioETest::test_leaving_blocks_new_purchases_and_keeps_confirmed_history`

Scenario B confirms a second purchase (Ali pays 40.00, Ahmed consumes 40.00). The first purchase keeps Mahmoud → Ahmed `16.66` and Mahmoud → Mohamed `16.67`. Aggregated debts are `40.00`, `16.66`, and `16.67`. Receivables and payables are both `73.33`. The sum of nets is `0.00`.

Scenario E sets Mahmoud to `left`. He receives 403 `housing_forbidden` on a new purchase. An admin cannot add him as a participant (422). The confirmed purchase, both allocation rows, and his financial profile (`total_payables` `33.33`) stay in place.

## Financial Invariants (verified)

Checked by the suite and again on the demo seed:

- `SUM(member net balances) === 0.00` (confirmed purchase payments, shares, and confirmed settlements)
- `SUM(total receivables) === SUM(total payables)` (scenario B: both `73.33`)
- `SUM(purchase_item_participants.share_amount) === purchase_item.total_price` (confirmation rejects a mismatch)
- `SUM(purchase_payments.amount) === purchase.total_amount` (confirmation rejects a mismatch)
- `SUM(allocations.amount) === SUM(positive nets)` (allocation invariant tests)

`SUM(purchase_items.total_price)` on MariaDB returned the PHP string `230.00` after `DemoSeeder`, and `100000.00` after the 10,000-purchase load. `AggregateAmount` accepts that string. Sampled money fields on the six read endpoints were strings with two decimal places (`total_categories_used` is an integer count).

## MySQL / MariaDB verification

`phpunit.xml` still forces SQLite for a normal `php artisan test`. Phase 7 exported `DB_CONNECTION=mysql` and `DB_DATABASE=5alsen_testing` in the process so those values won over `phpunit.xml` (`force` is not set). The application database `5alsen_db` was not migrated.

No SQLite-only assertion was rewritten. Category names that differ only by case are still rejected. `SELECT ... FOR UPDATE` tests passed on MariaDB; they still run the two requests one after the other, so they do not prove a concurrent lock.

## Security checklist

| Item | Result |
| --- | --- |
| Inactive user cannot authenticate | PASS. Login returns 403 `inactive_account` (`AuthenticationTest`). |
| Cross-housing access returns 404, not 403 | PASS for addressed records (purchases, members, categories, settlements, activity logs, member finance). A user with no membership in the requested housing gets 404 from `X-Housing-Id`. List endpoints return an empty page. |
| Password is never returned | PASS. `UserResource` has no password field. `User::$hidden` includes `password`. |
| Token is never returned except login | PASS for ordinary routes. `PUT /api/v1/auth/change-password` also returns the replacement token. That is token rotation, not a leak on `me` or other modules. It was not removed. |
| `X-Housing-Id` is mandatory for 2+ housings | PASS. Missing header returns 409 `housing_required` (`CurrentHousing`). |
| Admin-only confirm, cancel, and activity logs return 403 for members | PASS. Purchase confirm/cancel use `PurchasePolicy`. Activity logs use `ActivityLogPolicy`. Covered by authorization tests. |
| Rate limit is active (60/min) | PASS. `throttle:api` is 60/minute. The bucket is the authenticated user id (every token of that user shares it) or the guest IP. Login has a separate 10/minute limit, covered by `ApiResponseTest`. |
| CORS allows only configured origins | PASS. `config/cors.php` reads `CORS_ALLOWED_ORIGINS`. There is no `*` origin. |
| No `APP_DEBUG=true` leak on production 500s | PASS. Unhandled API exceptions use a generic message when `APP_ENV=production` (`ApiResponseTest`). |
| SQL injection | PASS. Aggregates use bound parameters. The only `whereRaw` (`lower(name) = ?`) binds the name. `DebtAllocationService::groupedTotals` interpolates column names that the service itself chooses, not request input. |
| Mass assignment | PASS. Every application model sets `$fillable`, including `ActivityLog`. |
| Activity log `old_values` / `new_values` | PASS. `ActivityLogger` drops `password`, `password_confirmation`, `token`, `api_token`, `remember_token`, `secret`, and `authorization`, including nested keys. `ActivityLogSensitiveDataTest` and `ActivityLogRedactionTest` passed on MariaDB. |

## Performance

`php artisan test --group=performance` on MariaDB did not meet its wall-clock assertions. Query-count assertions in those tests passed before the time assertion failed.

- `GET /api/v1/finance/overview` took 47365ms against the test budget of 200ms (500 purchases, 2500 items, still inside the test transaction, first request).
- `GET /api/v1/reports/overview` took 1138ms against the test budget of 300ms (500 purchases, same conditions).

A separate load of 10,000 confirmed purchases, 10,000 items, 10,000 participants, and 10,000 payments was committed in `5alsen_perf`. The figure below is the second request, after one warmup, with a real Bearer token. Money fields in those responses were strings.

| Endpoint | Measured | HTTP queries | Target |
| --- | ---: | ---: | --- |
| `GET /finance/overview` | 104ms | 14 | < 300ms, ≤ 10 queries |
| `GET /finance/balances` | 97ms | 12 | < 100ms, ≤ 10 queries |
| `GET /finance/debts` | 11ms | 11 | < 100ms, ≤ 10 queries |
| `GET /members/{id}/financial-profile` | 68ms | 15 | < 100ms, ≤ 10 queries |
| `GET /reports/overview` | 129ms | 14 | < 300ms, ≤ 10 queries |
| `GET /reports/categories` | 32ms | 10 | < 200ms, ≤ 10 queries |

Time targets hold on that second request. The first overview call on the cold 10k load took 6.3s and the first balances call took 1.5s, then dropped to the numbers above. The ≤10 query line is exceeded on a real token because Sanctum token lookup and housing resolution are included. The suite's `actingAs` budget (≤ 8) passed. No index or query change was made.

`EXPLAIN` on the slow aggregates (10k rows, MariaDB) uses `purchases_housing_id_status_purchased_at_index` (`type=ref`, about 5,058 rows) and then `ref`/`eq_ref` into payments, items, and participants (`rows=1`, plus `Using temporary; Using filesort` on the grouped purchase scan). Child lookups are already indexed.

Proposed fix, not applied: do not add another index for this shape. The cost is reading every confirmed purchase in the housing. If the 100ms budget must hold on a cold cache at this size, cache the per-housing paid and consumed totals and invalidate that cache when a purchase or settlement is confirmed or cancelled.

## Database integrity

On `5alsen_testing` after `migrate:fresh --seeder=DemoSeeder`. Every foreign key in `information_schema.referential_constraints` uses `RESTRICT` (27 constraints). The decimal audit returned no rows: every money column is `DECIMAL(12,2)`. `purchase_items.quantity` is `DECIMAL(10,3)` and is excluded on purpose.

Demo data: 4 users (`admin`, `sara`, `omar`, `nour`), 4 members, 5 categories, 3 confirmed purchases, 6 allocation rows, 1 confirmed settlement, 1 pending settlement. A second `db:seed --class=DemoSeeder` did not insert more rows.

- Every confirmed demo purchase has allocation rows (2, 3, and 1).
- Allocation rows pointing at a purchase that is neither confirmed nor cancelled: 0.
- Negative payments, shares, allocations, settlements, unit prices, or line totals: 0.
- Sum of confirmed purchase nets plus confirmed settlement transfers: `0.00`.

## Known Limitations

1. Confirmed purchases are immutable. A correction is cancel, then a new draft.
2. Cancelling a purchase after a settlement was confirmed leaves the settlement over-applied. Outstanding clamps to `0.00` and a warning is logged.
3. Settlement netting between reverse directions (A→B and B→A) is not automated.
4. SQLite tests do not prove MySQL lock waits. Phase 7 ran the suite on MariaDB, still one request at a time.
5. The API rate limit is fixed at 60/minute per user id, not per token, and is not configurable per user.
6. This machine verified MariaDB 10.4.32, not MySQL 8. Collation, decimal strings, and `RESTRICT` foreign keys matched the spec. MySQL 8 was not started.
7. `docs/modules/activity-logs/README.md` still says the routes are not defined. `GET /api/v1/activity-logs` is registered and tested. The page was not rewritten in this phase.
8. The performance group's wall-clock assertions failed on the first in-transaction request. See Performance. No code change.

## Deployment Checklist (LAN)

- [ ] MySQL 8.x installed and `5alsen` DB created
- [ ] `.env` set with `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `APP_LOCALE=ar`, `APP_FALLBACK_LOCALE=en`
- [ ] `APP_URL` set to the host URL the browsers use
- [ ] `CORS_ALLOWED_ORIGINS` set to the Angular origin
- [ ] `php artisan migrate:fresh --seed --seeder=DemoSeeder`
- [ ] `php artisan optimize` (config + route cache)
- [ ] `php artisan storage:link` (if using file uploads later)
- [ ] PHP opcache enabled
- [ ] MySQL `innodb_buffer_pool_size` sized for RAM
- [ ] Daily backup: `mysqldump 5alsen > backup.sql`
- [ ] Restore: `mysql 5alsen < backup.sql`
- [ ] No internet dependency confirmed (test with network off)

`DemoSeeder` login: `admin` / `password`. Members `sara`, `omar`, and `nour` use the same password. Change it before a shared machine.

## API Contract Summary

- Base: `/api/v1`
- Auth: Sanctum Bearer tokens
- Envelope: `{ success, message, data, meta, errors, code?, sub_code? }`
- Localization: `X-Locale: ar` (default) or `en`
- Housing isolation: `X-Housing-Id` when the user has 2+ housings
- Postman collection: [docs/postman/](postman/)

## Postman Collection

- [docs/postman/README.md](postman/README.md)
- [docs/postman/5alsen.postman_collection.json](postman/5alsen.postman_collection.json)
- [docs/postman/5alsen.postman_environment.json](postman/5alsen.postman_environment.json)

## Module Documentation

- [docs/modules/README.md](modules/README.md)
- [Authentication](modules/authentication/README.md)
- [Housing](modules/housing/README.md)
- [Members](modules/members/README.md)
- [Categories](modules/categories/README.md)
- [Purchases](purchases-api.md)
- [Finance](finance-api.md)
- [Settlements](settlements-api.md)
- [Reports](reports-api.md)
- [Activity logs](modules/activity-logs/README.md) (placeholder; routes exist)
- [Error codes](api-error-codes.md)
- [LAN setup](lan-setup.md)
- [Frontend guide](frontend-guide.md)

## Future Recommendations

1. Angular frontend (in progress).
2. Settlement netting (optional; correctness does not depend on it).
3. Cached aggregate balances, only if cold reads at this size miss the time budget.
4. Two-factor auth for admin actions.
5. CSV export for reports.
6. Mobile app (React Native / Flutter).
7. Push notifications for pending settlements (needs a notification path).
8. Replace the activity-log module page with the routes that are already registered.
9. Run this suite once on MySQL 8 before calling that server verified. This phase used MariaDB 10.4.32.

## Phase 7 scope

No feature was added and no business rule was changed. Added in this phase: `tests/Feature/Acceptance/EndToEndScenarioBTest.php`, `EndToEndScenarioETest.php`, `ActivityLogRedactionTest.php`, `database/seeders/DemoSeeder.php`, `README.md`, and this report.
