<?php
declare(strict_types=1);

namespace App\Exporters;

use App\ValueObject\Report;

final class CsvExporter extends AbstractExporter
{
    private const MAX_ROWS = 1000;

    public function format(): string
    {
        return 'csv';
    }

    protected function assertLimits(Report $report): void
    {
        if (count($report->rows) > self::MAX_ROWS) {
            throw new \LengthException('CSV поддерживает не более ' . self::MAX_ROWS . ' строк.');
        }
    }

    protected function render(Report $report): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new \RuntimeException('Не удалось открыть временный поток.');
        }

        try {
            fputcsv($handle, $report->columns, ',', '"', '');
            foreach ($report->rows as $row) {
                fputcsv($handle, $row, ',', '"', '');
            }
            rewind($handle);

            return (string) stream_get_contents($handle);
        } finally {
            fclose($handle);
        }
    }
}
