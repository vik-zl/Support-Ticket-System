<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Ticket extends Model
{
    public const STATUS_OPEN = 'open';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'reference',
        'submitter_name',
        'submitter_email',
        'subject',
        'description',
        'category_id',
        'priority_id',
        'assigned_staff_member_id',
        'status',
        'due_at',
        'started_at',
        'resolved_at',
        'closed_at',
        'reopened_at',
        'last_status_changed_at',
        'reopen_count',
    ];

    protected $appends = [
        'is_overdue',
        'status_label',
        'reopen_deadline',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
            'last_status_changed_at' => 'datetime',
            'reopen_count' => 'integer',
        ];
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_OPEN => 'Open',
            self::STATUS_IN_PROGRESS => 'In Progress',
            self::STATUS_RESOLVED => 'Resolved',
            self::STATUS_CLOSED => 'Closed',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(Priority::class);
    }

    public function assignedStaffMember(): BelongsTo
    {
        return $this->belongsTo(StaffMember::class, 'assigned_staff_member_id');
    }

    public function resolutionNotes(): HasMany
    {
        return $this->hasMany(ResolutionNote::class)->latest();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->latest();
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $nested) use ($search): void {
                    $nested
                        ->where('reference', 'like', '%' . $search . '%')
                        ->orWhere('subject', 'like', '%' . $search . '%')
                        ->orWhere('submitter_name', 'like', '%' . $search . '%')
                        ->orWhere('submitter_email', 'like', '%' . $search . '%');
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['category'] ?? null, fn (Builder $query, string $categoryId) => $query->where('category_id', $categoryId))
            ->when($filters['priority'] ?? null, fn (Builder $query, string $priorityId) => $query->where('priority_id', $priorityId))
            ->when(($filters['overdue'] ?? null) === '1', function (Builder $query): void {
                $query->where('status', '!=', self::STATUS_CLOSED)->where('due_at', '<', now());
            });
    }

    public function nextAllowedStatuses(): array
    {
        return match ($this->status) {
            self::STATUS_OPEN => [self::STATUS_IN_PROGRESS],
            self::STATUS_IN_PROGRESS => [self::STATUS_RESOLVED],
            self::STATUS_RESOLVED => [self::STATUS_CLOSED],
            self::STATUS_CLOSED => $this->canBeReopened() ? [self::STATUS_OPEN] : [],
            default => [],
        };
    }

    public function canTransitionTo(string $nextStatus): bool
    {
        return in_array($nextStatus, $this->nextAllowedStatuses(), true);
    }

    public function canBeReopened(): bool
    {
        if ($this->status !== self::STATUS_CLOSED || ! $this->closed_at) {
            return false;
        }

        if ($this->reopen_count >= 1) {
            return false;
        }

        return now()->lessThanOrEqualTo($this->closed_at->copy()->addHours(72));
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status !== self::STATUS_CLOSED
            && $this->due_at instanceof Carbon
            && $this->due_at->isPast();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusOptions()[$this->status] ?? Str::of($this->status)->replace('_', ' ')->title()->toString();
    }

    public function getReopenDeadlineAttribute(): ?Carbon
    {
        return $this->closed_at?->copy()->addHours(72);
    }

    public function addStatusHistory(
        ?string $fromStatus,
        string $toStatus,
        string $actorName,
        ?int $staffMemberId = null,
        ?string $actorEmail = null,
        ?string $note = null,
    ): void {
        $this->statusHistories()->create([
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'staff_member_id' => $staffMemberId,
            'actor_name' => $actorName,
            'actor_email' => $actorEmail,
            'note' => $note,
        ]);
    }
}
