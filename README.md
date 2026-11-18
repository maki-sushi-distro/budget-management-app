# Budget Planner

Budget Planner is a personal finance web application designed to help students and allowance-based users plan meals, track everyday expenses, and understand how much money remains each week and month.

The application centers on three questions:

- How much can I spend today?
- How much of my weekly and monthly allowance have I used?
- How much will remain after meals and other expenses?

## Project status

This project is under development. The repository contains a Laravel API with authentication, budgeting, expense management, categories, and reporting implementations. The React frontend currently displays the Vite starter screen; the application pages and end-to-end user experience are still being built.

The features below describe the intended application. PWA installation, Recharts visualizations, and production hosting are planned rather than completed capabilities. This README does not certify a production deployment or passing runtime tests.

## Core features

| Feature | Purpose |
| --- | --- |
| Monthly allowance | Maintain a separate allowance and budget plan for each month. |
| Daily meal budget | Set a daily meal limit and select the weekdays it applies to. |
| Planned allocations | Reserve money for transportation, school supplies, subscriptions, and other needs. |
| Expense tracking | Record an amount, date, category, and optional description; edit or delete entries. |
| Weekly summaries | Compare planned budgets with actual spending across Sunday–Saturday weeks. |
| Monthly reports | Review spending totals, category breakdowns, and remaining allowance. |
| Account access | Support registration, session login, Google authentication, email verification, and password recovery. |
| Mobile experience | Provide a responsive interface with planned PWA installation on mobile devices. |

## How budgeting works

**Planned budgets and actual expenses are separate.** Setting a daily meal budget reserves money in the plan; it does not record a purchase. Actual allowance decreases when an expense is recorded.

```text
Planned meal budget = Daily meal limit × Eligible days in the month
Planning balance   = Monthly allowance − Planned meals − Other planned allocations
Actual spending    = Recorded meal expenses + Recorded non-meal expenses
Actual balance     = Monthly allowance − Actual spending
```

For example:

| Item | Amount |
| --- | ---: |
| Monthly allowance | ₱10,000.00 |
| Daily meal limit | ₱150.00 |
| Eligible meal-budget days | 22 |
| Planned meal budget | ₱3,300.00 |
| Other planned allocations | ₱1,800.00 |
| Planning balance | **₱4,900.00** |
| Recorded expenses | ₱1,950.00 |
| Actual balance | **₱8,050.00** |

Showing both balances helps users distinguish money reserved for future needs from money already spent. Laravel owns financial calculations and request validation. The current backend calculates money in integer centavos and stores sensitive financial fields in encrypted payloads.

## Technology stack

| Layer | Technology | Status |
| --- | --- | --- |
| Frontend | React, TypeScript, Vite | Scaffold and API helper present |
| Styling | Tailwind CSS, shadcn/ui | Configured |
| Backend | Laravel REST API | Implemented in `backend/` |
| Database | PostgreSQL | Backend database target |
| Authentication | Laravel Sanctum and Socialite | Backend implementation present |
| Charts | Recharts | Planned |
| Mobile installation | Progressive Web App | Planned |
| Frontend hosting | Vercel | Proposed target; configuration present |
| Backend hosting | Render | Proposed target |

## Architecture

```text
React web interface
  Dashboard · Monthly planner · Expenses · Reports
                         |
                  Laravel REST API
  Authentication · Validation · Budget calculations · Reports
                         |
                     PostgreSQL
  Users · Monthly budgets · Categories · Allocations · Expenses
```

The backend uses cookie-based SPA authentication with Sanctum. Sensitive domain data is encrypted using per-user keys; see the backend documentation for key management and recovery details.

## Planned application pages

| Page | Main function |
| --- | --- |
| Dashboard | View allowance, daily meal limit, spending, balance, and recent expenses. |
| Daily Budget | Review daily meal limits and spending. |
| Weekly Summary | Compare weekly planned and actual amounts. |
| Monthly Planner | Set allowance, meal-budget days, and category allocations. |
| Expenses | Add, edit, delete, search, and filter expense records. |
| Reports | Explore spending charts, category breakdowns, and history. |
| Settings | Manage account and budgeting preferences. |

## Repository structure

