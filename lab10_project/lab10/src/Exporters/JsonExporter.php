<?php
declare(strict_types=1);

namespace App\Exporters;

use App\ValueObject\Report;

final class JsonExporter extends AbstractExporter
{
    public function format(): string
    {
        return 'json';
    }

    protected function assertLimits(Report $report): void
    {
        if (strlen($report->title) > 120) {
            throw new \LengthException('Название для JSON не длиннее 120 символов.');
        }
    }

    protected function render(Report $report): string
    {
        $items = [];
        foreach ($report->rows as $row) {
            $items[] = array_combine($report->columns, $row);
        }

        return json_encode(
            ['title' => $report->title, 'rows' => $items],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
        );
    }
}
