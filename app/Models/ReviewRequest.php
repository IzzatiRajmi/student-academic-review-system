<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ReviewRequest extends Model
{
    public const PENDING = 'Pending';
    public const IN_PROGRESS = 'In Progress';
    public const APPROVED = 'Approved';
    public const REJECTED = 'Rejected';

    public const OPEN_STATUSES = [self::PENDING, self::IN_PROGRESS];
    public const IN_PROGRESS_TIMEOUT_MINUTES = 30;

    public const REASONS = [
        'Course Grade Re-check' => [
           'The grade is lower than expected based on my coursework and final exam performance',
            'Request confirmation that all assessment components were included in the grade',
            'Request a re-check of the final exam answer script for unmarked answers or totalling errors',
        ],
        'Incomplete or Missing Result' => [
           'No grade shown in the result slip for a registered course',
           'A registered course is missing from the result slip',
        ],
        'Academic Administrative Decision' => [
             'Course registration or withdrawal was rejected wrongly',
            'Application for deferment or exemption was rejected wrongly',
            'Academic status (e.g. probation) was recorded wrongly',
            'Credit transfer was not approved',
        ],
    ];

    public static function reasonsFor(?string $categoryName): array
    {
        return self::REASONS[$categoryName] ?? [];
    }

    protected $fillable = ['review_category_id', 'subject_code', 'justification'];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ReviewCategory::class, 'review_category_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::PENDING);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function isInProgress(): bool
    {
        return $this->status === self::IN_PROGRESS;
    }

    public function canBeProcessed(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function statusSlug(): string
    {
        return Str::slug($this->status);
    }

    public static function releaseStale(): void
    {
        static::where('status', self::IN_PROGRESS)
            ->where('updated_at', '<', now()->subMinutes(self::IN_PROGRESS_TIMEOUT_MINUTES))
            ->update(['status' => self::PENDING, 'updated_at' => now()]);
    }

    public static function stats(?int $userId = null): array
    {
        $counts = static::query()
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $stats = [
            'pending' => (int) ($counts[self::PENDING] ?? 0),
            'in_progress' => (int) ($counts[self::IN_PROGRESS] ?? 0),
            'approved' => (int) ($counts[self::APPROVED] ?? 0),
            'rejected' => (int) ($counts[self::REJECTED] ?? 0),
        ];

        return ['total' => array_sum($stats)] + $stats;
    }

    public function viewData(): array
    {
        return [
            'student_name' => $this->student->name,
            'subject_code' => $this->subject_code,
            'category' => $this->category?->name,
            'justification' => $this->justification,
            'submitted' => $this->created_at?->format('d/m/Y'),
            'status' => $this->statusSlug(),
            'decided' => $this->processed_at?->format('d/m/Y'),
            'comment' => $this->admin_remarks ?? '',
        ];
    }
}