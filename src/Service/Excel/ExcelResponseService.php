<?php
declare(strict_types=1);

namespace App\Service\Excel;

use Cake\Http\CallbackStream;
use Cake\Http\Response;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class ExcelResponseService
{
    /** Transfer ownership of the workbook to this single-use response. */
    public function download(Response $response, Spreadsheet $book, string $filename): Response
    {
        if (!preg_match('/\A[a-zA-Z0-9_-]+\.xlsx\z/', $filename)) {
            $book->disconnectWorksheets();
            throw new InvalidArgumentException('Tên tệp Excel không hợp lệ.');
        }
        $body = new CallbackStream(static function () use ($book): void {
            try {
                $writer = new Xlsx($book);
                $writer->setPreCalculateFormulas(false);
                $writer->save('php://output');
            } finally {
                $book->disconnectWorksheets();
            }
        });

        return $response->withType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->withDownload($filename)
            ->withHeader('Cache-Control', 'private, no-store, max-age=0')
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withBody($body);
    }
}
