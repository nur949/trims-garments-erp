<?php

/*
|--------------------------------------------------------------------------
| Role permissions
|--------------------------------------------------------------------------
| A role grants actions per module, stored on roles.permissions as
| {"branches": ["view", "create"], ...}. Check with
| $user->canDo('warehouses', 'create'), @can('warehouses.create') or the
| route middleware can:warehouses.create. Super admins pass every check.
|
| Each module lists only the actions that mean something for it; the role
| form shows the matrix from this file. "approve" also covers confirming,
| cancelling and posting documents that need a second person.
*/

return [

    'actions' => [
        'view' => 'View',
        'create' => 'Create',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'approve' => 'Approve',
        'export' => 'Export',
    ],

    'groups' => [

        'Overview' => [
            'dashboard' => ['label' => 'Dashboard', 'actions' => ['view']],
            'notifications' => ['label' => 'Notifications and alerts', 'actions' => ['view']],
        ],

        'Products and stock' => [
            'products' => ['label' => 'Products, prices and barcodes', 'actions' => ['view', 'create', 'edit', 'delete', 'export']],
            'product_setup' => ['label' => 'Categories, brands, sizes, colours, racks', 'actions' => ['view', 'create', 'edit', 'delete']],
            'stock' => ['label' => 'Stock levels, ledger and valuation', 'actions' => ['view', 'export']],
            'stock_entries' => ['label' => 'Opening, in, out, adjustment, damage, transfer, count', 'actions' => ['view', 'create', 'edit', 'delete', 'approve']],
            'imports' => ['label' => 'Bulk import from Excel', 'actions' => ['view', 'create']],
        ],

        'Buyers and suppliers' => [
            'customers' => ['label' => 'Customers and buyers', 'actions' => ['view', 'create', 'edit', 'delete', 'export']],
            'suppliers' => ['label' => 'Suppliers', 'actions' => ['view', 'create', 'edit', 'delete', 'export']],
        ],

        'Trade' => [
            'purchases' => ['label' => 'Purchase documents', 'actions' => ['view', 'create', 'edit', 'delete', 'approve', 'export']],
            'sales' => ['label' => 'Sales documents', 'actions' => ['view', 'create', 'edit', 'delete', 'approve', 'export']],
            'exports' => ['label' => 'Export and import: PI, CI, packing list, LC, shipments', 'actions' => ['view', 'create', 'edit', 'delete', 'approve', 'export']],
            'payments' => ['label' => 'Customer collections and supplier payments', 'actions' => ['view', 'create', 'delete']],
        ],

        'Money' => [
            'accounts' => ['label' => 'Chart of accounts, cash and bank accounts', 'actions' => ['view', 'create', 'edit', 'delete']],
            'vouchers' => ['label' => 'Vouchers and transfers', 'actions' => ['view', 'create', 'delete']],
            'books' => ['label' => 'Ledgers, cash book, bank book, reconciliation', 'actions' => ['view', 'edit', 'export']],
            'expenses' => ['label' => 'Expenses and other income', 'actions' => ['view', 'create', 'edit', 'delete', 'approve', 'export']],
        ],

        'People' => [
            'employees' => ['label' => 'Employees, departments, designations', 'actions' => ['view', 'create', 'edit', 'delete']],
            'attendance' => ['label' => 'Attendance and leave', 'actions' => ['view', 'create', 'edit', 'approve']],
            'payroll' => ['label' => 'Payroll, advances and commission', 'actions' => ['view', 'create', 'edit', 'approve']],
        ],

        'Reports' => [
            'reports' => ['label' => 'Sales, purchase, stock and party reports', 'actions' => ['view', 'export']],
            'financial_reports' => ['label' => 'Trial balance, profit and loss, balance sheet, cash flow, VAT', 'actions' => ['view', 'export']],
        ],

        'Setup' => [
            'companies' => ['label' => 'Companies', 'actions' => ['view', 'create', 'edit', 'delete']],
            'warehouses' => ['label' => 'Warehouses', 'actions' => ['view', 'create', 'edit', 'delete', 'export']],
            'masters' => ['label' => 'Units, currencies, rates and tax', 'actions' => ['view', 'create', 'edit', 'delete']],
            'financial_years' => ['label' => 'Financial years', 'actions' => ['view', 'create', 'edit', 'delete']],
            'number_series' => ['label' => 'Document numbers', 'actions' => ['view', 'edit']],
        ],

        'Administration' => [
            'users' => ['label' => 'Users', 'actions' => ['view', 'create', 'edit', 'delete']],
            'roles' => ['label' => 'Roles and permissions', 'actions' => ['view', 'create', 'edit', 'delete']],
            'activity' => ['label' => 'Activity log and login history', 'actions' => ['view', 'export']],
            'settings' => ['label' => 'System settings, templates and integrations', 'actions' => ['view', 'edit']],
            'backups' => ['label' => 'Backup and restore', 'actions' => ['view', 'create', 'delete', 'approve']],
        ],
    ],
];
