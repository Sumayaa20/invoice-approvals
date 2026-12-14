<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvoiceVersion extends Model
{
    // The possible statuses of a version
    public const DRAFT = 'draft';

    public const AWAITING_TEAM_LEAD = 'awaiting_team_lead';

    public const AWAITING_FINANCE = 'awaiting_finance';

    public const APPROVED = 'approved';

    public const RETURNED = 'returned';

    protected $fillable = [
        'invoice_id',
        'version_number',
        'supplier',
        'description',
        'quantity',
        'unit_price_sen',
        'total_sen',
        'status',
        'created_by',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'quantity' => 'integer',
            'unit_price_sen' => 'integer',
            'total_sen' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    // The history log for this exact version
    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class)->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }
}
