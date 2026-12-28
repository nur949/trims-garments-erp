<?php

namespace App\Support;

/**
 * Screens that are laid out but not built yet. Each menu option without a real
 * route opens one of these: title, filters, the columns the finished list will
 * have and a few sample rows, so the layout can be reviewed and used as the
 * template for the real module.
 *
 * Key = route name without "admin." plus its parameters, for example
 * "documents.index.sales_invoice" or "reports.show.trial-balance".
 */
class TemplatePages
{
    /** @return array{title: string, subtitle: string, action: ?string, filters: list<string>, columns: list<array{0: string, 1: string}>, rows: list<list<string>>, kind?: string} */
    public static function find(string $key): ?array
    {
        $page = self::all()[$key] ?? null;
        if (! $page) {
            return null;
        }

        // Ledgers and statements keep their exact rows; lists get a fuller page of samples.
        $fixed = str_contains($key, 'ledger') || str_starts_with($key, 'books.') || in_array($key, ['stock-entries.index.count', 'notifications.index', 'backups.index', 'imports.index'], true);
        if (! $fixed && ($page['expand'] ?? true)) {
            $page['rows'] = SampleRows::expand($page['rows'], array_column($page['columns'], 0), 8);
        }

        return $page;
    }

    public static function all(): array
    {
        $r = 'end';
        $l = 'start';
        $pages = [];

        $page = function (string $key, string $title, string $subtitle, ?string $action, array $filters, array $columns, array $rows, array $extra = []) use (&$pages) {
            $pages[$key] = compact('title', 'subtitle', 'action', 'filters', 'columns', 'rows') + $extra;
        };

        /* ---------- Products ---------- */
        $page('products.index', 'Products', 'Every trims item with SKU, prices, VAT, stock limits and variants.', 'Add product',
            ['Search', 'Category', 'Brand', 'Status'],
            [['SKU', $l], ['Product', $l], ['Category', $l], ['Unit', $l], ['Purchase', $r], ['Wholesale', $r], ['Retail', $r], ['On hand', $r], ['Status', $l]],
            [['BTN-1001', '4-hole polyester shirt button 18L', 'Buttons / Polyester', 'Gross', '180.00', '240.00', '270.00', '1,240', 'Active'],
                ['ZIP-2004', 'YKK #5 metal zipper, antique brass, 18 cm', 'Zippers / Metal', 'Pcs', '22.50', '31.00', '35.00', '18,600', 'Active'],
                ['LBL-3010', 'Woven main label, satin, 50 x 20 mm', 'Labels / Woven', 'Pcs', '1.40', '2.10', '2.40', '96,000', 'Active']]);
        $page('barcodes.index', 'Barcode labels', 'Pick products, set copies and print a label sheet (A4 or 50 x 25 mm thermal).', 'Print labels',
            ['Search', 'Category', 'Label size'],
            [['SKU', $l], ['Product', $l], ['Barcode', $l], ['Price', $r], ['Copies', $r]],
            [['BTN-1001', '4-hole polyester shirt button 18L', '2000010010017', '270.00', '40'], ['ZIP-2004', 'YKK #5 metal zipper, 18 cm', '2000020040041', '35.00', '120'], ['THR-4002', 'Coats Epic 120, black, 5000 m', '2000040020022', '410.00', '24']]);
        $page('imports.index', 'Bulk import', 'Upload Excel (xlsx) or CSV files. Download a template first, fill it, then upload.', 'Upload file',
            ['What to import'],
            [['Import', $l], ['Columns', $l], ['Last import', $l], ['Rows', $r]],
            [['Products', 'sku, name, category, unit, prices, vat, min/max stock', '28 Oct 2026, 11:20 AM', '312'], ['Opening stock', 'sku, warehouse, qty, unit cost, batch, expiry', '28 Oct 2026, 11:42 AM', '298'], ['Customers', 'code, company, contact, phone, credit limit, opening balance', '27 Oct 2026, 04:05 PM', '46'], ['Suppliers', 'code, company, contact, phone, opening balance', '27 Oct 2026, 04:10 PM', '21']]);

        /* ---------- Inventory ---------- */
        $page('stock.index', 'Stock levels', 'On hand, reserved for open sales orders and free to sell, per warehouse.', null,
            ['Search', 'Warehouse', 'Category', 'Low stock only'],
            [['SKU', $l], ['Product', $l], ['Warehouse', $l], ['On hand', $r], ['Reserved', $r], ['Available', $r], ['Value', $r]],
            [['ZIP-2004', 'YKK #5 metal zipper, 18 cm', 'Ashulia godown', '18,600', '6,000', '12,600', '418,500.00'], ['BTN-1001', 'Polyester shirt button 18L', 'Uttara store room', '1,240 gr', '300 gr', '940 gr', '223,200.00'], ['ELS-5003', 'Knitted elastic 25 mm, white', 'CEPZ godown', '3,400 m', '0', '3,400 m', '23,800.00']]);
        $entries = [
            'opening' => ['Opening stock', 'Stock on the first day, with cost, per warehouse.', 'Add opening stock'],
            'stock_in' => ['Stock in', 'Goods that came in without a purchase: samples, free goods, found stock.', 'New stock in'],
            'stock_out' => ['Stock out', 'Goods that left without a sale: samples, internal use.', 'New stock out'],
            'adjustment' => ['Stock adjustments', 'Corrections up or down, with a reason.', 'New adjustment'],
            'damage' => ['Damaged stock', 'Goods damaged in store or in transit, written off at cost.', 'Record damage'],
            'wastage' => ['Wastage', 'Cut pieces, short length, spoiled packing written off.', 'Record wastage'],
            'return' => ['Stock returns', 'Goods coming back into stock from the floor or a buyer sample.', 'New return'],
        ];
        foreach ($entries as $type => [$title, $subtitle, $action]) {
            $page('stock-entries.index.'.$type, $title, $subtitle, $action, ['Search', 'Warehouse', 'Date range', 'Status'],
                [['Number', $l], ['Date', $l], ['Warehouse', $l], ['Items', $r], ['Reason', $l], ['Value', $r], ['Status', $l]],
                [['ADJ-26-00014', '30 Oct 2026', 'Ashulia godown', '3', 'Monthly count difference', '4,250.00', 'Posted'], ['ADJ-26-00013', '24 Oct 2026', 'Uttara store room', '1', 'Carton crushed in unloading', '1,180.00', 'Posted'], ['ADJ-26-00012', '20 Oct 2026', 'CEPZ godown', '5', 'Opening for new rack', '36,900.00', 'Draft']]);
        }
        $page('stock-entries.index.transfer', 'Stock transfers', 'Move stock between warehouses.', 'New transfer', ['Search', 'From', 'To', 'Date range', 'Status'],
            [['Number', $l], ['Date', $l], ['From', $l], ['To', $l], ['Items', $r], ['Status', $l]],
            [['TRF-26-00031', '31 Oct 2026', 'Ashulia godown', 'CEPZ godown', '6', 'Posted'], ['TRF-26-00030', '29 Oct 2026', 'Uttara store room', 'Ashulia godown', '2', 'Posted'], ['TRF-26-00029', '29 Oct 2026', 'CEPZ godown', 'Uttara store room', '1', 'Draft']]);
        $page('stock-entries.index.count', 'Physical count', 'Count a warehouse or a rack, compare with the system and post the difference.', 'Start a count', ['Warehouse', 'Rack', 'Date range'],
            [['Number', $l], ['Date', $l], ['Warehouse', $l], ['Items counted', $r], ['Short', $r], ['Over', $r], ['Status', $l]],
            [['ADJ-26-00011', '15 Oct 2026', 'Ashulia godown', '214', '6', '2', 'Posted'], ['ADJ-26-00008', '15 Sep 2026', 'Uttara store room', '96', '1', '0', 'Posted'], ['ADJ-26-00015', '01 Nov 2026', 'CEPZ godown', '0', '0', '0', 'Draft']]);
        $page('stock.ledger', 'Stock ledger', 'Every movement of one product with running balance.', null, ['Product', 'Warehouse', 'Date range'],
            [['Date', $l], ['Type', $l], ['Reference', $l], ['Warehouse', $l], ['In', $r], ['Out', $r], ['Balance', $r]],
            [['01 Oct 2026', 'Opening stock', 'ADJ-26-00001', 'Ashulia godown', '10,000', '', '10,000'], ['12 Oct 2026', 'Purchase receive', 'GRN-26-00018', 'Ashulia godown', '15,000', '', '25,000'], ['20 Oct 2026', 'Sale', 'DC-26-00044', 'Ashulia godown', '', '6,400', '18,600']]);
        $page('stock.valuation', 'Stock valuation', 'Stock value at moving average cost, by product and warehouse.', null, ['Warehouse', 'Category', 'As of date'],
            [['SKU', $l], ['Product', $l], ['On hand', $r], ['Avg cost', $r], ['Value', $r]],
            [['ZIP-2004', 'YKK #5 metal zipper, 18 cm', '18,600', '22.50', '418,500.00'], ['THR-4002', 'Coats Epic 120, black', '320', '355.00', '113,600.00'], ['LBL-3010', 'Woven main label 50 x 20', '96,000', '1.40', '134,400.00']]);
        $page('stock.alerts', 'Stock alerts', 'Below minimum, above maximum, and batches near expiry.', null, ['Warehouse', 'Alert type'],
            [['Product', $l], ['Warehouse', $l], ['On hand', $r], ['Min', $r], ['Max', $r], ['Alert', $l]],
            [['Polyester button 18L, navy', 'Uttara store room', '42 gr', '100 gr', '600 gr', 'Below minimum'], ['Poly bag 12 x 16, printed', 'Ashulia godown', '48,000', '5,000', '30,000', 'Above maximum'], ['Fusible interlining 40 g', 'CEPZ godown', '850 m', '500 m', '4,000 m', 'Batch expires in 21 days']]);

        /* ---------- Trade documents ---------- */
        $docs = [
            'sales_quotation' => ['Quotations', 'Prices offered to buyers before they order.', 'New quotation', 'Buyer', 'Valid until', ['QT-26-00052', 'Ha-Meem Group', 'Valid to 15 Nov', 'Open', '312,400.00']],
            'sales_order' => ['Sales orders', 'Confirmed buyer orders. Open quantity is reserved from stock.', 'New sales order', 'Buyer', 'Delivery by', ['SO-26-00041', 'DBL Group', 'Deliver by 10 Nov', 'Partly done', '1,184,000.00']],
            'delivery_challan' => ['Delivery challans', 'Goods sent to the buyer, full or part of an order.', 'New challan', 'Buyer', 'Vehicle', ['DC-26-00044', 'Square Fashions', 'Dhaka Metro TA 11-2345', 'Completed', '']],
            'sales_invoice' => ['Sales invoices', 'Cash and credit sales, wholesale and retail, with VAT.', 'New invoice', 'Buyer', 'Due', ['INV-26-00118', 'Beximco Apparels', 'Due 30 Nov', 'Unpaid', '486,750.00']],
            'sales_return' => ['Sales returns', 'Goods a buyer sent back, and exchanges.', 'New return', 'Buyer', 'Against invoice', ['SRT-26-00009', 'Ha-Meem Group', 'INV-26-00104', 'Completed', '18,400.00']],
            'purchase_requisition' => ['Purchase requisitions', 'What the store needs, waiting for approval.', 'New requisition', 'Requested by', 'Needed by', ['PR-26-00027', 'Kamal Hossain', 'Needed 08 Nov', 'Waiting for approval', '96,000.00']],
            'supplier_quotation' => ['Supplier quotations', 'Prices from suppliers, side by side.', 'New supplier quotation', 'Supplier', 'Valid until', ['SQ-26-00019', 'YKK Bangladesh', 'Valid to 20 Nov', 'Open', '742,500.00']],
            'purchase_order' => ['Purchase orders', 'Orders to suppliers. Need approval before they go out.', 'New purchase order', 'Supplier', 'Delivery by', ['PO-26-00063', 'Coats Bangladesh', 'Deliver by 12 Nov', 'Open', '1,210,000.00']],
            'purchase_receive' => ['Goods received', 'What arrived from suppliers, full or part of a PO.', 'Receive goods', 'Supplier', 'Against PO', ['GRN-26-00018', 'YKK Bangladesh', 'PO-26-00058', 'Completed', '']],
            'purchase_invoice' => ['Purchase invoices', 'Supplier bills with discount, freight, customs and VAT.', 'New purchase invoice', 'Supplier', 'Due', ['PI-26-00071', 'Avery Dennison BD', 'Due 25 Nov', 'Partly paid', '338,200.00']],
            'purchase_return' => ['Purchase returns', 'Goods sent back to suppliers.', 'New purchase return', 'Supplier', 'Against invoice', ['PRT-26-00006', 'Rahman Button Works', 'PI-26-00066', 'Completed', '12,600.00']],
            'proforma_invoice' => ['Proforma invoices', 'PI for overseas buyers, the basis for their LC.', 'New PI', 'Buyer', 'Incoterm', ['PFI-26-00014', 'Northline Apparel GmbH', 'FOB Chattogram', 'Open', 'EUR 48,200.00']],
            'commercial_invoice' => ['Commercial invoices', 'Export invoices against LC, in foreign currency.', 'New commercial invoice', 'Buyer', 'LC', ['CI-26-00011', 'Westbridge Brands Inc.', 'LC 0012-2611-0045', 'Unpaid', 'USD 61,450.00']],
            'packing_list' => ['Packing lists', 'Cartons, net and gross weight per item for a shipment.', 'New packing list', 'Buyer', 'Invoice', ['PL-26-00011', 'Westbridge Brands Inc.', 'CI-26-00011', 'Completed', '184 cartons']],
        ];
        foreach ($docs as $type => [$title, $subtitle, $action, $party, $extraCol, $row]) {
            $page('documents.index.'.$type, $title, $subtitle, $action, ['Search number', $party, 'Date range', 'Status'],
                [['Number', $l], ['Date', $l], [$party, $l], [$extraCol, $l], ['Status', $l], ['Amount', $r]],
                [[$row[0], '31 Oct 2026', $row[1], $row[2], $row[3], $row[4]],
                    [self::earlier($row[0], 1), '28 Oct 2026', $row[1] === 'Ha-Meem Group' ? 'Square Fashions' : 'Ha-Meem Group', $row[2], 'Completed', $row[4]],
                    [self::earlier($row[0], 2), '25 Oct 2026', 'DBL Group', $row[2], 'Draft', $row[4]]]);
        }
        $page('payments.index.receive', 'Customer collections', 'Money received from buyers, set against invoices. Anything left is an advance.', 'Receive payment',
            ['Search', 'Customer', 'Account', 'Date range'],
            [['Number', $l], ['Date', $l], ['Customer', $l], ['Received in', $l], ['Method', $l], ['Amount', $r]],
            [['RV-26-00087', '31 Oct 2026', 'Ha-Meem Group', 'Dutch-Bangla Bank', 'Cheque 448812', '250,000.00'], ['RV-26-00086', '30 Oct 2026', 'Square Fashions', 'Cash in hand', 'Cash', '42,500.00'], ['RV-26-00085', '29 Oct 2026', 'Westbridge Brands Inc.', 'BRAC Bank', 'TT / wire', 'USD 20,000.00']]);
        $page('payments.index.pay', 'Supplier payments', 'Money paid to suppliers, set against their invoices. Anything left is an advance.', 'Pay supplier',
            ['Search', 'Supplier', 'Account', 'Date range'],
            [['Number', $l], ['Date', $l], ['Supplier', $l], ['Paid from', $l], ['Method', $l], ['Amount', $r]],
            [['PV-26-00064', '31 Oct 2026', 'YKK Bangladesh', 'Dutch-Bangla Bank', 'Bank transfer', '400,000.00'], ['PV-26-00063', '29 Oct 2026', 'Rahman Button Works', 'bKash merchant', 'bKash', '18,000.00'], ['PV-26-00062', '27 Oct 2026', 'Coats Bangladesh', 'BRAC Bank', 'Cheque 120044', '150,000.00']]);
        $page('customers.index', 'Customers and buyers', 'Local factories and international buyers with credit limit, terms and balance.', 'Add customer',
            ['Search', 'Category', 'Local or international', 'With due only'],
            [['Code', $l], ['Company', $l], ['Contact', $l], ['Phone', $l], ['Type', $l], ['Credit limit', $r], ['Balance', $r]],
            [['C-0001', 'Ha-Meem Group', 'Md. Selim', '01711 223344', 'Local', '2,000,000.00', '842,300.00'], ['C-0004', 'Square Fashions Ltd.', 'Nusrat Jahan', '01819 556677', 'Local', '1,500,000.00', '126,450.00'], ['C-0011', 'Westbridge Brands Inc.', 'Laura Chen', '+1 212 555 0148', 'International', 'USD 150,000.00', 'USD 61,450.00']]);
        $page('suppliers.index', 'Suppliers', 'Local makers and overseas mills with terms and what is owed.', 'Add supplier',
            ['Search', 'Category', 'Local or international', 'With due only'],
            [['Code', $l], ['Company', $l], ['Contact', $l], ['Phone', $l], ['Type', $l], ['Payment terms', $l], ['Balance', $r]],
            [['S-0001', 'YKK Bangladesh Pte.', 'Arif Hasan', '01713 404040', 'Local', '45 days', '1,108,000.00'], ['S-0003', 'Coats Bangladesh Ltd.', 'Shirin Akter', '01715 909090', 'Local', '30 days', '412,750.00'], ['S-0007', 'Zhejiang Weixing Zipper', 'Lily Wang', '+86 576 8888 2211', 'International', 'LC at sight', 'USD 18,900.00']]);

        /* ---------- Accounts ---------- */
        $page('money.index', 'Cash, bank and mobile', 'Balances of every cash, bank and mobile banking account, with deposit, withdrawal and transfer.', 'Transfer money',
            ['Type'],
            [['Account', $l], ['Type', $l], ['Bank or wallet', $l], ['Number', $l], ['Balance', $r]],
            [['Cash in hand', 'Cash', '', '', '186,420.00'], ['Dutch-Bangla Bank, Uttara', 'Bank', 'Dutch-Bangla Bank', '1071100045632', '2,844,105.00'], ['bKash merchant', 'Mobile', 'bKash', '01711 000001', '38,260.00']]);
        $vouchers = ['journal' => 'Journal vouchers', 'payment' => 'Payment vouchers', 'receipt' => 'Receipt vouchers', 'contra' => 'Contra and transfers', 'debit' => 'Debit vouchers', 'credit' => 'Credit vouchers'];
        foreach ($vouchers as $type => $title) {
            $prefix = ['journal' => 'JV', 'payment' => 'PV', 'receipt' => 'RV', 'contra' => 'CV', 'debit' => 'PV', 'credit' => 'RV'][$type];
            $page('vouchers.index.'.$type, $title, 'Balanced vouchers: debits always equal credits.', 'New voucher', ['Search', 'Account', 'Date range'],
                [['Number', $l], ['Date', $l], ['Narration', $l], ['Accounts', $l], ['Amount', $r]],
                [[$prefix.'-26-00031', '31 Oct 2026', 'Office rent for October', 'Office rent / Dutch-Bangla Bank', '85,000.00'], [$prefix.'-26-00030', '30 Oct 2026', 'Cash deposited to bank', 'Dutch-Bangla Bank / Cash in hand', '150,000.00'], [$prefix.'-26-00029', '28 Oct 2026', 'Year end accrual, audit fee', 'Other expenses / Salary payable', '40,000.00']]);
        }
        $book = [['Date', $l], ['Voucher', $l], ['Particulars', $l], ['Debit', $r], ['Credit', $r], ['Balance', $r]];
        $bookRows = [['01 Oct 2026', '', 'Opening balance', '', '', '212,000.00'], ['03 Oct 2026', 'RV-26-00061', 'Received from Square Fashions', '42,500.00', '', '254,500.00'], ['05 Oct 2026', 'PV-26-00048', 'Loading and unloading, Ashulia', '', '6,800.00', '247,700.00']];
        $page('books.ledger', 'General ledger', 'Any account or party with opening balance and running balance.', null, ['Account or party', 'Date range'], $book, $bookRows);
        $page('books.cash', 'Cash book', 'Daily cash in and out with running balance.', null, ['Cash account', 'Date range'], $book, $bookRows);
        $page('books.bank', 'Bank book', 'Deposits and withdrawals per bank account.', null, ['Bank account', 'Date range'], $book, $bookRows);
        $page('books.reconcile', 'Bank reconciliation', 'Tick the lines that appear on the bank statement and compare balances.', 'Save cleared lines', ['Bank account', 'Statement date', 'Statement balance'],
            [['Date', $l], ['Voucher', $l], ['Particulars', $l], ['Amount', $r], ['Cleared on', $l]],
            [['28 Oct 2026', 'RV-26-00085', 'Cheque from Ha-Meem Group', '250,000.00', '30 Oct 2026'], ['29 Oct 2026', 'PV-26-00062', 'Cheque to Coats Bangladesh', '-150,000.00', 'Not yet'], ['31 Oct 2026', '', 'Bank charges (from statement)', '-575.00', 'Not yet']]);

        $page('expenses.index.expense', 'Expenses', 'Daily expenses by category. A manager approves before they post.', 'Add expense',
            ['Search', 'Category', 'Paid from', 'Date range', 'Status'],
            [['Number', $l], ['Date', $l], ['Category', $l], ['Paid from', $l], ['Payee', $l], ['Amount', $r], ['Status', $l]],
            [['EXP-26-00142', '31 Oct 2026', 'Office rent', 'Dutch-Bangla Bank', 'Uttara landlord', '85,000.00', 'Approved'], ['EXP-26-00141', '31 Oct 2026', 'Loading and unloading', 'Cash in hand', 'Ashulia labour', '6,800.00', 'Waiting'], ['EXP-26-00140', '30 Oct 2026', 'Utility bills', 'bKash merchant', 'DESCO', '12,460.00', 'Approved']]);
        $page('expenses.index.income', 'Other income', 'Income outside sales: carton sale, bank interest, rent received.', 'Add income',
            ['Search', 'Category', 'Received in', 'Date range'],
            [['Number', $l], ['Date', $l], ['Category', $l], ['Received in', $l], ['From', $l], ['Amount', $r], ['Status', $l]],
            [['EXP-26-00139', '30 Oct 2026', 'Carton sale', 'Cash in hand', 'Scrap buyer', '4,200.00', 'Approved'], ['EXP-26-00131', '25 Oct 2026', 'Bank interest', 'Dutch-Bangla Bank', 'Dutch-Bangla Bank', '1,846.00', 'Approved'], ['EXP-26-00120', '20 Oct 2026', 'Other income', 'Cash in hand', 'Sample charge', '1,500.00', 'Waiting']]);

        /* ---------- HR ---------- */
        $page('attendance.index', 'Attendance', 'Mark the day for everyone in one go; monthly summary per person.', 'Save attendance', ['Date', 'Department'],
            [['Employee', $l], ['Department', $l], ['Status', $l], ['Check in', $l], ['Check out', $l]],
            [['Kamal Hossain', 'Store', 'Present', '09:02 AM', '06:15 PM'], ['Tanvir Hasan', 'Sales', 'Late', '09:48 AM', '06:30 PM'], ['Shamima Nasrin', 'Accounts', 'On leave', '', '']]);
        $page('leaves.index', 'Leave', 'Applications, approvals and balance per person.', 'Apply for leave', ['Employee', 'Type', 'Status'],
            [['Employee', $l], ['Type', $l], ['From', $l], ['To', $l], ['Days', $r], ['Status', $l]],
            [['Shamima Nasrin', 'Casual', '01 Nov 2026', '02 Nov 2026', '2', 'Approved'], ['Abdul Karim', 'Sick', '28 Oct 2026', '28 Oct 2026', '1', 'Approved'], ['Tanvir Hasan', 'Annual', '20 Nov 2026', '24 Nov 2026', '5', 'Waiting']]);
        $page('payroll.index', 'Payroll', 'Monthly salary with allowance, sales commission, deductions and advance recovery.', 'Generate this month', ['Month', 'Status'],
            [['Employee', $l], ['Basic', $r], ['Allowance', $r], ['Commission', $r], ['Deductions', $r], ['Net pay', $r], ['Status', $l]],
            [['Kamal Hossain', '28,000.00', '6,000.00', '0.00', '2,000.00', '32,000.00', 'Paid'], ['Tanvir Hasan', '32,000.00', '6,000.00', '14,860.00', '0.00', '52,860.00', 'Draft'], ['Abdul Karim', '22,000.00', '4,000.00', '0.00', '5,000.00', '21,000.00', 'Draft']]);

        /* ---------- Alerts and system ---------- */
        $page('notifications.index', 'Alerts', 'Low stock, dues, LC expiry, approvals waiting. SMS, email and WhatsApp channels are set under Settings.', null, ['Type'],
            [['Alert', $l], ['Details', $l], ['Since', $l]],
            [['Low stock', 'Polyester button 18L, navy: 42 gr left at Uttara store room (minimum 100)', 'Today'], ['Customer due', 'Beximco Apparels: Tk 486,750 overdue by 12 days', '19 Oct 2026'], ['LC expiry', 'LC 0012-2611-0045 (Westbridge Brands) expires in 18 days', '01 Nov 2026'], ['Approval', 'Purchase order PO-26-00064 waits for approval', 'Today']]);
        $page('backups.index', 'Backup and restore', 'Daily automatic backup of the whole database; download or restore a copy.', 'Back up now', [],
            [['File', $l], ['Size', $r], ['Taken', $l], ['By', $l]],
            [['backup-2026-11-01-0200.sql.gz', '4.8 MB', '01 Nov 2026, 02:00 AM', 'Automatic'], ['backup-2026-10-31-0200.sql.gz', '4.7 MB', '31 Oct 2026, 02:00 AM', 'Automatic'], ['backup-2026-10-30-1612.sql.gz', '4.7 MB', '30 Oct 2026, 04:12 PM', 'System Admin']]);

        /* ---------- Reports ---------- */
        foreach (self::reports() as $group => $reports) {
            foreach ($reports as $key => $report) {
                [$title, $subtitle, $columns, $rows] = $report;
                $options = $report[4] ?? [];
                $page('reports.show.'.$key, $title, $subtitle, null, ['Date range', 'Warehouse or party'],
                    array_map(fn ($c, $i) => [$c, self::numeric(array_column($rows, $i)) ? 'end' : 'start'], $columns, array_keys($columns)),
                    $rows, ['kind' => 'report', 'group' => $group] + $options);
            }
        }

        return $pages;
    }

