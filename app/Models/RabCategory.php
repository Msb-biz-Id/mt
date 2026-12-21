<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RabCategory extends Model
{
    protected $fillable = ['rab_version_id', 'code', 'name', 'sort'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(RabVersion::class, 'rab_version_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RabItem::class)->orderBy('sort');
    }
}
