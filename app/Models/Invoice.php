<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Models\Concerns\BelongsToDataset;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model dokumen invoice proyek.
 */
#[Fillable([
    'contract_id',
    'milestone_id',
    'payment_id',
    'invoice_number',
    'issue_date',
    'due_date',
    'amount',
    'status',
    'notes',
    'paid_at',
    'is_demo',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use BelongsToDataset, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'amount' => 'decimal:2',
            'status' => InvoiceStatus::class,
            'paid_at' => 'datetime',
            'is_demo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class)->withTrashed();
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class)->withTrashed();
    }

    /**
     * Status efektif: invoice terkirim yang lewat jatuh tempo dianggap Jatuh Tempo.
     */
    public function effectiveStatus(): InvoiceStatus
    {
        if (
            $this->status === InvoiceStatus::Terkirim
            && $this->due_date !== null
            && $this->due_date->lt(today())
        ) {
            return InvoiceStatus::JatuhTempo;
        }

        return $this->status;
    }
}
