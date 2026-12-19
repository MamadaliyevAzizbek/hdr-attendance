<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtraPaySession extends Model
{
    public const SETTLEMENT_OPEN = 'open';
    public const SETTLEMENT_PENDING = 'pending';
    public const SETTLEMENT_CASH = 'cash';
    public const SETTLEMENT_MONTHLY = 'monthly';

    protected $fillable = [
        'employee_id',
        'entry_time',
        'exit_time',
        'hourly_rate',
        'worked_minutes',
        'amount',
        'settlement',
        'settled_at',
    ];

    protected $casts = [
        'entry_time' => 'datetime',
        'exit_time' => 'datetime',
        'hourly_rate' => 'decimal:2',
        'amount' => 'decimal:2',
        'settled_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function isOpen(): bool
    {
        return $this->settlement === self::SETTLEMENT_OPEN && $this->exit_time === null;
    }

    public function isPending(): bool
    {
        return $this->settlement === self::SETTLEMENT_PENDING;
    }
};
