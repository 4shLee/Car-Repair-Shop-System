<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SequenceGenerator
{
    public function next(string $table, string $column, string $prefix, bool $includeYear = true): string
    {
        $base = $includeYear
            ? sprintf('%s-%s-', $prefix, now()->format('Y'))
            : sprintf('%s-', $prefix);

        $latest = DB::table($table)
            ->where($column, 'like', $base.'%')
            ->orderByDesc('id')
            ->value($column);

        $nextNumber = 1;
        if (is_string($latest) && str_starts_with($latest, $base)) {
            $suffix = (int) substr($latest, strlen($base));
            $nextNumber = $suffix + 1;
        }

        return $base.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
