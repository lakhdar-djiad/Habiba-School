<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleException extends Model
{
    use HasFactory;

    public const TYPE_EXTRA = 'extra';

    public const TYPE_CANCELLED = 'cancelled';

    public const TYPE_MOVED_OUT = 'moved_out';

    public const TYPE_MOVED_IN = 'moved_in';

    /** @var array<int, string> */
    public const TYPES = [
        self::TYPE_EXTRA,
        self::TYPE_CANCELLED,
        self::TYPE_MOVED_OUT,
        self::TYPE_MOVED_IN,
    ];

    protected $fillable = [
        'class_id',
        'date',
        'type',
        'linked_exception_id',
        'original_date',
        'start_time',
        'end_time',
        'room_id',
        'note',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'original_date' => 'date',
        ];
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class, 'class_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function linkedException(): BelongsTo
    {
        return $this->belongsTo(self::class, 'linked_exception_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isActiveAddition(): bool
    {
        return in_array($this->type, [self::TYPE_EXTRA, self::TYPE_MOVED_IN], true);
    }

    public function isInactiveOverride(): bool
    {
        return in_array($this->type, [self::TYPE_CANCELLED, self::TYPE_MOVED_OUT], true);
    }
}
