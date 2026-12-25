<?php

namespace App\Controllers;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Lets people take their own data with them. */
class Exports extends BaseController
{
    /** One row per prescription line. Opens in Excel, Google Sheets and so on. */
    public function csv()
    {
        $out = fopen('php://temp', 'w+b');
        fwrite($out, "\u{FEFF}"); // Tells Excel the file is UTF-8, so names like "Muñoz" survive.

        $write = static fn (array $row) => fputcsv($out, $row, ',', '"', '');
        $write([
            'Visit date', 'Clinic', 'Doctor', 'Lens type', 'Eye', 'Sphere', 'Cylinder', 'Axis', 'Add', 'Prism', 'Base',
            'PD', 'Base curve', 'Diameter', 'Lens brand', 'Next exam due', 'Eyewear', 'Notes',
        ]);

        foreach ($this->records()->all() as $r) {
            $eyewear = implode('; ', array_map(
                static fn (array $e): string => implode(', ', array_filter(
                    [$e['type'], $e['brand_model'], $e['purchase_date'], $e['shop'], $e['cost'] === null ? null : number_format($e['cost'], 2, '.', '')],
                    static fn ($v): bool => $v !== null,
                )),
                $r['eyewear'],
            ));

            // A visit without a prescription still gets one row.
            foreach ($r['prescriptions'] ?: [null] as $l) {
                $power = static fn (string $field): string => isset($l[$field]) ? sprintf('%.2f', $l[$field]) : '';
                $write([
                    $r['visit_date'], self::safe($r['clinic']), self::safe($r['doctor']), $l['lens_type'] ?? '', $l['eye'] ?? '',
                    $power('sphere'), $power('cylinder'), $l['axis'] ?? '', $power('add_power'), $power('prism'), $l['base'] ?? '',
                    $l['pd'] ?? '', $power('base_curve'), $power('diameter'), self::safe($l['brand'] ?? ''),
                    $r['next_exam_due'], self::safe($eyewear), self::safe($r['notes']),
                ]);
            }
        }

        rewind($out);

        return $this->file(stream_get_contents($out), 'text/csv; charset=utf-8', 'csv');
    }

    /** Full history, or a single visit with ?record=ID. */
    public function pdf()
    {
        $id = $this->request->getGet('record');

        if ($id !== null) {
            $record = is_string($id) && ctype_digit($id) ? $this->records()->find((int) $id) : null;

            if ($record === null) {
                return $this->notFound();
            }

            $records = [$record];
        } else {
            $records = $this->records()->all();
        }

        $options = new Options();
        $options->setIsRemoteEnabled(false); // The PDF maker never fetches anything from the internet.
        $options->setIsPhpEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setTempDir(WRITEPATH . 'cache');
        $options->setFontCache(WRITEPATH . 'cache');

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('pdf/history', ['records' => $records, 'user' => service('auth')->user()]));
        $pdf->setPaper('A4');
        $pdf->render();

        return $this->file($pdf->output(), 'application/pdf', 'pdf');
    }

    private function file(string $body, string $type, string $extension)
    {
        return $this->response
            ->setHeader('Content-Type', $type)
            ->setHeader('Content-Disposition', 'attachment; filename="iris-' . gmdate('Y-m-d') . '.' . $extension . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($body);
    }

    /**
     * Spreadsheets treat text starting with = + - or @ as a formula, which can
     * be abused. A leading apostrophe makes it plain text again.
     */
    private static function safe(?string $text): string
    {
        return $text !== null && preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'" . $text : (string) $text;
    }
}
