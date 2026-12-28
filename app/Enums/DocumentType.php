<?php

namespace App\Enums;

/** Every numbered document. Each company has one number series per type. */
enum DocumentType: string
{
    case PurchaseRequisition = 'purchase_requisition';
    case SupplierQuotation = 'supplier_quotation';
    case PurchaseOrder = 'purchase_order';
    case PurchaseReceive = 'purchase_receive';
    case PurchaseInvoice = 'purchase_invoice';
    case PurchaseReturn = 'purchase_return';
    case SalesQuotation = 'sales_quotation';
    case SalesOrder = 'sales_order';
    case DeliveryChallan = 'delivery_challan';
    case SalesInvoice = 'sales_invoice';
    case SalesReturn = 'sales_return';
    case ProformaInvoice = 'proforma_invoice';
    case CommercialInvoice = 'commercial_invoice';
    case PackingList = 'packing_list';
    case StockTransfer = 'stock_transfer';
    case StockAdjustment = 'stock_adjustment';
    case ReceiptVoucher = 'receipt_voucher';
    case PaymentVoucher = 'payment_voucher';
    case JournalVoucher = 'journal_voucher';
    case ContraVoucher = 'contra_voucher';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::PurchaseRequisition => 'Purchase requisition',
            self::SupplierQuotation => 'Supplier quotation',
            self::PurchaseOrder => 'Purchase order',
            self::PurchaseReceive => 'Goods received note',
            self::PurchaseInvoice => 'Purchase invoice',
            self::PurchaseReturn => 'Purchase return',
            self::SalesQuotation => 'Sales quotation',
            self::SalesOrder => 'Sales order',
            self::DeliveryChallan => 'Delivery challan',
            self::SalesInvoice => 'Sales invoice',
            self::SalesReturn => 'Sales return',
            self::ProformaInvoice => 'Proforma invoice',
            self::CommercialInvoice => 'Commercial invoice',
            self::PackingList => 'Packing list',
            self::StockTransfer => 'Stock transfer',
            self::StockAdjustment => 'Stock adjustment',
            self::ReceiptVoucher => 'Receipt voucher',
            self::PaymentVoucher => 'Payment voucher',
            self::JournalVoucher => 'Journal voucher',
            self::ContraVoucher => 'Contra voucher',
            self::Expense => 'Expense',
        };
    }

    public function defaultPrefix(): string
    {
        return match ($this) {
            self::PurchaseRequisition => 'PR',
            self::SupplierQuotation => 'SQ',
            self::PurchaseOrder => 'PO',
            self::PurchaseReceive => 'GRN',
            self::PurchaseInvoice => 'PI',
            self::PurchaseReturn => 'PRT',
            self::SalesQuotation => 'QT',
            self::SalesOrder => 'SO',
            self::DeliveryChallan => 'DC',
            self::SalesInvoice => 'INV',
            self::SalesReturn => 'SRT',
            self::ProformaInvoice => 'PFI',
            self::CommercialInvoice => 'CI',
            self::PackingList => 'PL',
            self::StockTransfer => 'TRF',
            self::StockAdjustment => 'ADJ',
            self::ReceiptVoucher => 'RV',
            self::PaymentVoucher => 'PV',
            self::JournalVoucher => 'JV',
            self::ContraVoucher => 'CV',
            self::Expense => 'EXP',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
