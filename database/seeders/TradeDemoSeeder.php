<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Container;
use App\Models\Customer;
use App\Models\Forwarder;
use App\Models\Lc;
use App\Models\Port;
use App\Models\Shipment;
use App\Models\ShippingLine;
use App\Models\Supplier;
use App\Support\Activity;
use App\Support\CompanyContext;
use Illuminate\Database\Seeder;

/**
 * Demo data for every active company: catalogue setup, buyers, suppliers,
 * LCs, shipments, logistics masters and HR. Safe to run again. Names and
 * numbers are samples.
 */
class TradeDemoSeeder extends Seeder
{
    public function run(): void
    {
        Activity::$enabled = false;
        // Every company gets the same demo set, so switching company never shows empty screens.
        foreach (Company::where('is_active', true)->get() as $company) {
            CompanyContext::runAs($company->id, fn () => $this->catalogAndPeople());
            $this->trade($company);
        }
        Activity::$enabled = true;
    }

    /** Categories, brands, sizes, colours, racks, party categories, departments, employees. */
    protected function catalogAndPeople(): void
    {
        $tree = [
            ['Buttons', 'BTN', ['Polyester buttons', 'Metal buttons', 'Snap buttons', 'Wooden buttons']],
            ['Zippers', 'ZIP', ['Metal zippers', 'Nylon coil zippers', 'Plastic moulded zippers', 'Invisible zippers']],
            ['Labels', 'LBL', ['Woven labels', 'Printed care labels', 'Heat transfer labels', 'Size labels']],
            ['Thread', 'THR', ['Polyester spun', 'Core spun', 'Embroidery thread']],
            ['Elastic', 'ELS', ['Knitted elastic', 'Woven elastic']],
            ['Interlining', 'INT', ['Fusible', 'Non fusible']],
            ['Hangtags', 'HTG', ['Paper hangtags', 'String and seal']],
            ['Packing', 'PCK', ['Poly bags', 'Cartons', 'Tissue paper', 'Gum tape']],
        ];
        foreach ($tree as $i => [$name, $code, $children]) {
            $parent = \App\Models\ProductCategory::updateOrCreate(['name' => $name, 'parent_id' => null], ['code' => $code, 'sort_order' => $i]);
            foreach ($children as $child) {
                \App\Models\ProductCategory::updateOrCreate(['name' => $child, 'parent_id' => $parent->id], []);
            }
        }

        foreach ([['YKK', 'Japan'], ['Coats', 'United Kingdom'], ['Avery Dennison', 'United States'], ['Paxar', 'United States'], ['A&E', 'United States'], ['Weixing', 'China'], ['Rahman Button', 'Bangladesh'], ['Shanta Pack', 'Bangladesh']] as [$brand, $country]) {
            \App\Models\Brand::updateOrCreate(['name' => $brand], ['country' => $country]);
        }
        foreach (['14L', '16L', '18L', '20L', '24L', '#3', '#5', '#8', '15 cm', '18 cm', '20 cm', '25 mm', '40 mm', 'S', 'M', 'L', 'XL'] as $i => $size) {
            \App\Models\Size::updateOrCreate(['name' => $size], ['sort_order' => $i]);
        }
        foreach ([['Black', '#111111'], ['White', '#ffffff'], ['Navy 19-4024', '#1f2a44'], ['Antique brass', '#8a6a3b'], ['Nickel', '#b8b8b8'], ['Red 18-1662', '#b0262e'], ['Natural', '#e8dcc4'], ['Olive 18-0430', '#5b5a34']] as [$color, $hex]) {
            \App\Models\Color::updateOrCreate(['name' => $color], ['hex' => $hex]);
        }

        foreach (\App\Models\Warehouse::all() as $warehouse) {
            foreach (['A-01' => 'Buttons and snaps', 'A-02' => 'Zippers', 'B-01' => 'Labels and hangtags', 'B-02' => 'Thread cones', 'C-01' => 'Cartons and poly bags'] as $code => $what) {
                \App\Models\Rack::updateOrCreate(['warehouse_id' => $warehouse->id, 'code' => $code], ['name' => $what]);
            }
        }

        foreach (['Export oriented factory', 'Buying house', 'Local wholesaler', 'Retail shop'] as $name) {
            \App\Models\PartyCategory::updateOrCreate(['type' => 'customer', 'name' => $name]);
        }
        foreach (['Local maker', 'Importer', 'Overseas mill'] as $name) {
            \App\Models\PartyCategory::updateOrCreate(['type' => 'supplier', 'name' => $name]);
        }

        $departments = collect(['Sales', 'Commercial', 'Store', 'Accounts', 'Admin and HR'])->mapWithKeys(fn ($d) => [$d => \App\Models\Department::updateOrCreate(['name' => $d])->id]);
        $designations = collect(['General manager', 'Sales executive', 'Commercial officer', 'Store keeper', 'Accountant', 'Office assistant'])->mapWithKeys(fn ($d) => [$d => \App\Models\Designation::updateOrCreate(['name' => $d])->id]);
        $branchId = \App\Models\Branch::orderBy('id')->value('id');
        foreach ([
            ['E-001', 'Rafiqul Islam', 'Sales', 'General manager', '01711 450011', '2019-03-01', 65000, 12000, 0.5],
            ['E-002', 'Tanvir Hasan', 'Sales', 'Sales executive', '01712 450012', '2021-07-15', 32000, 6000, 0.5],
            ['E-003', 'Nusrat Jahan', 'Sales', 'Sales executive', '01713 450013', '2022-02-01', 30000, 6000, 0.5],
            ['E-004', 'Mizanur Rahman', 'Commercial', 'Commercial officer', '01714 450014', '2020-09-10', 38000, 7000, 0],
            ['E-005', 'Kamal Hossain', 'Store', 'Store keeper', '01715 450015', '2018-11-20', 28000, 6000, 0],
            ['E-006', 'Abdul Karim', 'Store', 'Store keeper', '01716 450016', '2023-01-05', 22000, 4000, 0],
            ['E-007', 'Shamima Nasrin', 'Accounts', 'Accountant', '01717 450017', '2020-04-01', 42000, 8000, 0],
            ['E-008', 'Sohel Rana', 'Admin and HR', 'Office assistant', '01718 450018', '2024-06-01', 16000, 3000, 0],
        ] as [$code, $name, $dept, $desig, $phone, $joined, $basic, $allowance, $commission]) {
            $employee = \App\Models\Employee::updateOrCreate(['code' => $code], [
                'branch_id' => $branchId, 'name' => $name, 'department_id' => $departments[$dept], 'designation_id' => $designations[$desig],
                'phone' => $phone, 'join_date' => $joined, 'basic_salary' => $basic, 'allowance' => $allowance, 'commission_percent' => $commission,
            ]);
            \App\Models\PerformanceReview::updateOrCreate(['employee_id' => $employee->id, 'period' => 'Q3 2026'], [
                'rating' => [5, 4, 4, 3, 4, 3, 5, 4][(int) substr($code, -1) - 1],
                'notes' => 'On time with work, good with buyers and the floor team.',
            ]);
        }
    }

