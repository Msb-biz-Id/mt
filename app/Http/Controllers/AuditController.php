<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('audit.view'), 403);

        $query = ActivityLog::query()->with('user:id,name')->latest()->limit(200);
        if ($action = $request->string('action')->toString()) {
            $query->where('action', $action);
        }

        return Inertia::render('Audit/Index', [
            'logs' => $query->get(),
            'filters' => $request->only(['action']),
            'actions' => ActivityLog::query()->distinct()->pluck('action'),
        ]);
    }
}
