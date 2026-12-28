<?php

/*
|--------------------------------------------------------------------------
| System settings tabs
|--------------------------------------------------------------------------
| Field types: text, textarea, email, url, number, toggle, image, select.
| These apply to the whole system. Company details (name, logo, BIN,
| address) live on each company under Setup, Companies.
*/

return [

    'general' => [
        'title' => 'General',
        'icon' => 'settings',
        'fields' => [
            'site_name' => ['type' => 'text', 'label' => 'Software name', 'default' => 'Trims ERP', 'help' => 'Shown in the sidebar, browser tab and sign in page.'],
            'logo' => ['type' => 'image', 'label' => 'Sidebar logo', 'help' => 'Light logo on a transparent background, about 320px wide. Leave empty to use the company logo.'],
            'favicon' => ['type' => 'image', 'label' => 'Favicon', 'help' => 'Square, at least 64px. Falls back to the logo.'],
            'support_contact' => ['type' => 'text', 'label' => 'Help contact on the sign in page', 'help' => 'For example "Call IT on 01XXXXXXXXX".'],
        ],
    ],

    'regional' => [
        'title' => 'Date and number format',
        'icon' => 'calendar',
        'fields' => [
            'date_format' => ['type' => 'select', 'label' => 'Date format', 'rules' => 'required', 'default' => 'd M Y', 'options' => ['d M Y' => '01 Nov 2026', 'd/m/Y' => '01/11/2026', 'Y-m-d' => '2026-11-01']],
            'number_style' => ['type' => 'select', 'label' => 'Thousand separators', 'rules' => 'required', 'default' => 'international', 'options' => ['international' => '1,234,567.00', 'south_asian' => '12,34,567.00']],
        ],
    ],

    'security' => [
        'title' => 'Sign in and security',
        'icon' => 'lock',
        'fields' => [
            'login_max_attempts' => ['type' => 'number', 'label' => 'Failed sign ins before a 15 minute lock', 'default' => 5],
            'session_note' => ['type' => 'textarea', 'label' => 'Notice on the sign in page', 'rows' => 2, 'help' => 'For example "Authorised staff only. Every action is recorded."'],
        ],
    ],

    'documents' => [
        'title' => 'Invoices and printing',
        'icon' => 'printer',
        'fields' => [
            'print_tagline' => ['type' => 'text', 'label' => 'Line under the company name on prints', 'help' => 'For example "Importer and supplier of garment trims and accessories".'],
            'print_default' => ['type' => 'select', 'label' => 'Default print size', 'rules' => 'required', 'default' => 'a4', 'options' => ['a4' => 'A4 page', 'pos' => 'POS receipt (80 mm)']],
            'show_logo_on_print' => ['type' => 'toggle', 'label' => 'Show the company logo on prints', 'default' => '1'],
            'signature_labels' => ['type' => 'text', 'label' => 'Signature boxes', 'default' => 'Prepared by | Checked by | Authorised signature', 'help' => 'Separate with |. Printed at the foot of A4 documents.'],
            'invoice_footer' => ['type' => 'textarea', 'label' => 'Footer on every invoice', 'rows' => 2, 'help' => 'For example bank details for payment.'],
            'sales_terms' => ['type' => 'textarea', 'label' => 'Sales invoice terms', 'rows' => 3],
            'quotation_terms' => ['type' => 'textarea', 'label' => 'Quotation terms', 'rows' => 3, 'help' => 'For example "Prices valid for 15 days. Delivery 7 working days after PO."'],
            'proforma_terms' => ['type' => 'textarea', 'label' => 'Proforma invoice terms', 'rows' => 3, 'help' => 'Payment by irrevocable LC at sight, shipment terms, beneficiary bank.'],
            'purchase_terms' => ['type' => 'textarea', 'label' => 'Purchase order terms', 'rows' => 3],
            'barcode_label_size' => ['type' => 'select', 'label' => 'Barcode label size', 'rules' => 'required', 'default' => '50x25', 'options' => ['50x25' => '50 x 25 mm roll', '38x25' => '38 x 25 mm roll', 'a4_65' => 'A4 sheet, 65 labels']],
        ],
    ],

    'mail' => [
        'title' => 'Email (SMTP)',
        'icon' => 'mail',
        'test' => 'mail',
        'fields' => [
            'smtp_host' => ['type' => 'text', 'label' => 'SMTP server', 'help' => 'For example mail.yourdomain.com. Leave empty to keep email off.'],
            'smtp_port' => ['type' => 'number', 'label' => 'Port', 'default' => 587],
            'smtp_encryption' => ['type' => 'select', 'label' => 'Encryption', 'rules' => 'required', 'default' => 'tls', 'options' => ['tls' => 'TLS (port 587)', 'ssl' => 'SSL (port 465)', 'none' => 'None']],
            'smtp_username' => ['type' => 'text', 'label' => 'Username'],
            'smtp_password' => ['type' => 'secret', 'label' => 'Password'],
            'mail_from_address' => ['type' => 'email', 'label' => 'Send from address'],
            'mail_from_name' => ['type' => 'text', 'label' => 'Send from name'],
        ],
    ],

    'sms' => [
        'title' => 'SMS gateway',
        'icon' => 'phone',
        'test' => 'sms',
        'fields' => [
            'sms_url' => ['type' => 'text', 'label' => 'Gateway URL', 'help' => 'From your SMS provider, with {to}, {message}, {sender} and {key} where the values go. For example https://api.provider.com/send?api_key={key}&senderid={sender}&number={to}&message={message}'],
            'sms_sender' => ['type' => 'text', 'label' => 'Sender ID'],
            'sms_api_key' => ['type' => 'secret', 'label' => 'API key'],
        ],
    ],

    'whatsapp' => [
        'title' => 'WhatsApp Business',
        'icon' => 'whatsapp',
        'test' => 'whatsapp',
        'fields' => [
            'whatsapp_phone_id' => ['type' => 'text', 'label' => 'Phone number ID', 'help' => 'From Meta for Developers, WhatsApp, API setup.'],
            'whatsapp_token' => ['type' => 'secret', 'label' => 'Access token'],
        ],
    ],

    'alerts' => [
        'title' => 'Alerts',
        'icon' => 'alert',
        'fields' => [
            'alert_low_stock' => ['type' => 'toggle', 'label' => 'Low stock', 'default' => '1'],
            'alert_customer_due' => ['type' => 'toggle', 'label' => 'Overdue customer invoices', 'default' => '1'],
            'alert_supplier_due' => ['type' => 'toggle', 'label' => 'Supplier bills coming due', 'default' => '1'],
            'alert_lc_expiry' => ['type' => 'toggle', 'label' => 'LCs close to expiry', 'default' => '1'],
            'alert_approvals' => ['type' => 'toggle', 'label' => 'Documents and expenses waiting for approval', 'default' => '1'],
            'due_reminder_days' => ['type' => 'number', 'label' => 'Warn about supplier bills this many days ahead', 'default' => 7],
            'lc_alert_days' => ['type' => 'number', 'label' => 'Warn about LCs expiring within (days)', 'default' => 30],
            'alert_daily_digest' => ['type' => 'toggle', 'label' => 'Send a morning summary', 'default' => '0', 'help' => 'Every day at 8:00 AM, to the addresses and numbers below.'],
            'alert_emails' => ['type' => 'textarea', 'label' => 'Email the summary to', 'rows' => 2, 'help' => 'One address per line. Empty: every super admin.'],
            'alert_sms_numbers' => ['type' => 'textarea', 'label' => 'SMS the summary to', 'rows' => 2, 'help' => 'One mobile number per line.'],
            'alert_whatsapp_numbers' => ['type' => 'textarea', 'label' => 'WhatsApp the summary to', 'rows' => 2, 'help' => 'One number per line with country code, for example 8801711000000.'],
        ],
    ],
];
