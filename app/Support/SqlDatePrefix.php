<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class SqlDatePrefix
{
    // Only pass application-defined column names to this helper.
    public static function of(string $column, int $length): string
    {
        $value = DB::connection()->getDriverName() === 'pgsql'
            ? "CAST($column AS TEXT)"
            : $column;

        return "substr($value, 1, $length)";
    }
}
