<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bast extends Model
{
    protected $fillable = [
        'number', 'project_id', 'spk_id', 'contract_id', 'vendor_id', 'template_id', 'title',
        'welfare_period_start', 'welfare_period_end', 'handover_date', 'content_summary', 'content_snapshot',
        'status', 'issued_by', 'issued_at', 'signed_vendor_at', 'signed_msc_at', 'signed_vendor_path',
        'signed_msc_path', 'document_path', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'welfare_period_start' => 'date', 'welfare_period_end' => 'date', 'handover_date' => 'date',
            'content_summary' => 'array', 'content_snapshot' => 'array',
            'issued_at' => 'datetime', 'signed_vendor_at' => 'datetime', 'signed_msc_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function spk(): BelongsTo
    {
        return $this->belongsTo(Spk::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'template_id');
    }
}
