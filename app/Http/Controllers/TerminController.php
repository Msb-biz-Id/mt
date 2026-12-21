<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ContractTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TerminController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('contract.manage'), 403);
        $data = $request->validate([
            'contract_id' => ['required', 'exists:contracts,id'],
            'sequence' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
        $contract = Contract::findOrFail($data['contract_id']);
        ContractTerm::create([
            'contract_id' => $contract->id,
            'sequence' => $data['sequence'],
            'name' => $data['name'],
            'percent' => $data['percent'],
            'amount' => round((float) $contract->total_value * (float) $data['percent'] / 100, 2),
        ]);

        return back()->with('success', 'Termin ditambahkan.');
    }
}
