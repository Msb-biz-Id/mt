<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;

class ProjectCodeService
{
    public function next(string $prefix): string
    {
        $count = Project::query()->withTrashed()->where('code', 'like', $prefix.'-%')->count();

        return sprintf('%s-%03d', $prefix, $count + 1);
    }
}
