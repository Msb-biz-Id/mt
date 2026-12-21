<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DocumentTemplate;
use Illuminate\Database\Seeder;

class DocumentTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $variables = [
            'spk_number', 'project_title', 'outlet_name', 'outlet_address', 'client_name', 'client_pic',
            'vendor_name', 'vendor_address', 'vendor_pic', 'vendor_phone', 'contract_value', 'scope_of_work',
            'rab_summary_table', 'term_summary_table', 'start_date', 'end_date', 'company_name',
            'company_address', 'signatory_msc_name', 'signatory_msc_title',
        ];

        $spkBody = <<<'HTML'
<div class="spk">
  <header style="text-align:center;margin-bottom:24px">
    <h2 style="margin:0">{{company_name}}</h2>
    <p style="margin:0;font-size:12px">{{company_address}}</p>
  </header>
  <h3 style="text-align:center;text-decoration:underline">SURAT PERINTAH KERJA</h3>
  <p style="text-align:center">Nomor: {{spk_number}}</p>
  <p>Yang bertanda tangan di bawah ini, PT Multiverse Superior Construction ("MSC") memberikan perintah kerja kepada:</p>
  <table width="100%">
    <tr><td width="25%">Nama Perusahaan</td><td>: {{vendor_name}}</td></tr>
    <tr><td>Alamat</td><td>: {{vendor_address}}</td></tr>
    <tr><td>PIC</td><td>: {{vendor_pic}} — {{vendor_phone}}</td></tr>
  </table>
  <p>Untuk melaksanakan pekerjaan pada proyek <strong>{{project_title}}</strong> di {{outlet_name}}, {{outlet_address}}, dengan rincian:</p>
  <p><strong>Lingkup Pekerjaan:</strong><br>{{scope_of_work}}</p>
  <div>{{rab_summary_table}}</div>
  <p><strong>Nilai Kontrak: Rp {{contract_value}}</strong></p>
  <div>{{term_summary_table}}</div>
  <table width="100%">
    <tr><td>Tanggal Mulai</td><td>: {{start_date}}</td></tr>
    <tr><td>Tanggal Selesai</td><td>: {{end_date}}</td></tr>
  </table>
  <table width="100%" style="margin-top:40px;text-align:center">
    <tr>
      <td>Pihak Pertama<br><br><br><br>{{signatory_msc_name}}<br>{{signatory_msc_title}}</td>
      <td>Pihak Kedua<br><br><br><br>{{vendor_pic}}<br>{{vendor_name}}</td>
    </tr>
  </table>
</div>
HTML;

        $bastBody = <<<'HTML'
<div class="bast">
  <header style="text-align:center;margin-bottom:24px">
    <h2 style="margin:0">{{company_name}}</h2>
    <p style="margin:0;font-size:12px">{{company_address}}</p>
  </header>
  <h3 style="text-align:center;text-decoration:underline">BERITA ACARA SERAH TERIMA PEKERJAAN</h3>
  <p style="text-align:center">Nomor: {{bast_number}}</p>
  <p>Pada hari ini, telah dilakukan serah terima pekerjaan <strong>{{project_title}}</strong> yang berlokasi di {{outlet_name}}, {{outlet_address}} antara:</p>
  <table width="100%">
    <tr><td width="25%">Pihak Pertama (MSC)</td><td>: {{company_name}} — {{signatory_msc_name}} ({{signatory_msc_title}})</td></tr>
    <tr><td>Pihak Kedua (Vendor)</td><td>: {{vendor_name}} — {{vendor_pic}}</td></tr>
    <tr><td>Klien</td><td>: {{client_name}} — {{client_pic}}</td></tr>
  </table>
  <p>Rincian pekerjaan yang diserahterimakan:</p>
  <div>{{rab_summary_table}}</div>
  <p><strong>Nilai Pekerjaan: Rp {{contract_value}}</strong></p>
  <table width="100%">
    <tr><td>Tanggal Serah Terima</td><td>: {{handover_date}}</td></tr>
    <tr><td>Masa Pemeliharaan</td><td>: {{welfare_period_start}} s/d {{welfare_period_end}}</td></tr>
  </table>
  <table width="100%" style="margin-top:40px;text-align:center">
    <tr>
      <td>Pihak Pertama<br><br><br><br>{{signatory_msc_name}}<br>{{signatory_msc_title}}</td>
      <td>Pihak Kedua<br><br><br><br>{{vendor_pic}}<br>{{vendor_name}}</td>
    </tr>
  </table>
</div>
HTML;

        $templates = [
            ['SPK-SUBKON', 'SPK Subkontraktor', 'spk', $spkBody, true],
            ['SPK-FABRIKASI', 'SPK Fabrikasi', 'spk', $spkBody, false],
            ['SPK-HPL', 'SPK HPL / Banner', 'spk', $spkBody, false],
            ['BAST-SERAH', 'BAST Serah Terima Pekerjaan', 'bast', $bastBody, true],
        ];

        foreach ($templates as [$code, $name, $kind, $body, $default]) {
            DocumentTemplate::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'kind' => $kind,
                    'procurement_type' => 'baru',
                    'body_html' => $body,
                    'variables' => $variables,
                    'paper' => 'a4',
                    'orientation' => 'portrait',
                    'is_default' => $default,
                    'is_active' => true,
                    'version' => 1,
                ],
            );
        }
    }
}