    /** INV-26-00118 minus 2 is INV-26-00116. */
    protected static function earlier(string $number, int $by): string
    {
        return preg_replace_callback('/(\d+)$/', fn ($m) => str_pad((string) max(1, (int) $m[1] - $by), strlen($m[1]), '0', STR_PAD_LEFT), $number);
    }

    /** A column of amounts or counts is right aligned. */
    protected static function numeric(array $values): bool
    {
        $values = array_filter($values, fn ($v) => $v !== '');

        return $values !== [] && collect($values)->every(fn ($v) => preg_match('/^(-?[\d,]+(\.\d+)?( (gr|m|cones))?|(USD|EUR) [\d,.]+)$/', (string) $v));
    }

    /** @return array<string, array<string, array{0: string, 1: string, 2: list<string>, 3: list<list<string>>}>> */
    public static function reports(): array
    {
        $sale = [['31 Oct 2026', '14', '486,750.00', '73,012.50', '559,762.50'], ['30 Oct 2026', '9', '312,400.00', '46,860.00', '359,260.00'], ['29 Oct 2026', '11', '405,100.00', '60,765.00', '465,865.00']];

        return [
            'Sales' => [
                'sales-summary' => ['Sales summary', 'Invoices, sales value, VAT and total per day.', ['Date', 'Invoices', 'Net sales', 'VAT', 'Total'], $sale],
                'sales-daily' => ['Daily sales report', 'Every invoice of a day with buyer and amount.', ['Invoice', 'Customer', 'Net sales', 'VAT', 'Total'], [['INV-26-00118', 'Beximco Apparels', '423,260.87', '63,489.13', '486,750.00'], ['INV-26-00117', 'Square Fashions', '36,956.52', '5,543.48', '42,500.00'], ['INV-26-00116', 'Walk-in, retail', '1,600.00', '240.00', '1,840.00']]],
                'sales-monthly' => ['Monthly sales report', 'Sales per month for the year.', ['Month', 'Invoices', 'Net sales', 'VAT', 'Total'], [['Oct 2026', '248', '9,840,300.00', '1,476,045.00', '11,316,345.00'], ['Sep 2026', '231', '9,102,650.00', '1,365,397.50', '10,468,047.50'], ['Aug 2026', '219', '8,640,900.00', '1,296,135.00', '9,937,035.00']]],
                'sales-yearly' => ['Yearly sales report', 'Sales per financial year.', ['Year', 'Invoices', 'Net sales', 'VAT', 'Total'], [['FY 2026-27 (to date)', '812', '31,904,800.00', '4,785,720.00', '36,690,520.00'], ['FY 2025-26', '2,904', '104,220,500.00', '15,633,075.00', '119,853,575.00'], ['FY 2024-25', '2,511', '88,410,300.00', '13,261,545.00', '101,671,845.00']]],
                'sales-by-customer' => ['Customer-wise sales', 'Sales per buyer for the period.', ['Customer', 'Invoices', 'Qty', 'Net sales', 'Share %'], [['Ha-Meem Group', '42', '1,284,000', '2,410,600.00', '24.5'], ['DBL Group', '31', '940,500', '1,862,300.00', '18.9'], ['Square Fashions', '28', '702,000', '1,204,750.00', '12.2']]],
                'sales-by-product' => ['Product-wise sales', 'Quantity and value sold per product.', ['Product', 'Qty', 'Avg price', 'Net sales', 'Gross profit'], [['YKK #5 metal zipper, 18 cm', '64,000', '31.00', '1,984,000.00', '544,000.00'], ['Woven main label 50 x 20', '380,000', '2.10', '798,000.00', '266,000.00'], ['Polyester button 18L', '1,920 gr', '240.00', '460,800.00', '115,200.00']]],
                'sales-by-category' => ['Category-wise sales', 'Sales per product category.', ['Category', 'Products', 'Qty', 'Net sales', 'Share %'], [['Zippers', '38', '112,400', '3,120,500.00', '31.7'], ['Labels', '64', '1,240,000', '2,604,000.00', '26.5'], ['Thread', '22', '4,880 cones', '1,976,400.00', '20.1']]],
                'sales-profit' => ['Profit-wise sales', 'Revenue, cost of goods and gross profit per invoice.', ['Invoice', 'Customer', 'Net sales', 'Cost', 'Gross profit', 'Margin %'], [['INV-26-00118', 'Beximco Apparels', '423,260.87', '318,400.00', '104,860.87', '24.8'], ['INV-26-00117', 'Square Fashions', '36,956.52', '27,900.00', '9,056.52', '24.5'], ['INV-26-00115', 'DBL Group', '612,000.00', '466,500.00', '145,500.00', '23.8']]],
                'customer-profit' => ['Customer-wise profit', 'Gross profit earned on each buyer.', ['Customer', 'Net sales', 'Cost', 'Gross profit', 'Margin %'], [['Ha-Meem Group', '2,410,600.00', '1,812,300.00', '598,300.00', '24.8'], ['DBL Group', '1,862,300.00', '1,421,000.00', '441,300.00', '23.7'], ['Square Fashions', '1,204,750.00', '930,100.00', '274,650.00', '22.8']]],
                'sales-returns' => ['Sales return report', 'Returns by buyer and reason.', ['Return', 'Date', 'Customer', 'Qty', 'Amount'], [['SRT-26-00009', '30 Oct 2026', 'Ha-Meem Group', '800', '18,400.00'], ['SRT-26-00008', '22 Oct 2026', 'DBL Group', '2,000', '6,200.00'], ['SRT-26-00007', '14 Oct 2026', 'Square Fashions', '12 gr', '3,240.00']]],
                'sales-commission' => ['Sales commission', 'Commission earned per salesperson.', ['Salesperson', 'Invoices', 'Net sales', 'Rate %', 'Commission'], [['Tanvir Hasan', '64', '2,972,000.00', '0.5', '14,860.00'], ['Rafiqul Islam', '41', '1,950,300.00', '0.5', '9,751.50'], ['Farhana Akter', '12', '640,000.00', '0.5', '3,200.00']]],
            ],
            'Purchase' => [
                'purchase-summary' => ['Purchase report', 'Purchase invoices per day with VAT and costs.', ['Date', 'Invoices', 'Net purchase', 'Freight and customs', 'VAT', 'Total'], [['31 Oct 2026', '3', '742,500.00', '18,400.00', '111,375.00', '872,275.00'], ['29 Oct 2026', '2', '296,000.00', '6,200.00', '44,400.00', '346,600.00'], ['27 Oct 2026', '4', '1,210,000.00', '42,000.00', '181,500.00', '1,433,500.00']]],
                'purchase-by-supplier' => ['Supplier-wise purchase', 'Purchases per supplier.', ['Supplier', 'Invoices', 'Net purchase', 'Returns', 'Net'], [['YKK Bangladesh', '18', '4,120,000.00', '0.00', '4,120,000.00'], ['Coats Bangladesh', '11', '2,206,500.00', '12,600.00', '2,193,900.00'], ['Avery Dennison BD', '9', '1,338,200.00', '0.00', '1,338,200.00']]],
                'purchase-returns' => ['Purchase return report', 'Goods sent back to suppliers.', ['Return', 'Date', 'Supplier', 'Qty', 'Amount'], [['PRT-26-00006', '28 Oct 2026', 'Rahman Button Works', '60 gr', '12,600.00'], ['PRT-26-00005', '16 Oct 2026', 'Coats Bangladesh', '40 cones', '14,200.00'], ['PRT-26-00004', '02 Oct 2026', 'Avery Dennison BD', '5,000', '7,000.00']]],
                'purchase-profitability' => ['Purchase profitability', 'Average landed cost against average selling price per product.', ['Product', 'Avg landed cost', 'Avg selling price', 'Margin', 'Margin %'], [['YKK #5 metal zipper, 18 cm', '22.50', '31.00', '8.50', '27.4'], ['Coats Epic 120, black', '355.00', '410.00', '55.00', '13.4'], ['Woven main label 50 x 20', '1.40', '2.10', '0.70', '33.3']]],
            ],
            'Stock' => [
                'stock' => ['Stock report', 'Current stock of every product.', ['Product', 'Unit', 'On hand', 'Reserved', 'Available', 'Value'], [['YKK #5 metal zipper, 18 cm', 'Pcs', '18,600', '6,000', '12,600', '418,500.00'], ['Polyester button 18L', 'Gross', '1,240', '300', '940', '223,200.00'], ['Coats Epic 120, black', 'Cone', '320', '40', '280', '113,600.00']]],
                'stock-by-warehouse' => ['Warehouse-wise stock', 'Stock and value per warehouse.', ['Warehouse', 'Products', 'Qty lines', 'Value'], [['Ashulia godown', '186', '2,941', '6,840,200.00'], ['Uttara store room', '92', '1,104', '1,962,450.00'], ['CEPZ godown', '64', '780', '2,210,900.00']]],
                'stock-movement' => ['Stock movement report', 'In and out by movement type.', ['Type', 'Lines', 'Qty in', 'Qty out', 'Value'], [['Purchase receive', '84', '412,000', '', '9,840,100.00'], ['Sale', '196', '', '388,400', '8,102,300.00'], ['Transfer', '22', '18,000', '18,000', '0.00']]],
                'stock-valuation' => ['Stock valuation report', 'Stock value at moving average cost.', ['Category', 'Products', 'Qty', 'Value'], [['Zippers', '38', '64,200', '3,412,000.00'], ['Labels', '64', '1,880,000', '2,632,000.00'], ['Thread', '22', '1,920 cones', '1,104,000.00']]],
                'low-stock' => ['Low stock report', 'Products at or below their minimum.', ['Product', 'Warehouse', 'On hand', 'Minimum', 'Short'], [['Polyester button 18L, navy', 'Uttara store room', '42', '100', '58'], ['Elastic 25 mm, black', 'Ashulia godown', '180', '500', '320'], ['Hangtag string, natural', 'CEPZ godown', '2,000', '5,000', '3,000']]],
                'damaged-stock' => ['Damaged stock report', 'Damage and wastage written off.', ['Date', 'Product', 'Warehouse', 'Qty', 'Value'], [['24 Oct 2026', 'Poly bag 12 x 16', 'Uttara store room', '1,200', '1,180.00'], ['18 Oct 2026', 'Interlining 40 g', 'CEPZ godown', '35 m', '1,575.00'], ['09 Oct 2026', 'Carton 5 ply', 'Ashulia godown', '22', '2,640.00']]],
            ],
            'Buyers and suppliers' => [
                'customer-dues' => ['Customer due report', 'What each buyer owes, with ageing.', ['Customer', '0-30 days', '31-60 days', '61-90 days', 'Over 90', 'Total due'], [['Ha-Meem Group', '612,300.00', '230,000.00', '0.00', '0.00', '842,300.00'], ['Beximco Apparels', '0.00', '486,750.00', '0.00', '0.00', '486,750.00'], ['Square Fashions', '126,450.00', '0.00', '0.00', '0.00', '126,450.00']]],
                'supplier-dues' => ['Supplier due report', 'What is owed to each supplier, with ageing.', ['Supplier', '0-30 days', '31-60 days', '61-90 days', 'Over 90', 'Total due'], [['YKK Bangladesh', '708,000.00', '400,000.00', '0.00', '0.00', '1,108,000.00'], ['Coats Bangladesh', '412,750.00', '0.00', '0.00', '0.00', '412,750.00'], ['Rahman Button Works', '0.00', '0.00', '28,400.00', '0.00', '28,400.00']]],
                'customer-ledger' => ['Customer ledger report', 'Invoices, returns and payments of one buyer with balance.', ['Date', 'Particulars', 'Debit', 'Credit', 'Balance'], [['01 Oct 2026', 'Opening balance', '', '', '410,000.00'], ['12 Oct 2026', 'Invoice INV-26-00098', '432,300.00', '', '842,300.00'], ['20 Oct 2026', 'Payment RV-26-00071', '', '250,000.00', '592,300.00']]],
                'supplier-ledger' => ['Supplier ledger report', 'Bills, returns and payments of one supplier with balance.', ['Date', 'Particulars', 'Debit', 'Credit', 'Balance'], [['01 Oct 2026', 'Opening balance', '', '', '908,000.00'], ['14 Oct 2026', 'Purchase invoice PI-26-00066', '', '600,000.00', '1,508,000.00'], ['31 Oct 2026', 'Payment PV-26-00064', '400,000.00', '', '1,108,000.00']]],
                'accounts-receivable' => ['Accounts receivable', 'Open sales invoices with due dates.', ['Invoice', 'Customer', 'Due date', 'Total', 'Paid', 'Due'], [['INV-26-00118', 'Beximco Apparels', '30 Nov 2026', '486,750.00', '0.00', '486,750.00'], ['INV-26-00104', 'Ha-Meem Group', '15 Nov 2026', '612,300.00', '0.00', '612,300.00'], ['INV-26-00099', 'Square Fashions', '10 Nov 2026', '168,950.00', '42,500.00', '126,450.00']]],
                'accounts-payable' => ['Accounts payable', 'Open purchase invoices with due dates.', ['Invoice', 'Supplier', 'Due date', 'Total', 'Paid', 'Due'], [['PI-26-00071', 'Avery Dennison BD', '25 Nov 2026', '338,200.00', '100,000.00', '238,200.00'], ['PI-26-00069', 'YKK Bangladesh', '20 Nov 2026', '708,000.00', '0.00', '708,000.00'], ['PI-26-00066', 'Coats Bangladesh', '14 Nov 2026', '412,750.00', '0.00', '412,750.00']]],
            ],
            'Accounts' => [
                'trial-balance' => ['Trial balance', 'Debit and credit balance of every account as of the end date; the two totals must agree.', ['Code', 'Account', 'Debit', 'Credit'], [['1110', 'Cash in hand', '186,420.00', ''], ['1121', 'Dutch-Bangla Bank, Uttara', '2,844,105.00', ''], ['1131', 'bKash merchant', '38,260.00', ''], ['1140', 'Accounts receivable', '3,284,600.00', ''], ['1150', 'Inventory', '11,013,550.00', ''], ['1160', 'VAT input (rebate)', '1,084,200.00', ''], ['1210', 'Office equipment', '840,000.00', ''], ['1220', 'Furniture and fixtures', '400,000.00', ''], ['2110', 'Accounts payable', '', '2,104,350.00'], ['2120', 'VAT payable', '', '1,476,045.00'], ['2130', 'Salary and commission payable', '', '98,400.00'], ['3100', "Owner's capital", '', '12,000,000.00'], ['3200', 'Retained earnings', '', '2,686,590.00'], ['4100', 'Sales', '', '9,840,300.00'], ['5100', 'Cost of goods sold', '7,412,100.00', ''], ['6100', 'Office rent', '170,000.00', ''], ['6110', 'Salaries', '612,000.00', ''], ['6120', 'Transport cost', '96,400.00', ''], ['6900', 'Other expenses', '224,050.00', '']], ['totals' => true, 'expand' => false]],
                'profit-loss' => ['Profit and loss statement', 'Sales less cost of goods, then expenses, for the period against the one before.', ['Particulars', 'This period', 'Previous period'], [['#Income', '', ''], ['Sales', '9,840,300.00', '9,102,650.00'], ['Less sales returns', '-27,840.00', '-31,200.00'], ['Less sales discount', '-48,200.00', '-40,100.00'], ['=Net sales', '9,764,260.00', '9,031,350.00'], ['Cost of goods sold', '-7,412,100.00', '-6,918,400.00'], ['=Gross profit', '2,352,160.00', '2,112,950.00'], ['Other income', '25,784.00', '19,300.00'], ['#Operating expenses', '', ''], ['Office rent', '170,000.00', '170,000.00'], ['Salaries', '612,000.00', '598,000.00'], ['Transport cost', '96,400.00', '88,200.00'], ['Utility bills', '41,200.00', '39,800.00'], ['Other expenses', '182,850.00', '171,400.00'], ['=Total expenses', '1,102,450.00', '1,067,400.00'], ['=Net profit', '1,275,494.00', '1,064,850.00']], ['expand' => false]],
                'balance-sheet' => ['Balance sheet', 'Assets against liabilities and equity as of a date.', ['Particulars', 'Amount'], [['#Assets', ''], ['Cash in hand', '186,420.00'], ['Bank accounts', '2,844,105.00'], ['Mobile banking', '38,260.00'], ['Accounts receivable', '3,284,600.00'], ['Inventory', '11,013,550.00'], ['VAT input (rebate)', '1,084,200.00'], ['Fixed assets', '1,240,000.00'], ['=Total assets', '19,691,135.00'], ['#Liabilities', ''], ['Accounts payable', '2,104,350.00'], ['VAT payable', '1,476,045.00'], ['Salary and commission payable', '98,400.00'], ['=Total liabilities', '3,678,795.00'], ['#Equity', ''], ["Owner's capital", '12,000,000.00'], ['Retained earnings', '2,736,846.00'], ['Profit this period', '1,275,494.00'], ['=Total equity', '16,012,340.00'], ['=Liabilities and equity', '19,691,135.00']], ['expand' => false]],
                'cash-flow' => ['Cash flow statement', 'Cash in and out from operations, investing and financing (direct method).', ['Particulars', 'Amount'], [['#Operating activities', ''], ['Received from customers', '8,904,300.00'], ['Paid to suppliers', '-6,410,200.00'], ['Expenses paid', '-1,102,450.00'], ['VAT paid', '-362,798.00'], ['=Net cash from operations', '1,028,852.00'], ['#Investing activities', ''], ['Office equipment bought', '-120,000.00'], ['=Net cash from investing', '-120,000.00'], ['#Financing activities', ''], ['Bank loan repaid', '-150,000.00'], ['=Net cash from financing', '-150,000.00'], ['=Net change in cash', '758,852.00'], ['Cash and bank at the start', '2,309,933.00'], ['=Cash and bank at the end', '3,068,785.00']], ['expand' => false]],
                'vat' => ['VAT and tax report', 'Output VAT on sales less input VAT on purchases, per month (Mushak summary).', ['Month', 'Output VAT', 'Input VAT', 'Payable'], [['Oct 2026', '1,476,045.00', '1,084,200.00', '391,845.00'], ['Sep 2026', '1,365,397.50', '1,002,600.00', '362,797.50'], ['Aug 2026', '1,296,135.00', '968,400.00', '327,735.00']]],
                'income' => ['Income report', 'Sales and other income by category.', ['Category', 'Amount', 'Share %'], [['Sales', '9,840,300.00', '99.7'], ['Carton sale', '18,400.00', '0.2'], ['Bank interest', '7,384.00', '0.1']]],
                'expense' => ['Expense report', 'Expenses by category for the period.', ['Category', 'Amount', 'Share %'], [['Salaries', '612,000.00', '55.5'], ['Office rent', '170,000.00', '15.4'], ['Transport cost', '96,400.00', '8.7']]],
                'daily-accounts' => ['Daily, monthly and yearly accounts', 'Day book: every voucher of the period with totals.', ['Date', 'Voucher', 'Narration', 'Debit', 'Credit'], [['31 Oct 2026', 'JV-26-00031', 'Office rent for October', '85,000.00', '85,000.00'], ['31 Oct 2026', 'RV-26-00087', 'Received from Ha-Meem Group', '250,000.00', '250,000.00'], ['31 Oct 2026', 'PV-26-00064', 'Paid to YKK Bangladesh', '400,000.00', '400,000.00']]],
            ],
            'Export and HR' => [
                'export-import' => ['Export and import report', 'PI, commercial invoice and LC values by buyer and currency.', ['Buyer', 'Currency', 'PI value', 'Invoiced', 'LC value', 'In BDT'], [['Westbridge Brands Inc.', 'USD', '96,000.00', '61,450.00', '150,000.00', '7,527,625.00'], ['Northline Apparel GmbH', 'EUR', '48,200.00', '0.00', '50,000.00', '0.00'], ['Kaori Trading Co.', 'USD', '22,400.00', '22,400.00', '25,000.00', '2,744,000.00']]],
                'shipments' => ['Shipment report', 'Shipments with ETD, ETA, LC and containers.', ['Shipment', 'Buyer', 'ETD', 'ETA', 'Containers', 'Status'], [['SHP-0042', 'Westbridge Brands Inc.', '04 Nov 2026', '29 Nov 2026', '1 x 40HC', 'Booked'], ['SHP-0041', 'Kaori Trading Co.', '22 Oct 2026', '06 Nov 2026', 'LCL', 'Shipped'], ['SHP-0040', 'Northline Apparel GmbH', '15 Nov 2026', '12 Dec 2026', '1 x 20GP', 'Planned']]],
                'payroll' => ['Payroll report', 'Salary, commission and deductions per month.', ['Month', 'People', 'Gross', 'Deductions', 'Net paid'], [['Oct 2026', '24', '842,600.00', '18,400.00', '824,200.00'], ['Sep 2026', '24', '829,100.00', '12,000.00', '817,100.00'], ['Aug 2026', '23', '801,400.00', '9,500.00', '791,900.00']]],
                'attendance' => ['Attendance report', 'Present, late, absent and leave days per person.', ['Employee', 'Present', 'Late', 'Absent', 'Leave'], [['Kamal Hossain', '24', '1', '0', '1'], ['Tanvir Hasan', '21', '4', '1', '0'], ['Shamima Nasrin', '22', '0', '0', '4']]],
            ],
        ];
    }
}
