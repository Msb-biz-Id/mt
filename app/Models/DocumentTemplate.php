<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentTemplate extends Model
{
    protected $fillable = ['code', 'name', 'kind', 'procurement_type', 'body_html', 'variables', 'header_html', 'footer_html', 'paper', 'orientation', 'is_default', 'is_active', 'version', 'created_by'];

    protected function casts(): array
    {
        return ['variables' => 'array', 'is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    public function spks(): HasMany
    {
        return $this->hasMany(Spk::class, 'template_id');
    }

    public function basts(): HasMany
    {
        return $this->hasMany(Bast::class, 'template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