    protected function trade(Company $company): void
    {
        CompanyContext::runAs($company->id, function () {
            $buyers = [];
            foreach ([
                ['C-0001', 'Ha-Meem Group', 'local', 'Md. Selim', '01711 223344', 'Tejgaon, Dhaka', 'Bangladesh', 'BDT', 2000000],
                ['C-0002', 'DBL Group', 'local', 'Arif Chowdhury', '01713 112233', 'Kashimpur, Gazipur', 'Bangladesh', 'BDT', 1800000],
                ['C-0003', 'Square Fashions', 'local', 'Nusrat Jahan', '01819 556677', 'Valuka, Mymensingh', 'Bangladesh', 'BDT', 1500000],
                ['C-0011', 'Westbridge Brands Inc.', 'international', 'Laura Chen', '+1 212 555 0148', '350 Fifth Avenue, New York', 'United States', 'USD', 150000],
                ['C-0012', 'Northline Apparel GmbH', 'international', 'Jonas Weber', '+49 40 8899 2210', 'Hamburg', 'Germany', 'EUR', 60000],
                ['C-0013', 'Kaori Trading Co.', 'international', 'Kenji Sato', '+81 3 5555 0192', 'Osaka', 'Japan', 'USD', 40000],
            ] as [$code, $name, $type, $contact, $phone, $address, $country, $currency, $limit]) {
                $buyers[$code] = Customer::updateOrCreate(['code' => $code], [
                    'company_name' => $name, 'type' => $type, 'contact_person' => $contact, 'phone' => $phone,
                    'address' => $address, 'country' => $country, 'currency' => $currency, 'credit_limit' => $limit, 'payment_terms_days' => 30,
                ]);
            }

            $suppliers = [];
            foreach ([
                ['S-0001', 'YKK Bangladesh', 'local', 'Arif Hasan', '01713 404040', 'DEPZ, Savar', 'Bangladesh', 'BDT'],
                ['S-0007', 'Zhejiang Weixing Zipper', 'international', 'Lily Wang', '+86 576 8888 2211', 'Linhai, Zhejiang', 'China', 'USD'],
                ['S-0008', 'Hong Kong Trims Ltd.', 'international', 'Vincent Lau', '+852 2345 6789', 'Kwun Tong, Hong Kong', 'Hong Kong', 'USD'],
            ] as [$code, $name, $type, $contact, $phone, $address, $country, $currency]) {
                $suppliers[$code] = Supplier::updateOrCreate(['code' => $code], [
                    'company_name' => $name, 'type' => $type, 'contact_person' => $contact, 'phone' => $phone,
                    'address' => $address, 'country' => $country, 'currency' => $currency, 'payment_terms_days' => 45,
                ]);
            }

            $ports = [];
            foreach ([['Chattogram', 'BDCGP', 'Bangladesh', 'sea'], ['HSIA Dhaka', 'BDDAC', 'Bangladesh', 'air'], ['New York / New Jersey', 'USNYC', 'United States', 'sea'], ['Hamburg', 'DEHAM', 'Germany', 'sea'], ['Osaka', 'JPOSA', 'Japan', 'sea'], ['Ningbo', 'CNNGB', 'China', 'sea']] as [$name, $code, $country, $kind]) {
                $ports[$code] = Port::updateOrCreate(['name' => $name], ['code' => $code, 'country' => $country, 'kind' => $kind]);
            }
            $maersk = ShippingLine::updateOrCreate(['name' => 'Maersk Line'], ['contact_person' => 'Tanvir Ahmed', 'phone' => '01711 909090', 'email' => 'bd.export@maersk.example']);
            ShippingLine::updateOrCreate(['name' => 'MSC Bangladesh'], ['contact_person' => 'Rumana Haque', 'phone' => '01819 202020']);
            $emirates = ShippingLine::updateOrCreate(['name' => 'Emirates SkyCargo'], ['contact_person' => 'Imran Kabir', 'phone' => '01713 303030']);
            $expo = Forwarder::updateOrCreate(['name' => 'Expo Freight Ltd.'], ['contact_person' => 'Saiful Islam', 'phone' => '01711 454545', 'address' => 'Agrabad, Chattogram']);
            Forwarder::updateOrCreate(['name' => 'Kuehne + Nagel Bangladesh'], ['contact_person' => 'Mehedi Hasan', 'phone' => '01819 676767']);

            $lcs = [];
            foreach ([
                ['0012-2611-0045', 'export', 'C-0011', null, 'Dutch-Bangla Bank, Motijheel', 'JPMorgan Chase, New York', 150000, 'USD', 5, -40, 55, 45, 'EXP-0012-26-01145', 'UD-MTA-2026-118', null, 'partially_shipped'],
                ['0012-2611-0052', 'export', 'C-0012', null, 'BRAC Bank, Gulshan', 'Commerzbank, Hamburg', 50000, 'EUR', 5, -12, 78, 60, 'EXP-0012-26-01162', 'UD-MTA-2026-124', null, 'open'],
                ['0012-2610-0031', 'export', 'C-0013', null, 'Dutch-Bangla Bank, Motijheel', 'MUFG Bank, Osaka', 25000, 'USD', 3, -70, 18, 8, 'EXP-0012-26-00988', 'UD-MTA-2026-097', null, 'shipped'],
                ['0012-2609-0018', 'export', 'C-0011', null, 'Dutch-Bangla Bank, Motijheel', 'JPMorgan Chase, New York', 92000, 'USD', 5, -110, -15, -25, 'EXP-0012-26-00741', 'UD-MTA-2026-061', null, 'closed'],
                ['IMP-2611-0007', 'import', null, 'S-0007', 'Dutch-Bangla Bank, Motijheel', 'Bank of China, Taizhou', 38500, 'USD', 0, -20, 70, 45, null, null, 'UP-MTA-2026-033', 'open'],
                ['IMP-2610-0004', 'import', null, 'S-0008', 'BRAC Bank, Gulshan', 'HSBC, Hong Kong', 21400, 'USD', 0, -55, 25, 10, null, null, 'UP-MTA-2026-027', 'shipped'],
            ] as [$number, $direction, $buyer, $supplier, $issuing, $advising, $value, $currency, $tolerance, $issued, $expires, $lastShip, $exp, $ud, $up, $status]) {
                $lcs[$number] = Lc::updateOrCreate(['number' => $number], [
                    'direction' => $direction,
                    'customer_id' => $buyer ? $buyers[$buyer]->id : null,
                    'supplier_id' => $supplier ? $suppliers[$supplier]->id : null,
                    'issuing_bank' => $issuing, 'advising_bank' => $advising,
                    'value' => $value, 'currency' => $currency, 'tolerance_percent' => $tolerance,
                    'issue_date' => today()->addDays($issued), 'expiry_date' => today()->addDays($expires), 'last_shipment_date' => today()->addDays($lastShip),
                    'exp_number' => $exp, 'ud_number' => $ud, 'up_number' => $up, 'status' => $status,
                    'notes' => $direction === 'export' ? 'Trims for the buyer\'s Spring 2027 programme: zippers, woven labels, buttons.' : 'Metal zippers and sliders for stock.',
                ]);
            }

            foreach ([
                ['SHP-0042', 'export', '0012-2611-0045', 'C-0011', null, 'sea', $maersk, 'BDCGP', 'USNYC', 'MAEU 240118733', 'MAEU1166554', null, 'COO-DCCI-2026-4471', 'Maersk Kampala 245W', 4, 29, 'booked', 185000, 42000, 0, [['MSKU 7712045-3', '40HC', 'ML-BD 0045521', 184, 6120]]],
                ['SHP-0041', 'export', '0012-2610-0031', 'C-0013', null, 'sea', $maersk, 'BDCGP', 'JPOSA', 'MAEU 240117902', 'MAEU1159022', null, 'COO-DCCI-2026-4388', 'Maersk Sentosa 112E', -10, 6, 'shipped', 92000, 18500, 0, [['LCL', 'LCL', null, 46, 1420]]],
                ['SHP-0040', 'export', '0012-2611-0052', 'C-0012', null, 'sea', $maersk, 'BDCGP', 'DEHAM', null, null, null, null, null, 14, 41, 'planned', 0, 0, 0, []],
                ['SHP-0039', 'export', '0012-2611-0045', 'C-0011', null, 'air', $emirates, 'BDDAC', 'USNYC', 'EK-BKG-55102', null, '176-4419 2208', 'COO-DCCI-2026-4301', 'EK 585', -18, -16, 'delivered', 236000, 15000, 0, []],
                ['SHP-0038', 'import', 'IMP-2610-0004', null, 'S-0008', 'sea', $maersk, 'CNNGB', 'BDCGP', 'MAEU 240116011', 'MAEU1150087', null, null, 'Maersk Penang 091S', -25, -3, 'arrived', 64000, 38000, 212000, [['TGHU 5522019-8', '20GP', 'HK-77120', 96, 4880]]],
            ] as [$number, $direction, $lc, $buyer, $supplier, $mode, $line, $pol, $pod, $booking, $bl, $awb, $coo, $vessel, $etd, $eta, $status, $freight, $clearing, $customs, $containers]) {
                $shipment = Shipment::updateOrCreate(['number' => $number], [
                    'direction' => $direction, 'lc_id' => $lcs[$lc]->id,
                    'customer_id' => $buyer ? $buyers[$buyer]->id : null, 'supplier_id' => $supplier ? $suppliers[$supplier]->id : null,
                    'mode' => $mode, 'shipping_line_id' => $line->id, 'forwarder_id' => $expo->id,
                    'port_of_loading_id' => $ports[$pol]->id, 'port_of_discharge_id' => $ports[$pod]->id,
                    'booking_number' => $booking, 'bl_number' => $bl, 'awb_number' => $awb, 'coo_number' => $coo, 'vessel' => $vessel,
                    'etd' => today()->addDays($etd), 'eta' => today()->addDays($eta),
                    'shipped_on' => in_array($status, ['shipped', 'arrived', 'delivered'], true) ? today()->addDays($etd) : null,
                    'arrived_on' => in_array($status, ['arrived', 'delivered'], true) ? today()->addDays($eta) : null,
                    'status' => $status, 'freight_cost' => $freight, 'clearing_cost' => $clearing, 'customs_cost' => $customs,
                ]);
                foreach ($containers as [$cn, $size, $seal, $cartons, $weight]) {
                    Container::updateOrCreate(['shipment_id' => $shipment->id, 'number' => $cn], ['size' => $size, 'seal_number' => $seal, 'cartons' => $cartons, 'gross_weight' => $weight]);
                }
            }
        });
    }
}
