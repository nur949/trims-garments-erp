<?php

/*
|--------------------------------------------------------------------------
| Sidebar
|--------------------------------------------------------------------------
| Top level entries are links or groups. A link points at a route (with
| 'module' for the permission, 'params' for route parameters and 'match'
| for the active state) or at a config/admin.php resource ('resource' =>
| key), which brings its own module. Links a person cannot open, and links
| whose route does not exist yet, are left out; empty groups disappear.
*/

$doc = fn (string $label, string $type, string $module) => ['label' => $label, 'route' => 'admin.documents.index', 'params' => ['type' => $type], 'module' => $module, 'match' => 'admin.documents.*'];
$entry = fn (string $label, string $type) => ['label' => $label, 'route' => 'admin.stock-entries.index', 'params' => ['type' => $type], 'module' => 'stock_entries', 'match' => 'admin.stock-entries.*'];
$voucher = fn (string $label, string $type) => ['label' => $label, 'route' => 'admin.vouchers.index', 'params' => ['type' => $type], 'module' => 'vouchers', 'match' => 'admin.vouchers.*'];
$report = fn (string $label, string $key, string $module = 'financial_reports') => ['label' => $label, 'route' => 'admin.reports.show', 'params' => ['report' => $key], 'module' => $module, 'match' => 'admin.reports.show'];

