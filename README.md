# Personal Finance Manager

A full-stack web application for tracking income and expenses, planning monthly budgets and
understanding where the money goes. Built with Laravel 13, Vue 3, TypeScript and PostgreSQL.

![Dashboard with balance, income versus expenses, expense distribution and budget](docs/screenshots/dashboard.png)

## Features

- **Accounts.** Registration, login with "keep me logged in", profile, currency and password change that
  signs out other devices. Every record belongs to one user.
- **Transactions.** Income and expenses with a date, category and description. Search and filters by type,
  category and dates are kept in the address bar, so a filtered list can be bookmarked.
- **Categories.** Separate income and expense categories with a custom color and icon. New accounts start
  with a useful set. Deleting a category keeps its transactions.
- **Budgets.** A monthly limit, optional limits per category and an adjustable warning threshold. A new
  expense that brings a limit close, or over it, triggers a warning right away.
- **Dashboard.** Current balance, totals of the month compared with the previous one, a six-month trend,
  expense distribution, budget usage and recent transactions.
- **Reports.** Monthly and yearly reports with a chart, category breakdown and transaction history.
- **CSV export.** Streams any filtered list. The file opens correctly in Excel and is protected against
  formula injection.
- **Interface.** Responsive from phones to desktops, light and dark themes, keyboard and screen reader
  support.

| Reports (dark theme) | Budgets |
| --- | --- |
| ![Yearly report](docs/screenshots/reports-dark.png) | ![Budgets with usage and warnings](docs/screenshots/budgets.png) |

| Transactions | Categories |
| --- | --- |
| ![Transactions with filters](docs/screenshots/transactions.png) | ![Categories](docs/screenshots/categories.png) |

<p>
  <img src="docs/screenshots/mobile-dashboard.png" width="30%" alt="Dashboard on a phone">
  <img src="docs/screenshots/mobile-budgets.png" width="30%" alt="Budgets on a phone">
  <img src="docs/screenshots/mobile-transaction.png" width="30%" alt="New transaction on a phone">
</p>

## Technology

| Part | Used for |
| --- | --- |
| Laravel 13, PHP 8.3+ | JSON API, validation, authorization, sessions |
| PostgreSQL 16+ | Storage, constraints and report aggregation |
| Vue 3, TypeScript, Pinia, Vue Router | Single-page interface |
| Tailwind CSS 4, Chart.js | Styling and charts |
| PHPUnit, Vitest | Backend and frontend tests |
| Pint, Larastan, ESLint, Prettier, vue-tsc | Code style and static analysis |
| Docker Compose, GitHub Actions | Running the application and continuous integration |

## Run with Docker