```text
budget-planner-app/
├── backend/           # Laravel API, migrations, tests, and API documentation
│   ├── app/           # Domain logic, services, controllers, and security
│   ├── docs/          # OpenAPI contract and operational documentation
│   ├── postman/       # API collection and local environment template
│   └── tests/         # Unit and feature tests
├── frontend/          # React + TypeScript application
│   ├── public/        # Static assets
│   ├── src/           # Components, styles, and API helper
│   └── tests/         # Frontend API helper tests
└── README.md
```

## Local development

Install Node.js and npm compatible with the frontend's Vite version, PHP and extensions compatible with `backend/composer.lock`, Composer, and PostgreSQL. Configure Google OAuth credentials if testing Google sign-in. Email flows also require a configured mail transport or a local mail log.

### Backend

From the project root:

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Copy the environment template only for a new setup; preserve an existing `.env`. Configure PostgreSQL credentials, application URLs, mail, Sanctum domains, and the independent data-security keys before running migrations. For local development without Redis, set `SESSION_DRIVER=file`, `CACHE_STORE=file`, and `QUEUE_CONNECTION=sync`.

Follow the [backend setup instructions](backend/README.md) for generating and configuring the encryption keys, then start the API:

```powershell
php artisan migrate
php artisan serve
```

### Frontend

In a separate terminal, from the project root:

```powershell
cd frontend
npm install
npm run dev
```

Open the local URL printed by Vite. The frontend includes the student landing page, manual/Google account entry, email verification and a minimal account-success screen. Vite forwards `/api`, `/sanctum` and `/auth/google` to Laravel at `http://127.0.0.1:8000`. Keep your frontend hostname, Sanctum stateful domain/port and Google callback configuration consistent; see the [frontend instructions](frontend/README.md).

### Available checks

Run frontend checks from `frontend/`:

```powershell
npm run lint
npm test
npm run build
```

Run backend checks from `backend/`:

```powershell
php artisan test
composer validate --strict
```

See the backend README for PostgreSQL-specific tests, formatting checks, and encrypted-storage verification.

## API documentation

The implemented API uses the `/api/v1` prefix. Key routes include:

| Method | Endpoint | Purpose |
| --- | --- | --- |
| POST | `/api/v1/register` | Register an account |
| POST | `/api/v1/login` | Sign in |
| POST | `/api/v1/logout` | Sign out |
| GET | `/api/v1/me` | Retrieve the authenticated user |
| GET | `/api/v1/dashboard` | Retrieve the financial overview |
| GET, PUT | `/api/v1/budgets/{month}` | Retrieve or save a monthly plan |
| GET, POST | `/api/v1/expenses` | List or record expenses |
| PATCH, DELETE | `/api/v1/expenses/{expense}` | Update or delete an expense |
| GET, POST | `/api/v1/categories` | List or create categories |
| GET | `/api/v1/reports/weekly` | Retrieve a weekly summary |
| GET | `/api/v1/reports/monthly` | Retrieve a monthly breakdown |

Protected financial endpoints require an authenticated, verified account. Consult the [OpenAPI contract](backend/docs/api/openapi.yaml) for request formats, query parameters, responses, and additional authentication and category routes. A [Postman collection](backend/postman/collections/budget-planner-api.postman_collection.json) and [local environment template](backend/postman/environments/local.postman_environment.json) are included for API development.

## Roadmap

- Verify registration, login and email verification with the intended running backend and real Google/mail configuration; build password recovery screens.
- Build the monthly planner, daily meal budget, and expense tracker interfaces.
- Add dashboard cards, weekly summaries, and category charts.
- Complete responsive layouts and PWA manifest, icons, and service worker configuration.
- Validate financial calculations, authentication, and deployment configuration before release.
- Explore savings goals, recurring expenses, and offline expense entry with synchronization in later versions.

The planned PWA will allow users to install the application from a supported browser. Offline expense recording is a later enhancement; the backend remains the source of truth for balances.

## Further documentation

- [Backend setup and security model](backend/README.md)
- [API contract](backend/docs/api/openapi.yaml)
- [Encryption key recovery runbook](backend/docs/security/key-recovery-runbook.md)
