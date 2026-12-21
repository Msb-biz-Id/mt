<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'outlet_id', 'procurement_type', 'title', 'client_id', 'agent_name', 'location',
        'city', 'province', 'scope_area', 'start_date', 'end_date', 'rab_total', 'hpp_total',
        'fee_percent', 'margin_percent', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'rab_total' => 'decimal:2',
            'hpp_total' => 'decimal:2',
            'fee_percent' => 'decimal:2',
            'margin_percent' => 'decimal:2',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function rabVersions(): HasMany
    {
        return $this->hasMany(RabVersion::class);
    }

    public function hppItems(): HasMany
    {
        return $this->hasMany(HppItem::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function budgetItems(): HasMany
    {
        return $this->hasMany(BudgetItem::class);
    }

    public function spks(): HasMany
    {
        return $this->hasMany(Spk::class);
    }

    public function basts(): HasMany
    {
        return $this->hasMany(Bast::class);
    }

    public function timelines(): HasMany
    {
        return $this->hasMany(Timeline::class);
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(Checklist::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(ProjectIssue::class);
    }

    public function vendorBills(): HasMany
    {
        return $this->hasMany(VendorBill::class);
    }

    public function scopeForUser($query, User $user)
    {
        if ($user->hasRole('customer')) {
            $query->where('client_id', $user->client_id ?? 0);
        } elseif ($user->hasRole('spv')) {
            $query->whereHas('users', fn ($q) => $q->where('users.id', $user->id));
        }

        return $query;
    }

    public function isBaru(): bool
    {
        return $this->procurement_type === 'baru';
    }

    public function isRenovasi(): bool
    {
        return $this->procurement_type === 'renovasi';
    }

    public function isPengadaan(): bool
    {
        return $this->procurement_type === 'pengadaan';
    }
}
