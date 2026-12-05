<?php

namespace App\Services;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class DocumentService
{
    public function qr(string $token): string
    {
        $renderer = new ImageRenderer(new RendererStyle(240, 4), new SvgImageBackEnd());
        return 'data:image/svg+xml;base64,' . base64_encode((new Writer($renderer))->writeString($token));
    }

    public function ticketPdf(array $ticket): string
    {
        return $this->pdf(view('ticket_pdf', ['ticket' => $ticket,
            'qr' => $this->ticketQr($ticket)]), 'landscape', 'A5');
    }

    public function ticketQr(array $ticket): ?string
    {
        return $ticket['status'] === 'valid' ? $this->qr(TicketPass::encode($ticket['qr_token'])) : null;
    }

    public function pdf(string $html, string $orientation = 'portrait', string $paper = 'A4'): string
    {
        $pdf = new Dompdf();
        $pdf->setPaper($paper, $orientation);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();
        return $pdf->output();
    }

    public function xlsx(string $title, array $columns, array $rows): string
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr($title, 0, 31));
        foreach ([$columns, ...$rows] as $rowNumber => $row) {
            foreach (array_values($row) as $index => $value) {
                $sheet->setCellValueExplicit([$index + 1, $rowNumber + 1], $value ?? '',
                    is_int($value) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
        }
        $last = $sheet->getHighestColumn();
        $sheet->getStyle('A1:' . $last . '1')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1:' . $last . '1')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF123B72');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
        foreach ($sheet->getColumnIterator() as $column) {
            $sheet->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
        }
        ob_start();
        try {
            (new Xlsx($book))->save('php://output');
            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
            $book->disconnectWorksheets();
        }
    }
}
