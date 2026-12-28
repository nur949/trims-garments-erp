<?php

namespace App\Support;

use App\Models\Company;

/**
 * Which company the panel is working in. Every model with BelongsToCompany is
 * filtered by this id, so a person only ever reads and writes the companies
 * they were given.
 *
 * Outside a request (console, seeders, queued jobs, tests) nothing is scoped
 * until set() is called.
 */
class CompanyContext
{
    protected static ?int $forced = null;

    public static function set(?int $companyId): void
    {
        static::$forced = $companyId;
    }

    /** Run work for another company (setup, seeding, imports), then go back. */
    public static function runAs(int $companyId, callable $callback): mixed
    {
        $previous = static::$forced;
        static::$forced = $companyId;

        try {
            return $callback();
        } finally {
            static::$forced = $previous;
        }
    }

    /**
     * Company id to filter by. 0 means "signed in but no company", which
     * matches no rows, so a misconfigured account sees nothing rather than everything.
     */
    public static function id(): ?int
    {
        if (static::$forced !== null) {
            return static::$forced;
        }

        $user = auth()->user();
        if (! $user) {
            return null;
        }

        $allowed = $user->companyIds();
        $chosen = request()->hasSession() ? (int) session('company_id') : 0;

        if ($chosen && in_array($chosen, $allowed, true)) {
            return $chosen;
        }

        return $allowed[0] ?? 0;
    }

    public static function current(): ?Company
    {
        $id = self::id();
        if (! $id) {
            return null;
        }

        // money() asks for the currency on every row, so load the company once per request.
        $memo = request()->attributes;
        $key = 'company_context_'.$id;
        if (! $memo->has($key)) {
            $memo->set($key, Company::find($id));
        }

        return $memo->get($key);
    }

    public static function choose(int $companyId): void
    {
        session(['company_id' => $companyId]);
        session()->forget('admin_branch');
    }
}
