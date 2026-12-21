<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectClosing extends Model
{
    protected $fillable = ['project_id', 'closed_by', 'closed_at', 'laba_rugi_final', 'total_ap', 'total_ar', 'cash_final', 'checklist_json', 'approved_by', 'notes'];

    protected function casts(): array
    {
        return ['closed_at' => 'datetime', 'laba_rugi_final' => 'decimal:2', 'total_ap' => 'decimal:2', 'total_ar' => 'decimal:2', 'cash_final' => 'decimal:2', 'checklist_json' => 'array'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
