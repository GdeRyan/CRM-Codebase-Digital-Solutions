<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Model ini menyimpan nomor urut dokumen per tipe dan periode.
 */
#[Fillable(['document_type', 'period', 'last_number'])]
class DocumentSequence extends Model
{
    protected function casts(): array
    {
        return [
            'last_number' => 'integer',
        ];
    }
}
