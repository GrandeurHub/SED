<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * "Rows per page" choice shared by the lists (10 by default, or 20, 50, 100).
 */
class PerPage
{
    /** @return array<int, int> */
    public static function options(): array
    {
        return config('sed.per_page_options');
    }

    public static function from(Request $request): int
    {
        $value = (int) $request->query('per_page');

        return in_array($value, self::options(), true) ? $value : (int) config('sed.per_page_default');
    }
}
