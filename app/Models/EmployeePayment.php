<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePayment extends Model
{
    public const TYPE_PAYOUT = 'payout';
    public const TYPE_AVANS = 'avans';
    public const TYPE_JARIMA = 'jarima';

    public const TYPES = [
        self::TYPE_PAYOUT => 'Oylik olindi',
        self::TYPE_AVANS => 'Avans',
        self::TYPE_JARIMA => 'Jarima',
    ];

    public const CASH_TYPES = [
        self::TYPE_PAYOUT => 'Oylik olindi',
        self::TYPE_AVANS => 'Avans',
        self::TYPE_JARIMA => 'Jarima',
    ];

    protected $fillable = [
        'employee_id',
        'amount',
        'debt_delta',
        'type',
        'note',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'debt_delta' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
