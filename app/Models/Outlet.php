<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Outlet extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'name', 'legal_name', 'brand', 'address', 'city', 'district', 'province',
        'postal_code', 'latitude', 'longitude', 'phone', 'email', 'manager_name', 'pic_name',
        'outlet_type', 'status', 'opened_at', 'closed_at', 'notes', 'photo_path', 'client_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'date',
            'closed_at' => 'date',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function scopeForUser($query, User $user)
    {
        if ($user->hasRole('customer')) {
            $query->where('client_id', $user->client_id ?? 0);
        }

        return $query;
    }
}
