# Invoice Revisions and Approvals

A small Laravel + Vue 3 application for a fictional stationery studio. Supplier invoices keep a full
version history, and every version goes through two approval levels (Team Lead, then Finance).
Each reviewer's decision is recorded against the exact version they saw.

## Tech stack

- Laravel 13 (PHP 8.5) with the official Vue starter kit (Inertia.js, Tailwind CSS)
- Vue 3 + TypeScript
- SQLite
- Pest (Laravel feature tests) and Vitest + Vue Test Utils (component test)

## Requirements

- PHP 8.3+ and Composer
- Node.js 20+ and npm

## Setup

```bash
git clone https://github.com/Sumayaa20/invoice-approvals.git
cd invoice-approvals

composer install
npm install

cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed
```

## Seeding the demo data

`php artisan migrate --seed` in the setup above already creates the three demo accounts
(see `database/seeders/DatabaseSeeder.php`).

To reset the database and seed it again at any time:

```bash
php artisan migrate:fresh --seed
```

## Running the app

The app needs two commands running at the same time, each in its own terminal window
(both inside the project folder):

```bash
# Terminal 1: Laravel server
php artisan serve
```

```bash
# Terminal 2: Vite (builds the Vue pages)
npm run dev
```

Then open http://localhost:8000 and log in with one of the demo accounts below.

## Demo logins

All passwords are `password`. All data is fictional.

| Role             | Email                |
| ---------------- | -------------------- |
| Author           | author@example.com   |
| Team Lead        | teamlead@example.com |
| Finance Reviewer | finance@example.com  |

## Running the tests

```bash
php artisan test   # Laravel feature tests (cases A–D from the brief)
npm run test       # Vue component test (switching between versions)
```

## Paper Finch example walkthrough

1. **Author**: Invoices → New invoice → Paper Finch / Notebooks / 10 / 12.50 → Create draft → Submit (RM125.00).
2. **Team Lead**: open INV-1001 → Approve.
3. **Finance**: Return with the reason "Delivery note confirms eight notebooks."
4. **Author**: Create v2 → Edit draft → quantity 8 → Save → Submit (RM100.00).
5. **Finance** cannot approve v2 yet. **Team Lead** approves v2, then **Finance** gives final approval.
6. Switch between **v1** and **v2** to see each version's own values and history.

## How it works

- **Data model**: `invoices` holds the stable reference (INV-1001). `invoice_versions` stores each
  version as its own row (v1, v2…), with its fields, status and total. `decisions` records who did
  what to which version, when, and the reason for a return.
- **Money**: prices and totals are stored as whole sen (RM12.50 = 1250), and the total is
  calculated on the server, so the maths is always exact.
- **Workflow rules** live in one class, `app/Services/InvoiceWorkflow.php`. The controller only
  validates input and calls it.
- **Duplicate and stale decisions**: each status change is a conditional update inside a
  transaction (`UPDATE … WHERE status = <expected>`). If another tab or reviewer already moved the
  version, nothing changes and the request is rejected. SQLite ignores row locks, so this is what
  makes it safe. As a second safety net, the database has unique constraints:
    - one decision of each type per version (`invoice_version_id, action`)
    - only one open version (draft or in review) per invoice (a partial unique index)
- **Roles**: the Vue pages only show the buttons the signed-in role can use, but Laravel re-checks
  the role, the target version and its current stage on every action.
- **Dashboard**: shows invoice counts and a "Needs your action" list for the signed-in role.

## How I verified it

- Feature tests for every case in the brief (A–D), including double clicks, stale v1 decisions and
  the database blocking a second draft.
- A Vue component test that switches from v2 to v1 and checks the total, quantity and return reason.
- Ran the full Paper Finch example by hand as all three roles (screenshots below).
- Tried invalid input (blank reason, zero quantity, non-numeric price) and checked the error messages.

## Unfinished work and possible improvements

All requirements in the brief are complete. With more time, I would improve:

- **Version comparison**: highlight what changed between versions (e.g. quantity 10 → 8), so a
  reviewer can see the correction at a glance.
- **Multiple line items**: support several items per invoice instead of a single quantity and price.
- **Time zones**: history times are always shown in Malaysia time. A better approach is to send
  UTC times to Vue and let the browser show them in each user's own time zone.
- **Invoice list**: no pagination or search yet.

## Screenshots

**v1 (returned by Finance):**

![v1](docs/screenshots/v1.png)

**v2 (final approval):**

![v2](docs/screenshots/v2.png)
