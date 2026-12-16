<?php

namespace App\Models;

use App\Enums\FollowUpStatus;
use App\Enums\FollowUpTopic;
use App\Enums\FollowUpTriggerMode;
use App\Models\Concerns\BelongsToDataset;
use Database\Factories\FollowUpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model ini mewakili aktivitas follow-up/meeting klien.
 */
#[Fillable([
    'company_id',
    'project_id',
    'handled_by',
    'pic_id',
    'stage_no',
    'trigger_mode',
    'topic_type',
    'scheduled_at',
    'status',
    'summary_notes',
    'next_follow_up_at',
    'is_project_updated',
    'is_demo',
])]
class FollowUp extends Model
{
    /** @use HasFactory<FollowUpFactory> */
    use BelongsToDataset, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'trigger_mode' => FollowUpTriggerMode::class,
            'topic_type' => FollowUpTopic::class,
            'status' => FollowUpStatus::class,
            'scheduled_at' => 'datetime',
            'next_follow_up_at' => 'datetime',
            'is_project_updated' => 'boolean',
            'is_demo' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(CompanyPic::class, 'pic_id')->withTrashed();
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', FollowUpStatus::Pending->value);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->pending()->whereDate('scheduled_at', today());
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->pending()->whereDate('scheduled_at', '<', today());
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->pending()->whereDate('scheduled_at', '>', today());
    }

    public function scopeHistory(Builder $query): Builder
    {
        return $query->whereIn('status', [FollowUpStatus::Done->value, FollowUpStatus::Fail->value]);
    }
}
