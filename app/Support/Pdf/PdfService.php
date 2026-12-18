<?php

namespace App\Support\Pdf;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\Response;

/**
 * Renders Blade views to PDF with mPDF. Hind Siliguri is embedded so Bangla
 * conjuncts shape correctly (OTL on). Paper: A4 (portrait/landscape) or 80mm thermal.
 */
class PdfService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function make(string $view, array $data = [], bool $landscape = false, string $paper = 'A4'): Mpdf
    {
        $defaultFontDirs = (new ConfigVariables)->getDefaults()['fontDir'];
        $defaultFonts = (new FontVariables)->getDefaults()['fontdata'];

        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $format = $paper === 'thermal' ? [80, 297] : $paper.($landscape ? '-L' : '');

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'tempDir' => $tempDir,
            'fontDir' => array_merge($defaultFontDirs, [resource_path('fonts')]),
            'fontdata' => $defaultFonts + [
                'hindsiliguri' => [
                    'R' => 'HindSiliguri-Regular.ttf',
                    'B' => 'HindSiliguri-Bold.ttf',
                    'useOTL' => 0xFF,
                ],
            ],
            'default_font' => 'hindsiliguri',
            'margin_left' => $paper === 'thermal' ? 4 : 12,
            'margin_right' => $paper === 'thermal' ? 4 : 12,
            'margin_top' => $paper === 'thermal' ? 4 : 12,
            'margin_bottom' => $paper === 'thermal' ? 4 : 16,
            'autoScriptToLang' => true,
            'autoLangToFont' => false,
        ]);

        $mpdf->SetTitle((string) ($data['title'] ?? config('app.product_name')));
        $mpdf->SetCreator(config('app.product_name').' by '.config('app.vendor.name'));

        if ($paper !== 'thermal') {
            $mpdf->SetHTMLFooter(view('pdf.footer')->render());
        }

        $mpdf->WriteHTML(view($view, $data)->render());

        return $mpdf;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function download(string $view, array $data, string $filename, bool $landscape = false, string $paper = 'A4'): Response
    {
        return $this->response($view, $data, $filename, $landscape, $paper, 'attachment');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function inline(string $view, array $data, string $filename, bool $landscape = false, string $paper = 'A4'): Response
    {
        return $this->response($view, $data, $filename, $landscape, $paper, 'inline');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function response(string $view, array $data, string $filename, bool $landscape, string $paper, string $disposition): Response
    {
        $content = $this->make($view, $data, $landscape, $paper)->Output('', Destination::STRING_RETURN);

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
        ]);
    }
}
