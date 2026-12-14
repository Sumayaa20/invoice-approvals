<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = ['reference', 'created_by'];

    // All versions of this invoice: v1, v2, v3...
    public function versions(): HasMany
    {
        return $this->hasMany(InvoiceVersion::class)->orderBy('version_number');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
