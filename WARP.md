# WARP.md

This file provides guidance to WARP (warp.dev) when working with code in this repository.

Project overview
- Monorepo with a Next.js frontend in client and a Laravel 12 backend/API in server.
- Auth is Laravel Sanctum-based (Breeze API scaffold). Frontend talks to the backend via NEXT_PUBLIC_BACKEND_URL.

Common commands
- Install dependencies
  - Frontend: cd client && npm install
  - Backend: cd server && composer install
- Local env setup (backend)
  - cd server
  - Copy env: copy .env.example .env (PowerShell) or cp .env.example .env (bash)
  - Generate key: php artisan key:generate
  - Database (uses SQLite by default in .env.example): php artisan migrate
- Run dev servers
  - Backend API: cd server && php artisan serve
  - Frontend app: cd client && npm run dev
- Build and run frontend
  - Build: cd client && npm run build
  - Start (prod): cd client && npm start
- Lint and format
  - Frontend lint: cd client && npm run lint
  - Frontend autofix: cd client && npm run lint:fix
  - Backend PHP style (Pint): cd server && vendor\bin\pint (on Windows) or ./vendor/bin/pint (Unix)
- Tests (backend)
  - All tests: cd server && composer test
  - Single test by name: cd server && php artisan test --filter=AuthenticationTest
  - Using Pest directly (optional): cd server && vendor\bin\pest --filter=AuthenticationTest

Environment configuration
- client/.env.example shows NEXT_PUBLIC_BACKEND_URL (e.g., http://localhost:8000). Create client/.env.local with that value.
- server/.env.example includes FRONTEND_URL (default http://localhost:3000) plus optional Google OAuth and PayMongo keys. Do not commit real secrets.

High-level architecture and code structure
- Backend (server)
  - Framework: Laravel 12, PHP 8.2 (composer.json). Testing: Pest + PHPUnit (phpunit.xml, tests/Feature and tests/Unit).
  - HTTP layer: app/Http/Controllers contains route handlers; routes/api.php defines JSON API; routes/web.php is present but the app is API-first.
  - Auth and middleware: Laravel Sanctum; custom middleware in app/Http/Middleware (e.g., EnsureActiveSubscription.php, EnsureEmailIsVerified.php).
  - Domain models (selected): SubscriptionPlan, SubscriptionTransaction, FundAllocation, AidRequest, Disbursement, Liquidation, Notification, User, SystemRole, etc. Located in app/Models with corresponding migrations in database/migrations.
  - Services: app/Services encapsulates core workflows (e.g., AccessSuspensionService, DirectorNotificationService, FreeTrialService, LiquidationSummaryService).
  - Console commands: app/Console/Commands includes subscription life-cycle tasks (expire/suspend/renew) and data maintenance jobs.
  - Realtime/events: Laravel Reverb configured (config/reverb.php). Notifications and events under app/Events and app/Notifications. resources/js/echo.js shows Echo bootstrap for broadcasting.
  - PDFs and reporting: barryvdh/laravel-dompdf; Blade templates under resources/views/pdf for receipts and summaries.
  - Storage and queues: queue connection defaults to database (ENV). Queue workers typically run via php artisan queue:work. Long-running listeners and jobs are used by several flows.
  - Testing layout: Pest bootstrap in server/tests/Pest.php and a base TestCase. Feature tests cover Auth and protected routes (e.g., tests/Feature/Auth/*, DisbursementRoutesAuthTest.php).
- Frontend (client)
  - Framework: Next.js 14 (app/ directory). React 18, SWR for data fetching, axios for HTTP, Tailwind CSS, Headless UI and Heroicons.
  - Route groups by role/area: app/(auth) for auth flows; app/(staff), app/(beneficiary), app/(financial), app/(admin) for role-specific dashboards and pages. Each page.js under these paths maps to a screen in the product.
  - Auth integration: Mirrors Breeze Next pattern using Sanctum cookies. The client README references a useAuth hook (common in Breeze Next setups) and requires NEXT_PUBLIC_BACKEND_URL to point at the Laravel API origin.
  - Realtime: laravel-echo and pusher-js are dependencies; check any Echo setup in client or rely on server/resources/js/echo.js as reference when wiring real-time features.

Cash Disbursement flow (app-specific)
- Status progression: finance_disbursed → caseworker_received → caseworker_disbursed → beneficiary_received.
- Key API endpoints (all auth-protected via Sanctum):
  - GET /api/disbursements/finance/ready — finance queue of approved requests
  - POST /api/aid-requests/{id}/disburse — finance releases cash to caseworker
  - POST /api/disbursements/{id}/caseworker-receive — caseworker acknowledges
  - POST /api/disbursements/{id}/caseworker-disburse — caseworker releases to beneficiary
  - POST /api/disbursements/{id}/beneficiary-receive — beneficiary confirms; finance notified
  - GET /api/my-disbursements — role-scoped list
- Frontend pages mapping:
  - Finance: /cash-disbursement
  - Caseworker: /caseworker-disbursements
  - Beneficiary: /disbursements

Conventions and notes
- Prefer php artisan test or composer test for backend testing; use --filter to target a single test or method.
- When adding backend endpoints, place controllers under app/Http/Controllers and register in routes/api.php; align client axios calls to NEXT_PUBLIC_BACKEND_URL.
- For code style in PHP, run Pint before opening PRs. For the client, use npm run lint and npm run lint:fix.