You need [Docker](https://docs.docker.com/get-started/get-docker/) with Docker Compose.

1. Create the configuration file:

   ```sh
   cp .env.example .env
   ```

2. Generate an application key:

   ```sh
   docker run --rm php:8.5-cli-alpine php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"
   ```

3. Paste the whole output, including `base64:`, after `APP_KEY=` in `.env`.

4. Build and start the application:

   ```sh
   docker compose up --build
   ```

Open <http://localhost:8080> and log in with the demo account:

| Email | Password |
| --- | --- |
| `demo@example.com` | `demo-password1` |

It holds 14 months of sample data. Set `SEED_DEMO_DATA=false` in `.env` before the first start to skip it, and
always do so for a public deployment.

If port 8080 or 5432 is busy, set `APP_PORT` or `DB_PORT` in `.env`. `docker compose down` stops the
application, and `docker compose down --volumes` also deletes the database.

## Run without Docker

You need PHP 8.3+ with the `pdo_pgsql` extension, Composer, Node.js 22.12+ and PostgreSQL 16+.
To use Docker only for the database, run `docker compose up -d db` after creating `.env` and its `APP_KEY`.

```sh
composer install
npm install
cp .env.example .env          # skip if the file exists, then check the DB_* values
php artisan key:generate
php artisan migrate --seed    # creates the tables and the demo account
```

Start the two servers in separate terminals and open <http://localhost:8000>:

```sh
php artisan serve
npm run dev
```

## Tests and code quality

The backend tests run on PostgreSQL, because the schema and the reports use its features. With Docker nothing
else is needed:

```sh
docker compose run --build --rm tests
```

Without Docker, create the test database once and run the tests locally. Docker Compose creates this database
by itself.

```sh
createdb -h 127.0.0.1 -U finance finance_testing
php artisan test
```

| Command | Checks |
| --- | --- |
| `php artisan test` | Authentication, transaction CRUD, authorization, budget calculations, reports, CSV export |
| `npm test` | Money and date handling, data loading, budget warnings, chart data, components |
| `composer lint`, `composer analyse` | PHP code style and static analysis |
| `npm run lint`, `npm run typecheck`, `npm run format:check` | Frontend code quality |

[GitHub Actions](.github/workflows/ci.yml) runs all of them on PHP 8.3 and 8.5 for every pull request, and
builds the Docker image.

## Database

```mermaid
erDiagram
    USERS ||--o{ CATEGORIES : owns
    USERS ||--o{ TRANSACTIONS : records
    USERS ||--o{ BUDGETS : plans
    CATEGORIES |o--o{ TRANSACTIONS : groups
    BUDGETS ||--o{ BUDGET_LIMITS : contains
    CATEGORIES ||--o{ BUDGET_LIMITS : "limited by"

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password "bcrypt hash"
        char currency "display currency"
    }
    CATEGORIES {
        bigint id PK
        bigint user_id FK
        varchar name "unique per user and type"
        varchar type "income or expense"
        char color
        varchar icon
    }
    TRANSACTIONS {
        bigint id PK
        bigint user_id FK
        bigint category_id FK "nullable"
        varchar type "income or expense"
        bigint amount_cents "greater than zero"
        varchar description "nullable"
        date occurred_on
    }
    BUDGETS {
        bigint id PK
        bigint user_id FK
        date month "first day, unique per user"
        bigint limit_cents
        smallint alert_threshold "percent"
    }
    BUDGET_LIMITS {
        bigint id PK
        bigint budget_id FK
        bigint category_id FK "unique per budget"
        bigint limit_cents
    }
```

## Architecture

The browser loads one page and talks to a versioned JSON API on the same origin.

```mermaid
flowchart LR
    subgraph Browser
        Pages --> Composables --> Client[API client]
    end
    subgraph Laravel
        Request[Form Request + Policy] --> Controller --> Service[Action or Service]
        Service --> Resource[API Resource]
    end
    Client -->|"session cookie + CSRF token"| Request
    Service --> DB[(PostgreSQL)]
    Resource -->|JSON| Client
```

The main decisions, their reasons and the API reference are in
[docs/architecture.md](docs/architecture.md). In short:

- Money is stored as integer cents, so there are no rounding errors.
- The database itself guarantees that a transaction and its category have the same owner and type.
- Records of other users answer with 404, so their ids cannot be probed.
- Reports are aggregated in SQL, and the number of queries does not depend on the amount of data.

```text
app/
├── Actions/          Write operations that span several tables
├── Data/             Immutable value objects: filters, totals, budget usage, reports
├── Enums/
├── Http/             Controllers, Form Requests, API Resources, middleware
├── Models/
├── Policies/
└── Services/         Reports, budget calculations, CSV export
resources/js/
├── api/              HTTP client and typed endpoints
├── components/       Forms and lists, ui/ for generic parts, charts/ for Chart.js
├── composables/      Data loading, form submission, filters, theme
├── layouts/  pages/  stores/  utils/
└── types.ts          Types of the API responses
tests/                Feature and unit tests of the backend
```

## Limitations

- An account has one currency. Changing it changes how amounts are displayed and does not convert them.
- There is no password recovery by email, because the project does not depend on a mail service.
- Behind a reverse proxy, configure Laravel's
  [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies) and set
  `SESSION_SECURE_COOKIE=true`.
