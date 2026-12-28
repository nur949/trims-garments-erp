<?php

/*
|--------------------------------------------------------------------------
| Panel resources
|--------------------------------------------------------------------------
| Admin\ResourceController renders list, create and edit screens from these
| definitions. 'module' is the permission module (config/permissions.php):
| list needs view, the form needs create or edit, delete and restore need
| delete, CSV export needs export.
|
| Field types: text, code (upper case), textarea, image, number, decimal
| (precision), money, toggle, select (options or options_from), belongs
| (model + display, or options_from), date, email, url.
| Field options: rules, col, help, default, default_today, unique (per
| company for company scoped models), create_only, group (side card).
| Resource options: creatable, deletable, export, on_created (invokable
| class run after a create), branch_scoped, stamp_user, quick (fields of
| the "+ New" dialog), label (option text for quick add).
|
| Company scoped models (BelongsToCompany) are filtered and stamped by the
| model itself. Picked records ("belongs") are checked to be in the company.
*/

use App\Actions\PostEmployeeAdvance;
use App\Actions\SetUpCompany;
use App\Enums\DocumentType;
use App\Models;

$active = ['type' => 'toggle', 'label' => 'Active', 'default' => true, 'group' => 'Status'];
$order = ['type' => 'number', 'label' => 'Sort order', 'default' => 0, 'rules' => 'nullable|integer|min:0|max:9999', 'help' => 'Lower numbers come first.', 'group' => 'Status'];
$code = fn (string $help) => ['type' => 'code', 'label' => 'Code', 'rules' => 'required|string|max:12|alpha_dash:ascii', 'unique' => true, 'col' => 4, 'help' => $help];

