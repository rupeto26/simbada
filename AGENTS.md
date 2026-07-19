# Repository Guidelines

## Project Structure & Module Organization

This is a Laravel 13 inventory application. Domain code lives in `app/`: models are in `app/Models`, controllers in `app/Http/Controllers`, and middleware in `app/Http/Middleware`. Define browser routes in `routes/web.php` and console tasks in `routes/console.php`. Blade templates are grouped by feature under `resources/views` (for example, `resources/views/items`). Front-end entry points are `resources/css/app.css` and `resources/js/app.js`; assets are served from `public/`. Database migrations, factories, and seeders belong under `database/`. Put isolated tests in `tests/Unit` and HTTP/database workflows in `tests/Feature`. Deployment notes are in `DEPLOYMENT.md` and `docs/`.

## Build, Test, and Development Commands

- `composer setup` installs dependencies, creates `.env`, generates the app key, migrates the database, and builds assets.
- `composer dev` starts the Laravel server, queue listener, log viewer, and Vite dev server together.
- `composer test` clears cached configuration and runs the PHPUnit suite.
- `npm run dev` runs only Vite with hot reload; `npm run build` creates production assets.
- `php artisan migrate` applies new schema migrations.
- `vendor/bin/pint` formats PHP code using Laravel Pint.

## Coding Style & Naming Conventions

Follow `.editorconfig`: UTF-8, LF endings, four-space indentation, final newlines, and two spaces for YAML. Follow PSR-12/Laravel conventions. Use `PascalCase` for classes, `camelCase` for methods and variables, and `snake_case` for database columns. Name controllers and models by domain (`ItemController`, `StockMovement`), migrations descriptively, and Blade partials with a leading underscore such as `_form.blade.php`. Keep controllers focused.

## Testing Guidelines

Tests use PHPUnit 12 through Laravel's test runner. Test files must end in `Test.php`, mirror the behavior under test, and use descriptive method names. The suite uses an in-memory SQLite database, array-backed cache/session/mail, and synchronous queues as configured in `phpunit.xml`. Add feature coverage for routes, authorization, validation, and persistence; reserve unit tests for logic without framework integration. Run `composer test` before submitting changes.

## Commit & Pull Request Guidelines

The history currently contains only an initial commit, so no project-specific commit convention is established. Use short, imperative subjects such as `Add stock opname approval flow`, and keep each commit scoped to one concern. Pull requests should explain the problem and solution, list migration or configuration impacts, link related issues, and include screenshots for Blade/UI changes. Report test and build commands run. Never commit `.env`, credentials, generated logs, or local database files; update `.env.example` when introducing required configuration.
