<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'pic_name', 'address', 'phone', 'email', 'purchase_request_no'];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