return [

    'resources' => [

        'companies' => [
            'module' => 'companies',
            'model' => Models\Company::class,
            'title' => 'Companies', 'singular' => 'Company',
            'search' => ['name', 'code', 'legal_name', 'phone'],
            'order' => ['name', 'asc'],
            'counts' => ['warehouses'],
            'on_created' => SetUpCompany::class,
            'columns' => [
                'logo' => ['type' => 'image'],
                'name' => ['label' => 'Company'],
                'code' => ['label' => 'Code'],
                'base_currency' => ['label' => 'Currency'],
                'warehouses_count' => ['label' => 'Warehouses', 'type' => 'count'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Trading name', 'rules' => 'required|string|max:160', 'col' => 8],
                'code' => $code('Short and unique, for example MTA. Shown on reports.'),
                'legal_name' => ['type' => 'text', 'label' => 'Legal name', 'rules' => 'nullable|string|max:190', 'help' => 'As on the trade licence, printed on invoices.'],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'rules' => 'nullable|string|max:40', 'col' => 6],
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'nullable|email|max:190', 'col' => 6],
                'website' => ['type' => 'url', 'label' => 'Website', 'rules' => 'nullable|url:http,https|max:190', 'col' => 6],
                'country' => ['type' => 'text', 'label' => 'Country', 'default' => 'Bangladesh', 'rules' => 'required|string|max:80', 'col' => 6],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'rules' => 'nullable|string|max:500', 'rows' => 2],
                'bin_number' => ['type' => 'text', 'label' => 'VAT registration (BIN)', 'rules' => 'nullable|string|max:40', 'col' => 4],
                'tin_number' => ['type' => 'text', 'label' => 'TIN', 'rules' => 'nullable|string|max:40', 'col' => 4],
                'trade_license' => ['type' => 'text', 'label' => 'Trade licence', 'rules' => 'nullable|string|max:60', 'col' => 4],
                'base_currency' => ['type' => 'select', 'label' => 'Base currency', 'options_from' => [Models\Currency::class, 'options'], 'default' => 'BDT', 'rules' => 'required|string|size:3', 'create_only' => true, 'help' => 'Books are kept in this currency. It cannot change once the company has entries.'],
                'logo' => ['type' => 'image', 'label' => 'Logo', 'group' => 'Logo', 'help' => 'PNG with a transparent background, about 400px wide. Printed on invoices and used as the favicon.'],
                'is_active' => $active,
            ],
        ],

        'warehouses' => [
            'module' => 'warehouses',
            'model' => Models\Warehouse::class,
            'title' => 'Warehouses', 'singular' => 'Warehouse',
            'quick' => ['name', 'code'],
            'search' => ['name', 'code', 'address'],
            'with' => ['manager'],
            'order' => ['name', 'asc'],
            'export' => true,
            'columns' => [
                'name' => ['label' => 'Warehouse'],
                'code' => ['label' => 'Code'],
                'manager' => ['label' => 'Manager', 'type' => 'relation', 'attribute' => 'name'],
                'phone' => ['label' => 'Phone'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'manager_id' => ['type' => 'belongs', 'label' => 'Warehouse manager', 'options_from' => [Models\User::class, 'companyOptions'], 'rules' => 'nullable'],
                'name' => ['type' => 'text', 'label' => 'Warehouse name', 'rules' => 'required|string|max:120', 'col' => 8, 'help' => 'For example Ashulia godown or Tongi store room.'],
                'code' => $code('Short and unique in this company, for example ASH1.'),
                'phone' => ['type' => 'text', 'label' => 'Phone', 'rules' => 'nullable|string|max:40', 'col' => 6],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'rules' => 'nullable|string|max:500', 'rows' => 2],
                'is_active' => $active,
            ],
        ],

        'units' => [
            'module' => 'masters',
            'model' => Models\Unit::class,
            'title' => 'Units', 'singular' => 'Unit',
            'quick' => ['name', 'short_name'],
            'search' => ['name', 'short_name'],
            'with' => ['baseUnit'],
            'order' => ['name', 'asc'],
            'columns' => [
                'name' => ['label' => 'Unit'],
                'short_name' => ['label' => 'Short'],
                'baseUnit' => ['label' => 'Made of', 'type' => 'relation', 'attribute' => 'name'],
                'factor' => ['label' => 'Factor', 'type' => 'number'],
                'allows_decimal' => ['label' => 'Decimals', 'type' => 'toggle'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:40', 'unique' => true, 'col' => 8, 'help' => 'For example Dozen, Gross or Yard.'],
                'short_name' => ['type' => 'text', 'label' => 'Short name', 'rules' => 'required|string|max:12', 'col' => 4, 'help' => 'Printed after quantities: 12 dz.'],
                'base_unit_id' => ['type' => 'belongs', 'label' => 'Made of', 'model' => Models\Unit::class, 'display' => 'name', 'rules' => 'nullable', 'col' => 6, 'help' => 'Leave empty for a unit of its own. Dozen is made of Pieces.'],
                'factor' => ['type' => 'decimal', 'label' => 'How many', 'precision' => 4, 'default' => 1, 'rules' => 'required|numeric|min:0.0001|max:999999', 'col' => 6, 'help' => 'Dozen = 12, Gross = 144.'],
                'allows_decimal' => ['type' => 'toggle', 'label' => 'Quantities can have decimals', 'group' => 'Status', 'help' => 'On for Kg, Meter and Yard. Off for Pieces.'],
                'is_active' => $active,
            ],
        ],

        'currencies' => [
            'module' => 'masters',
            'model' => Models\Currency::class,
            'title' => 'Currencies', 'singular' => 'Currency',
            'label' => 'code',
            'search' => ['code', 'name'],
            'order' => ['code', 'asc'],
            'deletable' => false,
            'columns' => [
                'code' => ['label' => 'Code'],
                'name' => ['label' => 'Currency'],
                'symbol' => ['label' => 'Symbol'],
                'decimals' => ['label' => 'Decimals', 'type' => 'number'],
                'is_active' => ['label' => 'In use', 'type' => 'toggle'],
            ],
            'fields' => [
                'code' => ['type' => 'code', 'label' => 'ISO code', 'rules' => 'required|alpha:ascii|size:3', 'unique' => true, 'create_only' => true, 'col' => 4, 'help' => 'Three letters, for example USD.'],
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:60', 'col' => 8],
                'symbol' => ['type' => 'text', 'label' => 'Symbol', 'rules' => 'required|string|max:8', 'col' => 6],
                'decimals' => ['type' => 'number', 'label' => 'Decimals', 'default' => 2, 'rules' => 'required|integer|between:0,4', 'col' => 6],
                'is_active' => ['type' => 'toggle', 'label' => 'In use', 'default' => true, 'group' => 'Status', 'help' => 'Currencies in use show up on buyers, suppliers and documents. Shared by all companies.'],
            ],
        ],

        'exchange-rates' => [
            'module' => 'masters',
            'model' => Models\ExchangeRate::class,
            'title' => 'Exchange rates', 'singular' => 'Exchange rate',
            'search' => ['currency_code', 'note'],
            'filter_select' => ['currency_code', [Models\Currency::class, 'options']],
            'order' => ['effective_on', 'desc'],
            'columns' => [
                'effective_on' => ['label' => 'From', 'type' => 'date'],
                'currency_code' => ['label' => 'Currency'],
                'rate' => ['label' => 'Rate', 'type' => 'number'],
                'note' => ['label' => 'Note'],
            ],
            'fields' => [
                'currency_code' => ['type' => 'select', 'label' => 'Currency', 'options_from' => [Models\Currency::class, 'options'], 'rules' => 'required|string|size:3', 'col' => 4],
                'rate' => ['type' => 'decimal', 'label' => 'Rate in base currency', 'precision' => 6, 'rules' => 'required|numeric|gt:0|max:9999999', 'col' => 4, 'help' => 'What 1 unit is worth, for example 1 USD = 122.50.'],
                'effective_on' => ['type' => 'date', 'label' => 'From date', 'rules' => 'required|date', 'default_today' => true, 'col' => 4],
                'note' => ['type' => 'text', 'label' => 'Note', 'rules' => 'nullable|string|max:255', 'help' => 'Source, for example Bangladesh Bank or the LC bank rate.'],
            ],
        ],

        'tax-rates' => [
            'module' => 'masters',
            'model' => Models\TaxRate::class,
            'title' => 'VAT and tax', 'singular' => 'Tax rate',
            'quick' => ['name', 'type', 'rate'],
            'search' => ['name'],
            'filter_select' => ['type', Models\TaxRate::TYPES],
            'order' => ['rate', 'desc'],
            'columns' => [
                'name' => ['label' => 'Name'],
                'type' => ['label' => 'Type', 'type' => 'option', 'options' => Models\TaxRate::TYPES],
                'rate' => ['label' => 'Rate %', 'type' => 'number'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:60', 'unique' => true, 'col' => 6, 'help' => 'For example VAT 15% or VAT exempt.'],
                'type' => ['type' => 'select', 'label' => 'Type', 'options' => Models\TaxRate::TYPES, 'default' => 'vat', 'rules' => 'required', 'col' => 3],
                'rate' => ['type' => 'decimal', 'label' => 'Rate %', 'rules' => 'required|numeric|min:0|max:100', 'col' => 3],
                'is_active' => $active,
            ],
        ],

        'financial-years' => [
            'module' => 'financial_years',
            'model' => Models\FinancialYear::class,
            'title' => 'Financial years', 'singular' => 'Financial year',
            'search' => ['name'],
            'order' => ['starts_on', 'desc'],
            'columns' => [
                'name' => ['label' => 'Year'],
                'starts_on' => ['label' => 'Starts', 'type' => 'date'],
                'ends_on' => ['label' => 'Ends', 'type' => 'date'],
                'is_current' => ['label' => 'Current', 'type' => 'toggle'],
                'is_closed' => ['label' => 'Closed', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:30', 'unique' => true, 'help' => 'For example FY 2026-27.'],
                'starts_on' => ['type' => 'date', 'label' => 'Starts on', 'rules' => 'required|date', 'col' => 6],
                'ends_on' => ['type' => 'date', 'label' => 'Ends on', 'rules' => 'required|date|after:starts_on', 'col' => 6],
                'is_current' => ['type' => 'toggle', 'label' => 'Current year', 'group' => 'Status', 'help' => 'Reports open on this year. Only one year is current.'],
                'is_closed' => ['type' => 'toggle', 'label' => 'Closed', 'group' => 'Status', 'help' => 'A closed year takes no new entries.'],
            ],
        ],

        'number-series' => [
            'module' => 'number_series',
            'model' => Models\NumberSeries::class,
            'title' => 'Document numbers', 'singular' => 'Number series',
            'search' => ['prefix', 'document_type'],
            'order' => ['document_type', 'asc'],
            'creatable' => false,
            'deletable' => false,
            'columns' => [
                'document_type' => ['label' => 'Document', 'type' => 'option', 'options' => DocumentType::options()],
                'prefix' => ['label' => 'Prefix'],
                'preview' => ['label' => 'Next number'],
                'yearly_reset' => ['label' => 'Starts again each year', 'type' => 'toggle'],
            ],
            'fields' => [
                'prefix' => ['type' => 'code', 'label' => 'Prefix', 'rules' => 'required|string|max:20|alpha_dash:ascii', 'col' => 4],
                'next_number' => ['type' => 'number', 'label' => 'Next number', 'rules' => 'required|integer|min:1|max:99999999', 'col' => 4, 'help' => 'Only raise it. Lowering it can repeat a number already printed.'],
                'padding' => ['type' => 'number', 'label' => 'Digits', 'rules' => 'required|integer|between:1,10', 'col' => 4, 'help' => '5 gives 00042.'],
                'yearly_reset' => ['type' => 'toggle', 'label' => 'Start again from 1 each year', 'group' => 'Numbering', 'help' => 'Adds the year: INV-26-00001.'],
            ],
        ],

        /* ---------- Products ---------- */

        'product-categories' => [
            'module' => 'product_setup',
            'model' => Models\ProductCategory::class,
            'title' => 'Categories and subcategories', 'singular' => 'Category',
            'quick' => ['name', 'parent_id'],
            'search' => ['name', 'code'],
            'filter_select' => ['parent_id', [Models\ProductCategory::class, 'topOptions']],
            'with' => ['parent'],
            'counts' => ['products'],
            'order' => ['name', 'asc'],
            'columns' => [
                'name' => ['label' => 'Name'],
                'parent' => ['label' => 'Under', 'type' => 'relation', 'attribute' => 'name'],
                'code' => ['label' => 'Code'],
                'products_count' => ['label' => 'Products', 'type' => 'count'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:120', 'col' => 8, 'help' => 'For example Buttons, Zippers, Labels, Thread, Packing.'],
                'code' => ['type' => 'code', 'label' => 'Code', 'rules' => 'nullable|string|max:20', 'col' => 4, 'help' => 'Used as the SKU start, for example BTN.'],
                'parent_id' => ['type' => 'belongs', 'label' => 'Subcategory of', 'options_from' => [Models\ProductCategory::class, 'topOptions'], 'rules' => 'nullable', 'help' => 'Leave empty for a main category. Metal buttons sits under Buttons.'],
                'is_active' => $active,
                'sort_order' => $order,
            ],
        ],

        'brands' => [
            'module' => 'product_setup',
            'model' => Models\Brand::class,
            'title' => 'Brands', 'singular' => 'Brand',
            'quick' => ['name'],
            'search' => ['name', 'country'],
            'order' => ['name', 'asc'],
            'columns' => ['name' => ['label' => 'Brand'], 'country' => ['label' => 'Made in'], 'is_active' => ['label' => 'Active', 'type' => 'toggle']],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Brand', 'rules' => 'required|string|max:120', 'unique' => true, 'col' => 8, 'help' => 'For example YKK, Coats, Avery Dennison.'],
                'country' => ['type' => 'text', 'label' => 'Made in', 'rules' => 'nullable|string|max:80', 'col' => 4],
                'is_active' => $active,
            ],
        ],

        'sizes' => [
            'module' => 'product_setup',
            'model' => Models\Size::class,
            'title' => 'Sizes', 'singular' => 'Size',
            'quick' => ['name'],
            'search' => ['name'],
            'order' => ['sort_order', 'asc'],
            'deletable' => true,
            'columns' => ['name' => ['label' => 'Size'], 'sort_order' => ['label' => 'Order', 'type' => 'number'], 'is_active' => ['label' => 'Active', 'type' => 'toggle']],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Size', 'rules' => 'required|string|max:40', 'unique' => true, 'help' => 'For example 18L, 24L, 5 inch, #5, 40/2.'],
                'is_active' => $active,
                'sort_order' => $order,
            ],
        ],

        'colors' => [
            'module' => 'product_setup',
            'model' => Models\Color::class,
            'title' => 'Colours', 'singular' => 'Colour',
            'quick' => ['name'],
            'search' => ['name'],
            'order' => ['name', 'asc'],
            'columns' => ['name' => ['label' => 'Colour'], 'hex' => ['label' => 'Swatch'], 'is_active' => ['label' => 'Active', 'type' => 'toggle']],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Colour', 'rules' => 'required|string|max:40', 'unique' => true, 'col' => 8, 'help' => 'Buyer or Pantone name, for example Navy 19-4024.'],
                'hex' => ['type' => 'text', 'label' => 'Swatch (hex)', 'rules' => 'nullable|regex:/^#[0-9a-fA-F]{6}$/', 'col' => 4, 'help' => 'Optional, for example #1f2a44.'],
                'is_active' => $active,
            ],
        ],

        'racks' => [
            'module' => 'product_setup',
            'model' => Models\Rack::class,
            'title' => 'Racks and shelves', 'singular' => 'Rack',
            'label' => 'code',
            'search' => ['code', 'name'],
            'filter' => ['warehouse_id', Models\Warehouse::class, 'name'],
            'with' => ['warehouse'],
            'order' => ['code', 'asc'],
            'columns' => ['code' => ['label' => 'Rack'], 'name' => ['label' => 'Description'], 'warehouse' => ['label' => 'Warehouse', 'type' => 'relation', 'attribute' => 'name'], 'is_active' => ['label' => 'Active', 'type' => 'toggle']],
            'fields' => [
                'warehouse_id' => ['type' => 'belongs', 'label' => 'Warehouse', 'model' => Models\Warehouse::class, 'display' => 'name', 'rules' => 'required', 'col' => 6],
                'code' => ['type' => 'code', 'label' => 'Rack or shelf code', 'rules' => 'required|string|max:30', 'col' => 6, 'help' => 'For example A-01 or R3-S2.'],
                'name' => ['type' => 'text', 'label' => 'What is kept there', 'rules' => 'nullable|string|max:120'],
                'is_active' => $active,
            ],
        ],

        'customer-categories' => [
            'module' => 'customers',
            'model' => Models\PartyCategory::class,
            'title' => 'Customer categories', 'singular' => 'Customer category',
            'where' => ['type' => 'customer'],
            'search' => ['name'],
            'order' => ['name', 'asc'],
            'columns' => ['name' => ['label' => 'Category']],
            'fields' => ['name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:80', 'help' => 'For example Export oriented factory, Buying house, Local wholesaler.']],
        ],

        'supplier-categories' => [
            'module' => 'suppliers',
            'model' => Models\PartyCategory::class,
            'title' => 'Supplier categories', 'singular' => 'Supplier category',
            'where' => ['type' => 'supplier'],
            'search' => ['name'],
            'order' => ['name', 'asc'],
            'columns' => ['name' => ['label' => 'Category']],
            'fields' => ['name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:80', 'help' => 'For example Local maker, Importer, Overseas mill.']],
        ],

        /* ---------- Export and import ---------- */

        'lcs' => [
            'module' => 'exports',
            'model' => Models\Lc::class,
            'title' => 'Letters of credit', 'singular' => 'LC',
            'label' => 'number',
            'search' => ['number', 'issuing_bank', 'exp_number', 'ud_number'],
            'filter_select' => ['status', Models\Lc::STATUSES],
            'with' => ['customer', 'supplier'],
            'order' => ['expiry_date', 'asc'],
            'export' => true,
            'columns' => [
                'number' => ['label' => 'LC number'],
                'direction' => ['label' => 'Type', 'type' => 'option', 'options' => ['export' => 'Export', 'import' => 'Import']],
                'customer' => ['label' => 'Buyer', 'type' => 'relation', 'attribute' => 'company_name'],
                'supplier' => ['label' => 'Supplier', 'type' => 'relation', 'attribute' => 'company_name'],
                'value' => ['label' => 'Value', 'type' => 'number'],
                'currency' => ['label' => 'Cur.'],
                'expiry_date' => ['label' => 'Expires', 'type' => 'date'],
                'status' => ['label' => 'Status', 'type' => 'option', 'options' => Models\Lc::STATUSES],
            ],
            'fields' => [
                'direction' => ['type' => 'select', 'label' => 'Type', 'options' => ['export' => 'Export (from a buyer)', 'import' => 'Import (to a supplier)'], 'default' => 'export', 'rules' => 'required', 'col' => 4],
                'number' => ['type' => 'code', 'label' => 'LC number', 'rules' => 'required|string|max:60', 'unique' => true, 'col' => 8],
                'customer_id' => ['type' => 'belongs', 'label' => 'Buyer (export LC)', 'options_from' => [Models\Customer::class, 'options'], 'rules' => 'nullable', 'col' => 6],
                'supplier_id' => ['type' => 'belongs', 'label' => 'Supplier (import LC)', 'options_from' => [Models\Supplier::class, 'options'], 'rules' => 'nullable', 'col' => 6],
                'issuing_bank' => ['type' => 'text', 'label' => 'Issuing bank', 'rules' => 'nullable|string|max:160', 'col' => 6],
                'advising_bank' => ['type' => 'text', 'label' => 'Advising bank', 'rules' => 'nullable|string|max:160', 'col' => 6],
                'value' => ['type' => 'decimal', 'label' => 'LC value', 'precision' => 2, 'rules' => 'required|numeric|min:0|max:999999999', 'col' => 4],
                'currency' => ['type' => 'select', 'label' => 'Currency', 'options_from' => [Models\Currency::class, 'options'], 'default' => 'USD', 'rules' => 'required|size:3', 'col' => 4],
                'tolerance_percent' => ['type' => 'decimal', 'label' => 'Tolerance %', 'precision' => 2, 'rules' => 'nullable|numeric|min:0|max:20', 'col' => 4],
                'issue_date' => ['type' => 'date', 'label' => 'Issued on', 'rules' => 'nullable|date', 'col' => 4],
                'last_shipment_date' => ['type' => 'date', 'label' => 'Last shipment date', 'rules' => 'nullable|date', 'col' => 4],
                'expiry_date' => ['type' => 'date', 'label' => 'Expires on', 'rules' => 'nullable|date', 'col' => 4],
                'exp_number' => ['type' => 'text', 'label' => 'EXP form number', 'rules' => 'nullable|string|max:60', 'col' => 4],
                'ud_number' => ['type' => 'text', 'label' => 'UD number', 'rules' => 'nullable|string|max:60', 'col' => 4],
                'up_number' => ['type' => 'text', 'label' => 'UP number', 'rules' => 'nullable|string|max:60', 'col' => 4],
                'notes' => ['type' => 'textarea', 'label' => 'Notes', 'rules' => 'nullable|string|max:2000', 'rows' => 3],
                'status' => ['type' => 'select', 'label' => 'Status', 'options' => Models\Lc::STATUSES, 'default' => 'open', 'rules' => 'required', 'group' => 'Status'],
            ],
        ],

        'shipments' => [
            'module' => 'exports',
            'model' => Models\Shipment::class,
            'title' => 'Shipments', 'singular' => 'Shipment',
            'label' => 'number',
            'search' => ['number', 'booking_number', 'bl_number', 'awb_number', 'vessel'],
            'filter_select' => ['status', Models\Shipment::STATUSES],
            'with' => ['customer', 'lc'],
            'counts' => ['containers'],
            'order' => ['etd', 'desc'],
            'export' => true,
            'columns' => [
                'number' => ['label' => 'Shipment'],
                'customer' => ['label' => 'Buyer', 'type' => 'relation', 'attribute' => 'company_name'],
                'mode' => ['label' => 'By', 'type' => 'option', 'options' => ['sea' => 'Sea', 'air' => 'Air', 'road' => 'Road']],
                'etd' => ['label' => 'ETD', 'type' => 'date'],
                'eta' => ['label' => 'ETA', 'type' => 'date'],
                'containers_count' => ['label' => 'Containers', 'type' => 'count'],
                'status' => ['label' => 'Status', 'type' => 'option', 'options' => Models\Shipment::STATUSES],
            ],
            'fields' => [
                'number' => ['type' => 'code', 'label' => 'Shipment number', 'rules' => 'required|string|max:40', 'unique' => true, 'col' => 4],
                'direction' => ['type' => 'select', 'label' => 'Direction', 'options' => ['export' => 'Export', 'import' => 'Import'], 'default' => 'export', 'rules' => 'required', 'col' => 4],
                'mode' => ['type' => 'select', 'label' => 'Mode', 'options' => ['sea' => 'Sea', 'air' => 'Air', 'road' => 'Road'], 'default' => 'sea', 'rules' => 'required', 'col' => 4],
                'customer_id' => ['type' => 'belongs', 'label' => 'Buyer', 'options_from' => [Models\Customer::class, 'options'], 'rules' => 'nullable', 'col' => 6],
                'supplier_id' => ['type' => 'belongs', 'label' => 'Supplier (import)', 'options_from' => [Models\Supplier::class, 'options'], 'rules' => 'nullable', 'col' => 6],
                'lc_id' => ['type' => 'belongs', 'label' => 'LC', 'options_from' => [Models\Lc::class, 'options'], 'rules' => 'nullable', 'col' => 6],
                'document_id' => ['type' => 'belongs', 'label' => 'Commercial invoice', 'options_from' => [Models\Document::class, 'commercialInvoiceOptions'], 'rules' => 'nullable', 'col' => 6],
                'shipping_line_id' => ['type' => 'belongs', 'label' => 'Shipping line or airline', 'model' => Models\ShippingLine::class, 'display' => 'name', 'rules' => 'nullable', 'col' => 6, 'quick_add' => 'shipping-lines'],
                'forwarder_id' => ['type' => 'belongs', 'label' => 'Freight forwarder', 'model' => Models\Forwarder::class, 'display' => 'name', 'rules' => 'nullable', 'col' => 6, 'quick_add' => 'forwarders'],
                'port_of_loading_id' => ['type' => 'belongs', 'label' => 'Port of loading', 'options_from' => [Models\Port::class, 'options'], 'rules' => 'nullable', 'col' => 6],
                'port_of_discharge_id' => ['type' => 'belongs', 'label' => 'Port of discharge', 'options_from' => [Models\Port::class, 'options'], 'rules' => 'nullable', 'col' => 6],
                'booking_number' => ['type' => 'text', 'label' => 'Booking number', 'rules' => 'nullable|string|max:60', 'col' => 4],
                'bl_number' => ['type' => 'text', 'label' => 'Bill of lading (B/L)', 'rules' => 'nullable|string|max:60', 'col' => 4],
                'awb_number' => ['type' => 'text', 'label' => 'Air waybill (AWB)', 'rules' => 'nullable|string|max:60', 'col' => 4],
                'coo_number' => ['type' => 'text', 'label' => 'Certificate of origin', 'rules' => 'nullable|string|max:60', 'col' => 6],
                'vessel' => ['type' => 'text', 'label' => 'Vessel or flight', 'rules' => 'nullable|string|max:120', 'col' => 6],
                'etd' => ['type' => 'date', 'label' => 'ETD', 'rules' => 'nullable|date', 'col' => 3],
                'eta' => ['type' => 'date', 'label' => 'ETA', 'rules' => 'nullable|date', 'col' => 3],
                'shipped_on' => ['type' => 'date', 'label' => 'Shipped on', 'rules' => 'nullable|date', 'col' => 3],
                'arrived_on' => ['type' => 'date', 'label' => 'Arrived on', 'rules' => 'nullable|date', 'col' => 3],
                'freight_cost' => ['type' => 'decimal', 'label' => 'Freight cost', 'precision' => 2, 'rules' => 'nullable|numeric|min:0|max:99999999', 'col' => 4],
                'clearing_cost' => ['type' => 'decimal', 'label' => 'C&F / clearing', 'precision' => 2, 'rules' => 'nullable|numeric|min:0|max:99999999', 'col' => 4],
                'customs_cost' => ['type' => 'decimal', 'label' => 'Customs duty', 'precision' => 2, 'rules' => 'nullable|numeric|min:0|max:99999999', 'col' => 4],
                'notes' => ['type' => 'textarea', 'label' => 'Notes', 'rules' => 'nullable|string|max:2000', 'rows' => 3],
                'status' => ['type' => 'select', 'label' => 'Status', 'options' => Models\Shipment::STATUSES, 'default' => 'planned', 'rules' => 'required', 'group' => 'Status'],
            ],
        ],

        'containers' => [
            'module' => 'exports',
            'model' => Models\Container::class,
            'title' => 'Containers', 'singular' => 'Container',
            'label' => 'number',
            'search' => ['number', 'seal_number'],
            'with' => ['shipment'],
            'order' => ['id', 'desc'],
            'columns' => ['number' => ['label' => 'Container'], 'size' => ['label' => 'Size'], 'shipment' => ['label' => 'Shipment', 'type' => 'relation', 'attribute' => 'number'], 'seal_number' => ['label' => 'Seal'], 'cartons' => ['label' => 'Cartons', 'type' => 'number']],
            'fields' => [
                'shipment_id' => ['type' => 'belongs', 'label' => 'Shipment', 'model' => Models\Shipment::class, 'display' => 'number', 'rules' => 'required', 'col' => 6],
                'number' => ['type' => 'code', 'label' => 'Container number', 'rules' => 'required|string|max:30', 'col' => 6, 'help' => 'For example MSKU 123456-7.'],
                'size' => ['type' => 'select', 'label' => 'Size', 'options' => ['20GP' => '20 ft', '40GP' => '40 ft', '40HC' => '40 ft high cube', 'LCL' => 'LCL (shared)'], 'default' => '40HC', 'rules' => 'required', 'col' => 4],
                'seal_number' => ['type' => 'text', 'label' => 'Seal number', 'rules' => 'nullable|string|max:40', 'col' => 4],
                'cartons' => ['type' => 'number', 'label' => 'Cartons', 'rules' => 'nullable|integer|min:0|max:999999', 'col' => 4],
                'gross_weight' => ['type' => 'decimal', 'label' => 'Gross weight (kg)', 'rules' => 'nullable|numeric|min:0|max:999999', 'col' => 4],
            ],
        ],

        'shipping-lines' => [
            'module' => 'exports',
            'model' => Models\ShippingLine::class,
            'title' => 'Shipping lines', 'singular' => 'Shipping line',
            'quick' => ['name', 'phone'],
            'search' => ['name', 'contact_person', 'phone'],
            'order' => ['name', 'asc'],
            'columns' => ['name' => ['label' => 'Name'], 'contact_person' => ['label' => 'Contact'], 'phone' => ['label' => 'Phone'], 'is_active' => ['label' => 'Active', 'type' => 'toggle']],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:160', 'unique' => true, 'help' => 'Shipping line or airline, for example Maersk or Emirates SkyCargo.'],
                'contact_person' => ['type' => 'text', 'label' => 'Contact person', 'rules' => 'nullable|string|max:120', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'rules' => 'nullable|string|max:40', 'col' => 6],
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'nullable|email|max:190'],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'rules' => 'nullable|string|max:500', 'rows' => 2],
                'is_active' => $active,
            ],
        ],

        'forwarders' => [
            'module' => 'exports',
            'model' => Models\Forwarder::class,
            'title' => 'Freight forwarders', 'singular' => 'Forwarder',
            'quick' => ['name', 'phone'],
            'search' => ['name', 'contact_person', 'phone'],
            'order' => ['name', 'asc'],
            'columns' => ['name' => ['label' => 'Name'], 'contact_person' => ['label' => 'Contact'], 'phone' => ['label' => 'Phone'], 'is_active' => ['label' => 'Active', 'type' => 'toggle']],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:160', 'unique' => true],
                'contact_person' => ['type' => 'text', 'label' => 'Contact person', 'rules' => 'nullable|string|max:120', 'col' => 6],
                'phone' => ['type' => 'text', 'label' => 'Phone', 'rules' => 'nullable|string|max:40', 'col' => 6],
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'nullable|email|max:190'],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'rules' => 'nullable|string|max:500', 'rows' => 2],
                'is_active' => $active,
            ],
        ],

        'ports' => [
            'module' => 'exports',
            'model' => Models\Port::class,
            'title' => 'Ports', 'singular' => 'Port',
            'search' => ['name', 'code', 'country'],
            'order' => ['name', 'asc'],
            'columns' => ['name' => ['label' => 'Port'], 'code' => ['label' => 'Code'], 'country' => ['label' => 'Country'], 'kind' => ['label' => 'Kind', 'type' => 'option', 'options' => ['sea' => 'Sea', 'air' => 'Air', 'land' => 'Land']], 'is_active' => ['label' => 'Active', 'type' => 'toggle']],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Port', 'rules' => 'required|string|max:120', 'unique' => true, 'col' => 6, 'help' => 'For example Chattogram, Hamburg, HSIA Dhaka.'],
                'code' => ['type' => 'code', 'label' => 'UN/LOCODE', 'rules' => 'nullable|string|max:10', 'col' => 3, 'help' => 'BDCGP'],
                'kind' => ['type' => 'select', 'label' => 'Kind', 'options' => ['sea' => 'Sea', 'air' => 'Air', 'land' => 'Land'], 'default' => 'sea', 'rules' => 'required', 'col' => 3],
                'country' => ['type' => 'text', 'label' => 'Country', 'rules' => 'required|string|max:80'],
                'is_active' => $active,
            ],
        ],

        /* ---------- Accounts and expenses ---------- */

        'accounts' => [
            'module' => 'accounts',
            'model' => Models\Account::class,
            'title' => 'Chart of accounts', 'singular' => 'Account',
            'search' => ['code', 'name', 'account_number'],
            'filter_select' => ['type', Models\Account::TYPES],
            'with' => ['parent'],
            'order' => ['code', 'asc'],
            'export' => true,
            'columns' => [
                'code' => ['label' => 'Code'],
                'name' => ['label' => 'Account'],
                'type' => ['label' => 'Type', 'type' => 'option', 'options' => Models\Account::TYPES],
                'parent' => ['label' => 'Under', 'type' => 'relation', 'attribute' => 'name'],
                'kind' => ['label' => 'Used for', 'type' => 'option', 'options' => Models\Account::KINDS],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'code' => ['type' => 'code', 'label' => 'Code', 'rules' => 'required|string|max:20', 'unique' => true, 'col' => 3, 'help' => 'Number under its group, for example 1122.'],
                'name' => ['type' => 'text', 'label' => 'Account name', 'rules' => 'required|string|max:120', 'col' => 9, 'help' => 'For example Dutch-Bangla Bank, Gulshan branch.'],
                'type' => ['type' => 'select', 'label' => 'Type', 'options' => Models\Account::TYPES, 'rules' => 'required', 'col' => 4],
                'parent_id' => ['type' => 'belongs', 'label' => 'Under group', 'options_from' => [Models\Account::class, 'groupOptions'], 'rules' => 'nullable', 'col' => 8],
                'kind' => ['type' => 'select', 'label' => 'Used for', 'options' => ['cash' => 'Cash in hand', 'bank' => 'Bank account', 'mobile' => 'Mobile banking', 'expense' => 'Expense', 'other_income' => 'Other income'], 'rules' => 'nullable', 'col' => 6, 'help' => 'Cash, bank and mobile accounts show up when receiving and paying money.'],
                'bank_name' => ['type' => 'text', 'label' => 'Bank or wallet name', 'rules' => 'nullable|string|max:120', 'col' => 6],
                'account_number' => ['type' => 'text', 'label' => 'Account or wallet number', 'rules' => 'nullable|string|max:60', 'col' => 6],
                'bank_branch' => ['type' => 'text', 'label' => 'Branch', 'rules' => 'nullable|string|max:120', 'col' => 6],
                'opening_debit' => ['type' => 'decimal', 'label' => 'Opening debit', 'precision' => 2, 'rules' => 'nullable|numeric|min:0|max:9999999999', 'col' => 4, 'help' => 'Money in hand or in the bank on day one.'],
                'opening_credit' => ['type' => 'decimal', 'label' => 'Opening credit', 'precision' => 2, 'rules' => 'nullable|numeric|min:0|max:9999999999', 'col' => 4, 'help' => 'Loans and other liabilities on day one.'],
                'opening_date' => ['type' => 'date', 'label' => 'Opening date', 'rules' => 'nullable|date', 'col' => 4],
                'is_group' => ['type' => 'toggle', 'label' => 'Group (holds other accounts)', 'group' => 'Status', 'create_only' => true],
                'is_active' => $active,
            ],
        ],

        'expense-categories' => [
            'module' => 'expenses',
            'model' => Models\Account::class,
            'title' => 'Expense categories', 'singular' => 'Expense category',
            'where' => ['type' => 'expense', 'is_group' => false],
            'search' => ['code', 'name'],
            'with' => ['parent'],
            'order' => ['code', 'asc'],
            'deletable' => false,
            'columns' => ['code' => ['label' => 'Code'], 'name' => ['label' => 'Category'], 'parent' => ['label' => 'Under', 'type' => 'relation', 'attribute' => 'name'], 'is_active' => ['label' => 'Active', 'type' => 'toggle']],
            'fields' => [
                'code' => ['type' => 'code', 'label' => 'Code', 'rules' => 'required|string|max:20', 'unique' => true, 'col' => 3],
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:120', 'col' => 9, 'help' => 'For example Office rent, Loading and unloading, Utility bills.'],
                'parent_id' => ['type' => 'belongs', 'label' => 'Subcategory of', 'options_from' => [Models\Account::class, 'groupOptions'], 'rules' => 'nullable'],
                'is_active' => $active,
            ],
        ],

        'income-categories' => [
            'module' => 'expenses',
            'model' => Models\Account::class,
            'title' => 'Income categories', 'singular' => 'Income category',
            'where' => ['type' => 'income', 'is_group' => false],
            'search' => ['code', 'name'],
            'order' => ['code', 'asc'],
            'deletable' => false,
            'columns' => ['code' => ['label' => 'Code'], 'name' => ['label' => 'Category'], 'is_active' => ['label' => 'Active', 'type' => 'toggle']],
            'fields' => [
                'code' => ['type' => 'code', 'label' => 'Code', 'rules' => 'required|string|max:20', 'unique' => true, 'col' => 3],
                'name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:120', 'col' => 9, 'help' => 'For example Carton sale, Bank interest, Rent received.'],
                'parent_id' => ['type' => 'belongs', 'label' => 'Under group', 'options_from' => [Models\Account::class, 'groupOptions'], 'rules' => 'nullable'],
                'is_active' => $active,
            ],
        ],

        /* ---------- HR ---------- */

        'departments' => [
            'module' => 'employees',
            'model' => Models\Department::class,
            'title' => 'Departments', 'singular' => 'Department',
            'search' => ['name'], 'order' => ['name', 'asc'], 'counts' => ['employees'],
            'columns' => ['name' => ['label' => 'Department'], 'employees_count' => ['label' => 'People', 'type' => 'count']],
            'fields' => ['name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:120', 'unique' => true, 'help' => 'For example Sales, Store, Accounts, Commercial.']],
        ],

        'designations' => [
            'module' => 'employees',
            'model' => Models\Designation::class,
            'title' => 'Designations', 'singular' => 'Designation',
            'search' => ['name'], 'order' => ['name', 'asc'], 'counts' => ['employees'],
            'columns' => ['name' => ['label' => 'Designation'], 'employees_count' => ['label' => 'People', 'type' => 'count']],
            'fields' => ['name' => ['type' => 'text', 'label' => 'Name', 'rules' => 'required|string|max:120', 'unique' => true, 'help' => 'For example Sales executive, Store keeper.']],
        ],

        'employees' => [
            'module' => 'employees',
            'model' => Models\Employee::class,
            'title' => 'Employees', 'singular' => 'Employee',
            'search' => ['name', 'code', 'phone', 'email'],
            'filter' => ['department_id', Models\Department::class, 'name'],
            'with' => ['department', 'designation'],
            'order' => ['name', 'asc'],
            'export' => true,
            'columns' => [
                'name' => ['label' => 'Name'], 'code' => ['label' => 'ID'],
                'designation' => ['label' => 'Designation', 'type' => 'relation', 'attribute' => 'name'],
                'department' => ['label' => 'Department', 'type' => 'relation', 'attribute' => 'name'],
                'phone' => ['label' => 'Phone'],
                'basic_salary' => ['label' => 'Basic', 'type' => 'money'],
                'is_active' => ['label' => 'Active', 'type' => 'toggle'],
            ],
            'fields' => [
                'name' => ['type' => 'text', 'label' => 'Full name', 'rules' => 'required|string|max:120', 'col' => 8],
                'code' => ['type' => 'code', 'label' => 'Employee ID', 'rules' => 'required|string|max:20', 'unique' => true, 'col' => 4],
                'department_id' => ['type' => 'belongs', 'label' => 'Department', 'model' => Models\Department::class, 'display' => 'name', 'rules' => 'nullable', 'col' => 6, 'quick_add' => 'departments'],
                'designation_id' => ['type' => 'belongs', 'label' => 'Designation', 'model' => Models\Designation::class, 'display' => 'name', 'rules' => 'nullable', 'col' => 6, 'quick_add' => 'designations'],
                'phone' => ['type' => 'text', 'label' => 'Mobile', 'rules' => 'nullable|string|max:40', 'col' => 6],
                'email' => ['type' => 'email', 'label' => 'Email', 'rules' => 'nullable|email|max:190', 'col' => 6],
                'nid_number' => ['type' => 'text', 'label' => 'NID number', 'rules' => 'nullable|string|max:30', 'col' => 6, 'help' => 'Stored encrypted.'],
                'join_date' => ['type' => 'date', 'label' => 'Joined on', 'rules' => 'nullable|date', 'col' => 6],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'rules' => 'nullable|string|max:500', 'rows' => 2],
                'basic_salary' => ['type' => 'decimal', 'label' => 'Basic salary', 'precision' => 2, 'rules' => 'nullable|numeric|min:0|max:9999999', 'col' => 4],
                'allowance' => ['type' => 'decimal', 'label' => 'Allowances', 'precision' => 2, 'rules' => 'nullable|numeric|min:0|max:9999999', 'col' => 4],
                'commission_percent' => ['type' => 'decimal', 'label' => 'Sales commission %', 'precision' => 2, 'rules' => 'nullable|numeric|min:0|max:50', 'col' => 4],
                'user_id' => ['type' => 'belongs', 'label' => 'Sign in account', 'options_from' => [Models\User::class, 'companyOptions'], 'rules' => 'nullable', 'group' => 'Status', 'help' => 'Link to their user account to count commission on their sales.'],
                'is_active' => $active,
            ],
        ],

        'employee-advances' => [
            'module' => 'payroll',
            'model' => Models\EmployeeAdvance::class,
            'title' => 'Employee advances', 'singular' => 'Advance',
            'with' => ['employee'],
            'order' => ['date', 'desc'],
            'on_created' => PostEmployeeAdvance::class,
            'deletable' => false,
            'columns' => ['date' => ['label' => 'Date', 'type' => 'date'], 'employee' => ['label' => 'Employee', 'type' => 'relation', 'attribute' => 'name'], 'amount' => ['label' => 'Amount', 'type' => 'money'], 'recovered' => ['label' => 'Recovered', 'type' => 'money'], 'note' => ['label' => 'Note']],
            'fields' => [
                'employee_id' => ['type' => 'belongs', 'label' => 'Employee', 'options_from' => [Models\Employee::class, 'options'], 'rules' => 'required', 'col' => 6, 'create_only' => true],
                'date' => ['type' => 'date', 'label' => 'Date', 'rules' => 'required|date', 'default_today' => true, 'col' => 6, 'create_only' => true],
                'amount' => ['type' => 'decimal', 'label' => 'Amount', 'precision' => 2, 'rules' => 'required|numeric|min:1|max:9999999', 'col' => 6, 'create_only' => true],
                'account_id' => ['type' => 'belongs', 'label' => 'Paid from', 'options_from' => [Models\Account::class, 'moneyOptions'], 'rules' => 'required', 'col' => 6, 'create_only' => true],
                'note' => ['type' => 'text', 'label' => 'Note', 'rules' => 'nullable|string|max:255', 'help' => 'Taken back from salary when payroll is made.'],
            ],
        ],

        'performance-reviews' => [
            'module' => 'employees',
            'model' => Models\PerformanceReview::class,
            'title' => 'Performance reviews', 'singular' => 'Review',
            'with' => ['employee'],
            'stamp_user' => 'reviewer_id',
            'order' => ['id', 'desc'],
            'columns' => ['employee' => ['label' => 'Employee', 'type' => 'relation', 'attribute' => 'name'], 'period' => ['label' => 'Period'], 'rating' => ['label' => 'Rating (1-5)', 'type' => 'number']],
            'fields' => [
                'employee_id' => ['type' => 'belongs', 'label' => 'Employee', 'options_from' => [Models\Employee::class, 'options'], 'rules' => 'required', 'col' => 6],
                'period' => ['type' => 'text', 'label' => 'Period', 'rules' => 'required|string|max:30', 'col' => 3, 'help' => 'For example Q3 2026.'],
                'rating' => ['type' => 'select', 'label' => 'Rating', 'options' => ['5' => '5, excellent', '4' => '4, good', '3' => '3, meets the bar', '2' => '2, needs work', '1' => '1, poor'], 'rules' => 'required', 'col' => 3],
                'notes' => ['type' => 'textarea', 'label' => 'Notes', 'rules' => 'nullable|string|max:3000', 'rows' => 4],
            ],
        ],
    ],
];
