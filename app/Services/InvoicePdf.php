<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class InvoicePdf
{
    public function render(array $data): string
    {
        $temporaryDirectory = storage_path('app/mpdf');
        File::ensureDirectoryExists($temporaryDirectory);
        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => $temporaryDirectory,
            'margin_left' => 10.6,
            'margin_right' => 10.6,
            'margin_top' => 8.5,
            'margin_bottom' => 14,
            'fontDir' => array_merge((new ConfigVariables)->getDefaults()['fontDir'], [resource_path('fonts')]),
            'fontdata' => (new FontVariables)->getDefaults()['fontdata'],
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        $html = view('invoices.order', $data)->render();
        // mPDF selects its bundled OpenType Bengali font for Bengali runs,
        // including conjunct substitution and vowel-mark positioning.
        $html = str_replace('Noto Sans Bengali', 'dejavusans', $html);
        $html = preg_replace('#\.bengali-text\s*\{[^}]*\}#s', '', $html);
        $html = str_replace('bengali-text', 'bengali-pdf', $html);
        $html = preg_replace('#<p class="party-name[^"]*">(.*?)</p>#s', '<p style="font-family:freeserif;font-weight:normal;font-size:12px;line-height:155%">$1</p>', $html);
        $html = preg_replace('#@font-face\s*\{[^}]*\}#s', '', $html);
        $html = preg_replace('#@page\s*\{[^}]*\}#s', '', $html);
        // mPDF expects percentage line heights rather than CSS unitless values.
        $html = preg_replace_callback('/line-height:\s*(1\.\d+)\s*;/', fn ($match) => 'line-height: '.((float) $match[1] * 100).'%;', $html);
        $html = str_replace('</style>', '
            .bengali-pdf { font-family: freeserif; font-weight: normal; }
            td { line-height: 155%; }
            .company-name { padding-top: 8px; padding-bottom: 4px; }
            .company-line { line-height: 160%; }
            .header { padding-bottom: 8px; }
            .invoice-title { padding-top: 8px; padding-bottom: 14px; }
            .invoice-parties td { line-height: 185%; }
            .invoice-number { padding-top: 2px; line-height: 155%; }
            .invoice-date { padding-top: 6px; line-height: 155%; }
            .party-label, .party-line { line-height: 155%; }
            </style>', $html);
        // The Bengali fallback has a smaller visual x-height than the Latin
        // face. Give Bengali paragraphs an explicit readable size.
        $html = preg_replace_callback('#<p([^>]*)>(.*?)</p>#s', function ($match) {
            if (! preg_match('/[\x{0980}-\x{09FF}]/u', strip_tags($match[2]))) {
                return $match[0];
            }
            return '<p'.$match[1].'><span style="font-family:freeserif;font-size:12px">'.$match[2].'</span></p>';
        }, $html);
        $html = preg_replace('#<div class="copyright">(.*?)</div>#s', '', $html);
        $html = str_replace('<div class="party-gap"></div>', '<br>', $html);
        $settings = $data['settings'];
        $copyright = ($settings['copyright'] ?? '') ?: ('Copyright © '.date('Y').' '.($settings['company_name'] ?? 'Store').'. All rights reserved.');
        $pdf->SetHTMLFooter('<div style="text-align:center;font-size:9px">'.e($copyright).'</div>');
        $pdf->SetTitle('Invoice '.(10000 + $data['order']->id));
        $pdf->WriteHTML($html);

        return $pdf->Output('', Destination::STRING_RETURN);
    }
}
