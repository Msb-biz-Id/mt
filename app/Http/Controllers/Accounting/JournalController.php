<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounting;

use App\Exceptions\PeriodClosedException;
use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Services\JournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JournalController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('accounting.report.view') || $request->user()->can('accounting.journal.post'), 403);

        $query = JournalEntry::query()->with(['period:id,name,status', 'project:id,code,title'])->withCount('lines')->latest('date');

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        return Inertia::render('Accounting/Journals/Index', [
            'entries' => $query->paginate(20)->withQueryString(),
            'filters' => $request->only(['status']),
            'canPost' => $request->user()->can('accounting.journal.post'),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()->can('accounting.journal.post'), 403);

        return Inertia::render('Accounting/Journals/Create', [
            'accounts' => ChartOfAccount::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'type']),
        ]);
    }

    public function store(Request $request, JournalService $journals): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.journal.post'), 403);
        $data = $request->validate([
            'date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'project_id' => ['nullable', 'exists:projects,id'],
            'status' => ['required', Rule::in(['draft', 'posted'])],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.account_id' => ['required', 'exists:chart_of_accounts,id'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit' => ['nullable', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string', 'max:255'],
        ]);

        $accounts = ChartOfAccount::query()->whereIn('id', array_column($data['lines'], 'account_id'))->pluck('code', 'id');

        $lines = array_map(fn ($l) => [
            'account_code' => $accounts[$l['account_id']],
            'debit' => (float) ($l['debit'] ?? 0),
            'credit' => (float) ($l['credit'] ?? 0),
            'memo' => $l['memo'] ?? null,
        ], $data['lines']);

        try {
            $journals->create($data['date'], $data['description'], $lines, $data['project_id'] ?? null, null, null, $data['status'], $request->user()->id);
        } catch (PeriodClosedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('accounting.journals.index')->with('success', 'Jurnal disimpan.');
    }

    public function show(Request $request, JournalEntry $entry): Response
    {
        abort_unless($request->user()->can('accounting.report.view') || $request->user()->can('accounting.journal.post'), 403);
        $entry->load(['lines.account:id,code,name', 'period:id,name,status', 'project:id,code,title']);

        return Inertia::render('Accounting/Journals/Show', [
            'entry' => $entry,
            'canPost' => $request->user()->can('accounting.journal.post') && $entry->status !== 'posted',
        ]);
    }

    public function post(Request $request, JournalEntry $entry, JournalService $journals): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.journal.post'), 403);
        try {
            $journals->post($entry, $request->user()->id);
        } catch (PeriodClosedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Jurnal diposting.');
    }

    public function void(Request $request, JournalEntry $entry): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.journal.post'), 403);
        if ($entry->period?->isClosed()) {
            return back()->with('error', 'Periode sudah ditutup, jurnal tidak bisa di-void.');
        }
        if ($entry->status === 'void') {
            return back()->with('error', 'Jurnal sudah di-void.');
        }
        $entry->update(['status' => 'void']);

        return back()->with('success', 'Jurnal di-void.');
    }
}
