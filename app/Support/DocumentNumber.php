<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;

class DocumentNumber
{
    public static function next(string $branchId, string $docType): string
    {
        return DB::selectOne('SELECT fn_next_doc_no(?, ?) AS no', [$branchId, $docType])->no;
    }
}
