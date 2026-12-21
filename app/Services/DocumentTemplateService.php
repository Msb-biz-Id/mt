<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Bast;
use App\Models\Contract;
use App\Models\DocumentTemplate;
use App\Models\Project;
use App\Models\Spk;
use App\Models\Vendor;

class DocumentTemplateService
{
    /**
     * @return array<string, string>
     */
    public function buildVariables(Project $project, ?Vendor $vendor = null, ?Contract $contract = null, ?Spk $spk = null, ?Bast $bast = null): array
    {
        $project->loadMissing(['outlet', 'client']);
        $value = $contract?->total_value ?? $spk?->total_value ?? $project->rab_total ?? 0;
        $terms = $contract ? $contract->terms()->get() : collect();

        $termRows = $terms->map(fn ($t) => '<tr><td>'.($t->sequence ?? '').'</td><td>'.e($t->name)."</td><td align='right'>".e((string) $t->percent)."%</td><td align='right'>Rp ".number_format((float) $t->amount, 0, ',', '.').'</td></tr>')->implode('');

        $rabSummary = $this->rabSummary($project);

        return [
            'spk_number' => $spk?->number ?? '',
            'bast_number' => $bast?->number ?? '',
            'project_title' => $project->title,
            'outlet_name' => $project->outlet?->name ?? '',
            'outlet_address' => trim(($project->outlet?->address ?? '').' '.($project->outlet?->city ?? '')),
            'client_name' => $project->client?->name ?? '',
            'client_pic' => $project->client?->pic_name ?? '',
            'vendor_name' => $vendor?->name ?? '',
            'vendor_address' => $vendor?->address ?? '',
            'vendor_pic' => $vendor?->pic_name ?? '',
            'vendor_phone' => $vendor?->phone ?? '',
            'contract_value' => number_format((float) $value, 0, ',', '.'),
            'scope_of_work' => $spk?->scope_of_work ?: "Pelaksanaan pekerjaan {$project->title} sesuai RAB yang disetujui.",
            'rab_summary_table' => $rabSummary,
            'term_summary_table' => $termRows ? '<table width="100%" border="1" cellpadding="4" cellspacing="0"><tr><th>No</th><th>Termin</th><th>%</th><th>Nominal</th></tr>'.$termRows.'</table>' : '',
            'start_date' => $spk?->start_date?->toDateString() ?? ($project->start_date?->toDateString() ?? ''),
            'end_date' => $spk?->end_date?->toDateString() ?? ($project->end_date?->toDateString() ?? ''),
            'handover_date' => $bast?->handover_date?->toDateString() ?? '',
            'welfare_period_start' => $bast?->welfare_period_start?->toDateString() ?? '',
            'welfare_period_end' => $bast?->welfare_period_end?->toDateString() ?? '',
            'company_name' => 'PT. MULTIVERSE SUPERIOR CONSTRUCTION',
            'company_address' => 'Jl. Raya Deandles No.122, Kepoh, Panyuran, Kec. Palang, Tuban',
            'signatory_msc_name' => 'Direktur',
            'signatory_msc_title' => 'Direktur',
        ];
    }

    private function rabSummary(Project $project): string
    {
        $version = $project->rabVersions()->where('is_approved', true)->with('categories.items')->first();

        if ($version) {
            $rows = [];
            foreach ($version->categories as $cat) {
                $rows[] = "<tr><td colspan='2'><strong>".e($cat->code.'. '.$cat->name).'</strong></td></tr>';
                foreach ($cat->items as $item) {
                    $rows[] = '<tr><td>'.e($item->name)."</td><td align='right'>Rp ".number_format((float) $item->total_price, 0, ',', '.').'</td></tr>';
                }
            }

            return '<table width="100%" border="1" cellpadding="4" cellspacing="0">'.implode('', $rows).'</table>';
        }

        $hpp = $project->hppItems()->get();
        if ($hpp->isNotEmpty()) {
            $rows = $hpp->map(fn ($i) => '<tr><td>'.e($i->name)."</td><td align='right'>Rp ".number_format((float) $i->total_cost, 0, ',', '.').'</td></tr>')->implode('');

            return '<table width="100%" border="1" cellpadding="4" cellspacing="0">'.$rows.'</table>';
        }

        return '';
    }

    /**
     * @param  array<string, string>  $variables
     */
    public function render(DocumentTemplate $template, array $variables): string
    {
        $html = $template->body_html;
        foreach ($variables as $key => $value) {
            $html = str_replace('{{'.$key.'}}', (string) $value, $html);
        }

        return $html;
    }
}
