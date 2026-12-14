<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Decision extends Model
{
    public const SUBMITTED = 'submitted';

    public const TEAM_LEAD_APPROVED = 'team_lead_approved';

    public const FINANCE_APPROVED = 'finance_approved';

    public const RETURNED = 'returned';

    // Decisions are never edited, so there is no updated_at column
    public const UPDATED_AT = null;

    protected $fillable = ['invoice_version_id', 'user_id', 'action', 'reason'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(InvoiceVersion::class, 'invoice_version_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
