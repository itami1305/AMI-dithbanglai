<laravel-boost-guidelines>
=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

## Local server port (always 8300)

- The local Laravel web server always runs on port **8300** (`SERVER_PORT` and `APP_URL` in `.env`), including for testing, manual checks and screenshots. Never start it on another port (8301, 8000, ...), pass a different `--port`, or override `SERVER_PORT` / `APP_URL` through environment variables or scripts.
- Never point the mobile app (`../app-mobile`) at another port, e.g. through a `.env*.local` file.
- If 8300 is already serving this project, reuse it; if nothing is running, start it on 8300. If another program holds the port, tell the user instead of switching ports.
- If a separate database or test data is needed, **stop and ask the user first**. Do not start a second server, and do not write sample data to the MySQL database on your own. Automated tests (`php artisan test`) need no server and can run as usual.

## Admin interface standards

- When changing the admin UI, inspect the actual page in a browser and use visual review (including screenshots) to identify layout or usability issues. Iterate on the implementation and review again until the result is satisfactory; do not claim visual verification if it was not performed.
- Admin CRUD lists must fit the available viewport without requiring horizontal scrolling. Show only fields useful for scanning and managing records; omit internal or low-value fields from the list while keeping them available in the detail/edit form. A column may stack multiple related values of the same kind on separate lines to use space efficiently. Keep typography readable and use clear pagination rather than making a long list scroll inside a constrained container.
- Create, edit, and detail views must open in an iframe modal from their list page where the workflow permits. Preserve a direct URL fallback for accessibility and errors.
- Use purpose-built form controls for special data: searchable select (`select-filter`), searchable multi-select (`multiselect-filter`), file upload (`uploadfile`), and rich HTML text editing (`text-area`/HTML editor). Keep server-side validation authoritative and preserve existing data formats.
- Before finalizing an admin UI change, run the relevant tests and inspect the rendered pages at desktop and mobile widths. Report blockers (such as unavailable database drivers) rather than marking tests as passed.

## Modals (mandatory: one shared file per modal)

- Every modal, dialog, popup or drawer must live in its own Blade file and be pulled in with `@include` or a component tag. Never write modal markup (or a modal's form) inline in a page or layout, even when only one page uses it.
- Before creating a modal, search the existing ones and reuse or extend them. Never build a second modal frame or a second open/close script:
  - Public site: `<x-modal>` (`resources/views/components/modal.blade.php`) is the only frame. Each modal is `resources/views/partials/<name>-modal.blade.php`, included through `@push('modals')` and opened with `data-open-modal="<id>"`. The navigation drawer (`partials/mobile-menu-modal.blade.php`) is the only one with its own frame.
  - Admin: `<x-admin.frame-dialog />` is the only dialog, already in `admin/layout.blade.php`. Open a page in it with `data-modal-url`; the page itself is the modal's file.
  - Admin forms opened in the dialog: use `@include('admin.partials.modal-field')` (it includes `@csrf`) instead of hand-writing the hidden `modal` input.
- Keep the variables only a modal needs (old input, error bag) inside that modal's file, not in the page.
- Before finishing a UI change, check that no page or layout contains an inline `<x-modal`, `<dialog` or `role="dialog"`.

## Vietnamese address fields (province / ward)

- Every province (tỉnh/thành) field, in admin and public forms alike, must be a picker backed by `assets/data` (`province.json` + `ward.json`, the 34-province set). Never add a free-text province input. `provinceOld.json` is only for mapping old (63-province) names to current codes, e.g. when importing.
- Store an address as these columns: `province_code`, `province` (name), `ward_id`, `ward_name`, `address_detail` (house number, street, hamlet). Add a ward and detail line whenever the record holds a full address; a record that only needs the province may omit them.
- Reuse the existing pieces instead of rebuilding them: `App\Support\VietnamAddress` (`provinces()`, `wards()`, `rules()`, `attributes()`), the `App\Models\Concerns\HasAddress` trait (`fullAddress()`), the `admin.partials.address-fields` Blade partial, and the `admin.address.wards` endpoint that feeds the province → ward cascade (`data-ward-target`).
- Validate on the server that `province_code` exists and that `ward_id` belongs to it. Take the stored names from the data set, never from the request.
- Filters that list provinces (e.g. "Bạn đang ở tỉnh/thành nào?") must use the same data set or names stored from it, so values match across pages.

## System logging (audit + error log)

- Every login/logout and every data change must be logged; every handler must catch exceptions and log the details. Reuse the existing pieces, never write logs with ad-hoc `Log::info()` or a new channel:
  - `App\Support\SystemLog`: `audit($event, $context, $level)` writes to `storage/logs/audit-*.log` (90 days); `exception($e, $action, $context)` writes class, message, file:line, previous chain, sanitized input, stack trace and request context to `storage/logs/error-*.log` (30 days) and returns the `request_id` reference code.
  - `App\Listeners\LogAuthenticationEvents` (auto-discovered) logs `auth.login`, `auth.failed`, `auth.lockout`, `auth.logout`.
  - `App\Models\Concerns\Auditable` logs `data.created` / `data.updated` (old → new) / `data.deleted` with the actor. Every new model must `use Auditable;`.
- Writes that bypass Eloquent model events (`upsert`, `insert`, query-builder `update`/`delete`, pivot `sync`/`attach`/`detach`) must call `SystemLog::audit()` explicitly (`data.imported`, `data.synced`, ...).
- Web/admin controllers: wrap every public action body in `$this->tryAction('<việc đang làm, tiếng Việt>', function () use (...) { ... })`. Pass the error bag (`'lead'`, `'partner'`) for public forms; admin pages show `session('system_error')` from the layout. API controllers use `$this->attempt()` from `ApiController` (5xx are also written to the error log via `ApiException::report()`).
- Expected exceptions (validation, HTTP 4xx, model not found, auth) are rethrown and not logged as errors; do not catch them yourself just to log.
- Never log secrets or raw personal data: pass values through `SystemLog::sanitize()` (passwords/tokens → `[ẩn]`, phone numbers masked to the last 3 digits). Add new sensitive keys to `SystemLog::REDACTED` / `SystemLog::MASKED`.
- Logging must never break the request: keep `SystemLog` writes inside its own fallback; do not add logging that can throw.
- Tests: `phpunit.xml` sets `LOG_AUDIT_CHANNEL`/`LOG_ERROR_CHANNEL` to `null`; to assert log output, point `logging.audit_channel` / `logging.error_channel` at a Monolog `TestHandler` channel (see `tests/Feature/SystemLogTest.php`).

## File uploads

- Save every uploaded file with `App\Support\FileUpload::store($file, $directory, $disk)`, never `$file->store()`, `storeAs()`, `move()` or `Storage::put()` directly. It creates the destination folder (and a local disk's root, e.g. `public/uploads`) when missing, then saves, and throws a `RuntimeException` naming the folder when the folder cannot be created/written or the save fails. Disks are configured with `'throw' => false`, so a direct `store()` can fail silently and return `false`.
- To write other files (exports, generated images) into a folder that may not exist yet, call `FileUpload::ensureDirectory($directory, $disk)` first.
- Let the exception reach `tryAction()` / `attempt()` so it is logged; do not swallow it. When the database write after a save fails, delete the just-saved file (see `SiteSettingController::save()`); delete the replaced file only after the new one is saved.
- Public files (website images) go on the `uploads` disk (`public/uploads`); private documents go on the `local` disk (`storage/app/private`) and are served through a controller action. Both folders are git-ignored and may be missing on a fresh server or Docker volume.
- Tests: use `Storage::fake($disk)`; see `tests/Feature/FileUploadTest.php`.
