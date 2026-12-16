<?php

namespace App\Models;

use App\Enums\PaymentType;
use App\Enums\PaymentVerificationStatus;
use App\Models\Concerns\BelongsToDataset;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model ini mewakili pembayaran termin proyek.
 */
#[Fillable([
    'contract_id',
    'milestone_id',
    'payment_type',
    'amount',
    'proof_file_url',
    'verification_status',
    'paid_at',
    'is_demo',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use BelongsToDataset, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'payment_type' => PaymentType::class,
            'amount' => 'decimal:2',
            'verification_status' => PaymentVerificationStatus::class,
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
}
