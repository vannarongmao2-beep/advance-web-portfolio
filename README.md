# Relay Project Management System

Engineering-first project management workspace built with **Laravel**, **SQLite**, and **Tailwind CSS** following the Relay design system (`design-ref/relay_design_system.md`).

## Quick Start (≤ 5 Steps)

1. Install PHP & JS dependencies:
   ```bash
   composer install && npm install
   ```
2. Configure environment & database:
   ```bash
   cp .env.example .env && php artisan key:generate
   ```
3. Run migrations and seed demo data:
   ```bash
   php artisan migrate:fresh --seed
   ```
4. Build frontend assets:
   ```bash
   npm run build
   ```
5. Start the server:
   ```bash
   php artisan serve
   ```

## Demo Logins

All seeded accounts use password: `password` (or use the one-click buttons on `/login`).

| Role | Name | Email |
| :--- | :--- | :--- |
| Admin | Elena Brooks | `admin@relay.test` |
| Project Manager | Maya Lin | `pm@relay.test` |
| Product Owner | David Chen | `po@relay.test` |
| Developer | Alex Rivera | `dev@relay.test` |
| QA Engineer | Samira Khan | `qa@relay.test` |

## Testing & Formatting

```bash
php artisan test
./vendor/bin/pint
```
