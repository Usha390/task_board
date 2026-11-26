<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'title',
        'description',
        'department_id',
        'created_by',
        'deadline',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    // Shob task Done hole Completed, noile Active
    public function refreshStatus(): void
    {
        $total = $this->tasks()->count();
        $open = $this->tasks()->where('status', '!=', Task::STATUS_DONE)->count();

        $status = ($total > 0 && $open === 0)
            ? self::STATUS_COMPLETED
            : self::STATUS_ACTIVE;

        if ($this->status !== $status) {
            $this->update(['status' => $status]);
        }
    }
}