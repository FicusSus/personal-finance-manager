# Architecture

## Overview

One Laravel application serves both the API under `/api/v1` and the page that loads the Vue application. Every
other address returns the same page and is resolved by Vue Router. This keeps development and deployment simple:
one origin, one container and one database.

### Path of a request

1. The **API client** (`resources/js/api/client.ts`) sends the request with the CSRF token and turns error
   responses into `ApiError` with messages for each field.
2. **Middleware** checks the session, the CSRF token and the rate limit.
3. A **Form Request** asks the **Policy** whether the user may touch the record and then validates the input.
4. The **controller** passes validated data to a model, an **Action** (a write that spans several tables) or a
   **Service** (calculations).
5. An **API Resource** defines the JSON, so database columns never leak by accident.

## Decisions

### Session cookies instead of tokens

The only client is the application itself on the same origin. An HTTP-only session cookie cannot be read by
JavaScript, which makes it safer than a token in local storage, and it needs no extra package. Sessions are
encrypted and stored in the database, the session id changes at login, and changing the password ends the
sessions on other devices. Login and registration are limited to 5 attempts per minute for each email and
address.

### Money as integer cents

Amounts are `bigint` cents in the database and in the API. Text typed by the user is converted to cents without
floating point arithmetic in `utils/money.ts`. All supported currencies have two decimal places.

### Integrity in the database

Form Requests give friendly messages, and the database has the final word:

- The foreign key of a transaction covers `(category_id, user_id, type)`. A transaction can never point to a
  category of another user or of the opposite type, whatever the application code does.
- `ON DELETE SET NULL (category_id)` clears only the category when it is deleted, and the history stays.
- Check constraints reject non-positive amounts and unknown types. Unique indexes protect category names,
  regardless of case, and one budget per month. Two requests racing each other get a `409` response.

The type of a category and the month of a budget cannot be changed later, because existing records depend on
them.

### Authorization

Policies compare the owner of the record with the user and answer with `404` instead of `403`, which hides
whether an id exists. Lists always start from the relationship of the user, for example
`$user->transactions()`, so a forgotten condition cannot expose other people's data.

### Reports and budgets

Totals come from grouped SQL queries. PHP only fills the days and months without transactions, so charts have a
continuous axis. `BudgetUsageCalculator` computes any number of budgets with one aggregate query, and a test
verifies that the number of queries stays the same.

A limit has the status `exceeded` when spending is above it, `warning` from the chosen percentage up to the limit
itself, and `on_track` below that.

### CSV export

Rows are streamed in chunks, so memory use does not grow with the history. Text that starts with `=`, `+`, `-` or
`@` gets a leading apostrophe, because spreadsheets would otherwise run it as a formula.

### Frontend state

There are three small stores: the signed-in user, the ledger and the notifications. Everything else belongs to
the page that shows it. After a change a form calls `ledger.markChanged()`, and `useQuery` reloads what is on the
screen. `useQuery` also cancels outdated requests, so quick switching between months never shows wrong data.

## API reference

All endpoints are under `/api/v1` and return JSON with the result in `data`. Except for registration and login
they require a session. Validation errors have status `422` and messages in `errors`.

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/register`, `/login`, `/logout` | Session |
| GET, PUT | `/user` | Profile |
| PUT | `/user/password` | Password change |
| GET, POST | `/transactions` | List with filters and pagination, create |
| GET, PUT, DELETE | `/transactions/{id}` | One transaction |
| GET | `/transactions/export` | CSV file, accepts the same filters |
| GET, POST | `/categories` | Complete list, create |
| GET, PUT, DELETE | `/categories/{id}` | One category |
| GET, POST | `/budgets` | List with usage, optional `month`, create |
| GET, PUT, DELETE | `/budgets/{id}` | One budget with usage |
| GET | `/dashboard?month=2026-03` | Data of the dashboard |
| GET | `/reports/monthly?month=2026-03` | Monthly report with daily totals |
| GET | `/reports/yearly?year=2026` | Yearly report with monthly totals |

Transaction filters: `type`, `category_id`, `uncategorized`, `date_from`, `date_to`, `search`, `page` and
`per_page` (5 to 100). The list also returns `meta.totals` for all matching transactions, not only the current
page.

Example of creating a transaction:

```json
{
    "type": "expense",
    "category_id": 5,
    "amount_cents": 1999,
    "description": "Lunch",
    "occurred_on": "2026-03-15"
}
```
