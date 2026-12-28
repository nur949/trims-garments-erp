<?php

namespace App\Support;

/**
 * Grows the three hand-written sample rows of a template screen into a full
 * page: names come from realistic pools picked by column heading, numbers are
 * the originals scaled up or down with their format kept.
 */
class SampleRows
{
    protected const FACTORS = [1, .82, 1.14, .67, 1.31, .58, .93, 1.22, .74, 1.06];

    protected const POOLS = [
        'customer' => ['Ha-Meem Group', 'Square Fashions', 'DBL Group', 'Beximco Apparels', 'Envoy Textiles', 'Epyllion Group', 'Pacific Jeans', 'Snowtex Outerwear', 'Viyellatex', 'Fakir Fashion'],
        'supplier' => ['YKK Bangladesh', 'Coats Bangladesh', 'Avery Dennison BD', 'Rahman Button Works', 'Zhejiang Weixing Zipper', 'Paxar Bangladesh', 'Shanta Poly Packaging', 'Uniglory Elastic', 'A&E Thread', 'Nexus Interlining'],
        'product' => ['YKK #5 metal zipper, 18 cm', 'Woven main label 50 x 20', 'Coats Epic 120, black', 'Polyester button 18L', 'Poly bag 12 x 16, printed', 'Knitted elastic 25 mm', 'Fusible interlining 40 g', 'Hangtag, 350 gsm', 'Care label, satin', 'Carton 5 ply, 60 x 40'],
        'warehouse' => ['Ashulia godown', 'Uttara store room', 'CEPZ godown'],
        'category' => ['Zippers', 'Labels', 'Thread', 'Buttons', 'Packing', 'Elastic', 'Interlining', 'Hangtags'],
        'employee' => ['Kamal Hossain', 'Tanvir Hasan', 'Shamima Nasrin', 'Abdul Karim', 'Rafiqul Islam', 'Mizanur Rahman', 'Farhana Akter', 'Nusrat Jahan', 'Sohel Rana', 'Mahbub Alam'],
        'account' => ['Dutch-Bangla Bank', 'Cash in hand', 'BRAC Bank', 'bKash merchant', 'Nagad wallet'],
        'month' => ['Oct 2026', 'Sep 2026', 'Aug 2026', 'Jul 2026', 'Jun 2026', 'May 2026', 'Apr 2026', 'Mar 2026', 'Feb 2026', 'Jan 2026'],
        'status' => ['Completed', 'Open', 'Draft', 'Completed', 'Partly done', 'Completed', 'Waiting', 'Completed'],
    ];

    /**
     * @param  list<list<string>>  $rows
     * @param  list<string>  $headings
     * @return list<list<string>>
     */
    public static function expand(array $rows, array $headings, int $count): array
    {
        if (count($rows) >= $count || $rows === []) {
            return $rows;
        }

        $out = $rows;
        for ($i = count($rows); $i < $count; $i++) {
            $base = $rows[$i % count($rows)];
            $row = [];
            foreach ($base as $c => $cell) {
                $row[] = self::cell((string) $cell, $headings[$c] ?? '', $i, $c === 0);
            }
            $out[] = $row;
        }

        return $out;
    }

    protected static function cell(string $value, string $heading, int $i, bool $first): string
    {
        $h = strtolower($heading);
        if ($value === '') {
            return '';
        }

        $pool = match (true) {
            str_contains($h, 'customer') || str_contains($h, 'buyer') => 'customer',
            str_contains($h, 'supplier') => 'supplier',
            str_contains($h, 'product') => 'product',
            str_contains($h, 'warehouse') || $h === 'from' || $h === 'to' => 'warehouse',
            str_contains($h, 'category') => 'category',
            str_contains($h, 'employee') || str_contains($h, 'salesperson') || str_contains($h, 'requested') => 'employee',
            in_array($h, ['account', 'paid from', 'received in'], true) => 'account',
            in_array($h, ['month', 'year'], true) => 'month',
            in_array($h, ['status'], true) => 'status',
            default => null,
        };
        if ($pool) {
            $list = self::POOLS[$pool];

            return $list[$i % count($list)];
        }

        // Dates walk back a few days per row.
        if (preg_match('/^(\d{2}) (\w{3}) (\d{4})$/', $value)) {
            return date('d M Y', strtotime($value.' -'.($i * 2).' days'));
        }
        // Document numbers count down: INV-26-00118, 00117...
        if ($first && preg_match('/^([A-Z]+-\d{2}-)(\d+)$/', $value, $m)) {
            return $m[1].str_pad((string) max(1, (int) $m[2] - $i), strlen($m[2]), '0', STR_PAD_LEFT);
        }
        if ($first && preg_match('/^([A-Z]+-)(\d+)$/', $value, $m)) {
            return $m[1].str_pad((string) max(1, (int) $m[2] - $i), strlen($m[2]), '0', STR_PAD_LEFT);
        }

        return self::number($value, self::FACTORS[$i % count(self::FACTORS)]) ?? $value;
    }

    /** Plain amount ("1,234.50", "-120.00") as a float; null for text, units or currencies. */
    public static function amount(string $value): ?float
    {
        return preg_match('/^-?[\d,]+(\.\d+)?$/', trim($value)) ? (float) str_replace(',', '', $value) : null;
    }

    /** "486,750.00" x 0.82, keeping prefix (USD), suffix (pcs) and decimals; null when not a number. */
    protected static function number(string $value, float $factor): ?string
    {
        if (! preg_match('/^((?:USD|EUR|Tk) )?(-?)([\d,]+)(\.\d+)?( .+)?$/', $value, $m)) {
            return null;
        }
        $decimals = isset($m[4]) && $m[4] !== '' ? strlen($m[4]) - 1 : 0;
        $number = (float) str_replace(',', '', $m[3].($m[4] ?? ''));
        if ($number == 0.0) {
            return $value;
        }
        $scaled = $number * $factor;
        // Small whole numbers (counts, days, ratings) stay small and whole.
        $formatted = $decimals === 0 && $number < 50 ? (string) max(1, (int) round($scaled)) : number_format($scaled, $decimals);

        return ($m[1] ?? '').($m[2] ?? '').$formatted.($m[5] ?? '');
    }
}
