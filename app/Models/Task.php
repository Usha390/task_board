<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    public const STATUS_TODO = 'todo';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_REVIEW = 'review';
    public const STATUS_DONE = 'done';

    public const PRIORITY_LOW = 'low';
    public const PRIORITY_MEDIUM = 'medium';
    public const PRIORITY_HIGH = 'high';

    protected $fillable = [
        'project_id',
        'title',
        'description',
        'assignee_id',
        'created_by',
        'priority',
        'deadline',
        'status',
        'submission_note',
        'submission_file',
        'submission_link',
        'submitted_at',
        'submitted_by',
        'feedback',
        'reviewed_at',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // Deadline ager tarikh ar task ekhono Done (approved) na
    public function isOverdue(): bool
    {
        return $this->status !== self::STATUS_DONE
            && $this->deadline->lt(today());
    }

    // Koyodin overdue (overdue na hole 0)
    public function daysOverdue(): int
    {
        return $this->isOverdue()
            ? (int) abs($this->deadline->diffInDays(today()))
            : 0;
    }

    // Database query te: Task::overdue()->get()
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_DONE)
            ->whereDate('deadline', '<', today());
    }
}