return [

    ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'admin.dashboard', 'module' => 'dashboard', 'match' => 'admin.dashboard'],
    ['label' => 'Alerts', 'icon' => 'alert', 'route' => 'admin.notifications.index', 'module' => 'notifications', 'match' => 'admin.notifications.*', 'badge' => 'alerts'],

    ['group' => 'Products', 'icon' => 'tag', 'items' => [
        ['label' => 'All products', 'route' => 'admin.products.index', 'module' => 'products', 'match' => 'admin.products.*'],
        ['label' => 'Categories', 'resource' => 'product-categories'],
        ['label' => 'Brands', 'resource' => 'brands'],
        ['label' => 'Sizes', 'resource' => 'sizes'],
        ['label' => 'Colours', 'resource' => 'colors'],
        ['label' => 'Units', 'resource' => 'units'],
        ['label' => 'Barcode labels', 'route' => 'admin.barcodes.index', 'module' => 'products', 'match' => 'admin.barcodes.*'],
        ['label' => 'Bulk import', 'route' => 'admin.imports.index', 'module' => 'imports', 'match' => 'admin.imports.*'],
    ]],

    ['group' => 'Inventory', 'icon' => 'package', 'items' => [
        ['label' => 'Stock levels', 'route' => 'admin.stock.index', 'module' => 'stock', 'match' => 'admin.stock.index'],
        $entry('Opening stock', 'opening'),
        $entry('Stock in', 'stock_in'),
        $entry('Stock out', 'stock_out'),
        $entry('Transfers', 'transfer'),
        $entry('Adjustments', 'adjustment'),
        $entry('Damaged stock', 'damage'),
        $entry('Wastage', 'wastage'),
        $entry('Stock returns', 'return'),
        $entry('Physical count', 'count'),
        ['label' => 'Stock ledger', 'route' => 'admin.stock.ledger', 'module' => 'stock', 'match' => 'admin.stock.ledger'],
        ['label' => 'Stock valuation', 'route' => 'admin.stock.valuation', 'module' => 'stock', 'match' => 'admin.stock.valuation'],
        ['label' => 'Stock alerts', 'route' => 'admin.stock.alerts', 'module' => 'stock', 'match' => 'admin.stock.alerts'],
        ['label' => 'Racks and shelves', 'resource' => 'racks'],
        ['label' => 'Warehouses', 'resource' => 'warehouses'],
    ]],

    ['group' => 'Sales', 'icon' => 'cart', 'items' => [
        $doc('Quotations', 'sales_quotation', 'sales'),
        $doc('Sales orders', 'sales_order', 'sales'),
        $doc('Delivery challans', 'delivery_challan', 'sales'),
        $doc('Sales invoices', 'sales_invoice', 'sales'),
        $doc('Sales returns', 'sales_return', 'sales'),
        ['label' => 'Collections', 'route' => 'admin.payments.index', 'params' => ['direction' => 'receive'], 'module' => 'payments', 'match' => 'admin.payments.*'],
        ['label' => 'Customers', 'route' => 'admin.customers.index', 'module' => 'customers', 'match' => 'admin.customers.*'],
        ['label' => 'Customer categories', 'resource' => 'customer-categories'],
    ]],

    ['group' => 'Purchase', 'icon' => 'bag', 'items' => [
        $doc('Requisitions', 'purchase_requisition', 'purchases'),
        $doc('Supplier quotations', 'supplier_quotation', 'purchases'),
        $doc('Purchase orders', 'purchase_order', 'purchases'),
        $doc('Goods received', 'purchase_receive', 'purchases'),
        $doc('Purchase invoices', 'purchase_invoice', 'purchases'),
        $doc('Purchase returns', 'purchase_return', 'purchases'),
        ['label' => 'Supplier payments', 'route' => 'admin.payments.index', 'params' => ['direction' => 'pay'], 'module' => 'payments', 'match' => 'admin.payments.*'],
        ['label' => 'Suppliers', 'route' => 'admin.suppliers.index', 'module' => 'suppliers', 'match' => 'admin.suppliers.*'],
        ['label' => 'Supplier categories', 'resource' => 'supplier-categories'],
    ]],

    ['group' => 'Export and import', 'icon' => 'globe', 'items' => [
        $doc('Proforma invoices', 'proforma_invoice', 'exports'),
        $doc('Commercial invoices', 'commercial_invoice', 'exports'),
        $doc('Packing lists', 'packing_list', 'exports'),
        ['label' => 'LCs', 'resource' => 'lcs'],
        ['label' => 'Shipments', 'resource' => 'shipments'],
        ['label' => 'Containers', 'resource' => 'containers'],
        ['label' => 'Shipping lines', 'resource' => 'shipping-lines'],
        ['label' => 'Freight forwarders', 'resource' => 'forwarders'],
        ['label' => 'Ports', 'resource' => 'ports'],
    ]],

    ['group' => 'Accounts', 'icon' => 'coins', 'items' => [
        ['label' => 'Cash, bank and mobile', 'route' => 'admin.money.index', 'module' => 'accounts', 'match' => 'admin.money.*'],
        ['label' => 'Chart of accounts', 'resource' => 'accounts'],
        $voucher('Journal vouchers', 'journal'),
        $voucher('Payment vouchers', 'payment'),
        $voucher('Receipt vouchers', 'receipt'),
        $voucher('Contra and transfers', 'contra'),
        $voucher('Debit vouchers', 'debit'),
        $voucher('Credit vouchers', 'credit'),
        ['label' => 'General ledger', 'route' => 'admin.books.ledger', 'module' => 'books', 'match' => 'admin.books.ledger'],
        ['label' => 'Cash book', 'route' => 'admin.books.cash', 'module' => 'books', 'match' => 'admin.books.cash'],
        ['label' => 'Bank book', 'route' => 'admin.books.bank', 'module' => 'books', 'match' => 'admin.books.bank'],
        ['label' => 'Bank reconciliation', 'route' => 'admin.books.reconcile', 'module' => 'books', 'match' => 'admin.books.reconcile'],
    ]],

    ['group' => 'Expenses and income', 'icon' => 'receipt', 'items' => [
        ['label' => 'Expenses', 'route' => 'admin.expenses.index', 'params' => ['direction' => 'expense'], 'module' => 'expenses', 'match' => 'admin.expenses.*'],
        ['label' => 'Other income', 'route' => 'admin.expenses.index', 'params' => ['direction' => 'income'], 'module' => 'expenses', 'match' => 'admin.expenses.*'],
        ['label' => 'Expense categories', 'resource' => 'expense-categories'],
        ['label' => 'Income categories', 'resource' => 'income-categories'],
    ]],

    ['group' => 'HR and payroll', 'icon' => 'users', 'items' => [
        ['label' => 'Employees', 'resource' => 'employees'],
        ['label' => 'Departments', 'resource' => 'departments'],
        ['label' => 'Designations', 'resource' => 'designations'],
        ['label' => 'Attendance', 'route' => 'admin.attendance.index', 'module' => 'attendance', 'match' => 'admin.attendance.*'],
        ['label' => 'Leave', 'route' => 'admin.leaves.index', 'module' => 'attendance', 'match' => 'admin.leaves.*'],
        ['label' => 'Payroll', 'route' => 'admin.payroll.index', 'module' => 'payroll', 'match' => 'admin.payroll.*'],
        ['label' => 'Advances', 'resource' => 'employee-advances'],
        ['label' => 'Performance', 'resource' => 'performance-reviews'],
    ]],

    ['group' => 'Reports', 'icon' => 'chart', 'items' => [
        ['label' => 'All reports', 'route' => 'admin.reports.index', 'module' => 'reports', 'match' => 'admin.reports.index'],
        $report('Sales summary', 'sales-summary', 'reports'),
        $report('Stock report', 'stock', 'reports'),
        $report('Customer dues', 'customer-dues', 'reports'),
        $report('Supplier dues', 'supplier-dues', 'reports'),
        $report('Trial balance', 'trial-balance'),
        $report('Profit and loss', 'profit-loss'),
        $report('Balance sheet', 'balance-sheet'),
        $report('Cash flow', 'cash-flow'),
        $report('VAT and tax', 'vat'),
    ]],

    ['group' => 'Setup', 'icon' => 'building', 'items' => [
        ['label' => 'Companies', 'resource' => 'companies'],
        ['label' => 'Currencies', 'resource' => 'currencies'],
        ['label' => 'Exchange rates', 'resource' => 'exchange-rates'],
        ['label' => 'VAT and tax', 'resource' => 'tax-rates'],
        ['label' => 'Financial years', 'resource' => 'financial-years'],
        ['label' => 'Document numbers', 'resource' => 'number-series'],
    ]],

    ['group' => 'Administration', 'icon' => 'shield-check', 'items' => [
        ['label' => 'Users', 'route' => 'admin.users.index', 'module' => 'users', 'match' => 'admin.users.*'],
        ['label' => 'Roles and permissions', 'route' => 'admin.roles.index', 'module' => 'roles', 'match' => 'admin.roles.*'],
        ['label' => 'Activity log', 'route' => 'admin.activity.index', 'module' => 'activity', 'match' => 'admin.activity.*'],
        ['label' => 'Login history', 'route' => 'admin.logins.index', 'module' => 'activity', 'match' => 'admin.logins.*'],
        ['label' => 'Settings', 'route' => 'admin.settings', 'module' => 'settings', 'match' => 'admin.settings*'],
        ['label' => 'Backup and restore', 'route' => 'admin.backups.index', 'module' => 'backups', 'match' => 'admin.backups.*'],
    ]],
];
