# Relay Project Management System — Agent Guidelines

## Stack & Architecture
- **Backend:** Laravel 13, PHP 8.6, SQLite (`pdo_sqlite`)
- **Frontend:** Blade, Tailwind CSS v4 (Vite), Google Fonts (`Outfit`, `Work Sans`, `Fira Code`)
- **Design System:** `design-ref/relay_design_system.md` (Deep Teal `#005C55`, Crimson `#DC2626` strictly for S1/over-WIP/blocked)

## Rules
- Use **Enums** (`app/Enums/`) for roles, profiles, statuses, severities, priorities, and criticalities.
- Keep **controllers thin**; put all business logic in **Service classes** (`app/Services/`).
- Validate mutations with **Form Requests** (`app/Http/Requests/`).
- Guard access with **Policies** (`app/Policies/`).
- Always eager-load relationships with `with()` on Board and Backlog queries to prevent N+1 queries.
- Run `./vendor/bin/pint` and `php artisan test` before finishing changes.
