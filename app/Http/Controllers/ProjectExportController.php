<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Project;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProjectExportController extends Controller
{
    private function render(string $html, string $filename, bool $download): Response
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $pdf = $dompdf->output();

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$filename.'"',
        ]);
    }

    public function pdf(Request $request, Project $project): Response
    {
        abort_unless($request->user()->can('project.view'), 403);
        abort_if($request->user()->hasRole('customer') && $project->client_id !== $request->user()->client_id, 403);
        $project->load(['outlet', 'client', 'rabVersions.categories.items', 'hppItems', 'invoices', 'spks', 'basts']);

        $html = view('exports.project', ['project' => $project])->render();

        return $this->render($html, 'rab-'.$project->code.'.pdf', $request->boolean('download'));
    }

    public function outlet(Request $request, Outlet $outlet): Response
    {
        abort_unless($request->user()->can('outlet.view'), 403);
        abort_if($request->user()->hasRole('customer') && $outlet->client_id !== $request->user()->client_id, 403);
        $outlet->load(['client', 'projects' => fn ($q) => $q->withCount(['invoices', 'spks', 'basts'])]);

        $html = view('exports.outlet', ['outlet' => $outlet])->render();

        return $this->render($html, 'outlet-'.$outlet->code.'.pdf', $request->boolean('download'));
    }
}
