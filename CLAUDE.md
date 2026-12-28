# Trims ERP (garments accessories trading and management)

Laravel 13 / PHP 8.3 back office for a garments accessories trader: products, stock, purchase, sales, export and import, double entry accounts, HR and reports. Built phase by phase from the client's 19-section feature list (kept in the first conversation, 2026-11-01). Started from the `Resturant Management` skeleton (Tabler panel, generic CRUD, CSP, AJAX shell); the panel layout follows the ApexStore template in `D:\my project\admin template` (grouped collapsible sidebar, breadcrumb top bar, light / dark / device theme) without its gradients and effects.

Demo data: Meghna Trims & Accessories (MTA, branches Head office Uttara, Ashulia, Chattogram) and Meghna Packaging (MPK). Names, addresses, BIN and phones are placeholders.

## Run locally
- MySQL via XAMPP, database `garments_erp` (root, no password). `php artisan migrate --seed`, then `php artisan serve --port=8200`.
- Super admin `admin@meghnatrims.com`; every seeded account uses `SEED_ADMIN_PASSWORD` from `.env`. Keep that value in double quotes: an unquoted `#` starts a comment and cuts the password.
- Tests: `php artisan test` (sqlite in memory). Formatter: `vendor/bin/pint`.

## Decisions (asked 2026-11-01)
- Multi-company in one database: every business table has `company_id`; models use `BelongsToCompany` (global scope + stamp on create). `App\Support\CompanyContext` decides the company: forced (`set` / `runAs`) for console, seeders and tests, else the session choice limited to `User::companyIds()`, else the person's oldest company. A signed-in person with no company gets id 0 (matches nothing). Never query company data with `withoutGlobalScopes()` in panel code.
- Branch scope inside a company: `users.branch_id` locks a person to one branch (`BranchScope`); head office picks a branch in the top bar or sees all. Branch-scoped resources set `'branch_scoped' => true`.
- Accounts will be full double entry with automatic postings from sales, purchase, payments and expenses (later phase).
- Admin panel is Tabler 1.0 from jsDelivr, no build step: `public/assets/admin/admin.css` + `admin.js` (Alpine CSP build).

## Permissions
- `config/permissions.php`: modules grouped for the role matrix, each with its allowed actions (view, create, edit, delete, approve, export). Roles store `{"module": ["view", ...]}`; `Role::cleanPermissions` drops unknown modules and any module without view.
- Check with `$user->canDo('module', 'action')`, `@can('module.action')`, route middleware `can:module.action`; `admin:<module>` needs view. `Gate::before` passes super admins (`users.is_admin`, not fillable, set with `forceFill`; same for `is_active`).
- Sidebar comes from `config/navigation.php` through `App\Support\Navigation`; links a person cannot view are left out.
- Adding a module: add it to `config/permissions.php`, the sidebar config, the role presets in `DatabaseSeeder::ROLES`, then build it.

## Generic CRUD
- `config/admin.php` + `Admin\ResourceController` (header comment lists field types and options). Per action permission, company-scoped `unique` and `exists` rules (a picked record must be in the current company), soft delete bin with restore when the model uses `SoftDeletes`, CSV export with formula neutralising, `on_created` invokable hook (`SetUpCompany` for companies).
- Config arrays must stay serialisable (no closures) for `config:cache`; use `[Class, 'method']` for option lists.

## Audit
- `RecordsActivity` trait writes `activity_logs` on create, change (old and new values), delete, restore; hidden attributes show only as "changed". Sign in / out and settings changes call `Activity::log`. Lines have no edit or delete. `Activity::$enabled = false` during seeding.
- `login_histories`: every attempt, successful or not, plus sign out time.
- Accounts are soft deleted, never removed, so history keeps the name.

## Masters (Phase 1)
- Companies (create runs `SetUpCompany`: head office branch, main warehouse, trims units, VAT rates, July to June financial year, one number series per `DocumentType`), branches, warehouses (manager, user access via `user_warehouse`), units with base unit and factor (Dozen = 12 Pieces, Gross = 144), currencies (global), exchange rates per company and date (`ExchangeRate::rateFor`), VAT and tax rates, financial years (one current), document numbers.
- `DocumentNumber::next(DocumentType, date)` locks the series row; call it inside the transaction that saves the document. Format `INV-26-00042` with yearly reset.

## Template mode (2026-11-01)
- The user asked for every option of the 19-section feature list in the menu, as a template. `config/navigation.php` holds the full menu (Products, Inventory, Sales, Purchase, Export and import, Accounts, Expenses and income, HR and payroll, Reports, Setup, Administration).
- A menu link whose route does not exist yet opens `admin.page` (`pages/{key}`, `Admin\PageController`): title, filters, final columns and sample rows from `App\Support\TemplatePages` (key = route name without "admin." plus params, for example `documents.index.sales_invoice`). The permission is the menu entry's module. Building a module = add its real route with the same name; the menu switches to it on its own.
- Reports: `pages/reports.index` lists every report in `TemplatePages::reports()`; each opens `reports.show.<key>`.
- Dashboard shows the spec's blocks with sample figures (marked on the page); setup checklist and activity are live.
- Already in place for the real build: full schema (`2026_11_01_000200_create_business_tables`), models, `Services\Ledger` (double entry), `Services\Stock` (movement ledger, average cost), `Services\PaymentPosting`, `Services\DocumentPosting` (confirm / approve / cancel with stock and voucher postings; no controller or screens yet), default chart of accounts in `SetUpCompany`, generic CRUD screens for categories, brands, sizes, colours, racks, party categories, LCs, shipments, containers, shipping lines, forwarders, ports, chart of accounts, expense and income categories, employees, departments, designations, advances, performance reviews. Settings tabs for invoices and printing, SMTP, SMS, WhatsApp and alerts exist (secrets encrypted via `Support\SecretSetting`), not wired to sending yet.

## Phases
1. Foundation (done 2026-11-01): companies, branches, warehouses, roles and permission matrix, users with company / branch / warehouse access, activity log, login history, masters, settings, dashboard setup checklist.
2. Next: product catalogue (categories, subcategories, brands, sizes, colours, variants, SKU, barcode, price tiers, Excel import), customers and suppliers.
3. Then inventory ledger, purchase, sales, accounts, export / import, expenses, HR, reports, notifications, backup, 2FA.
