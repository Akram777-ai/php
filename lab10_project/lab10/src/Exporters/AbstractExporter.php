<?php
declare(strict_types=1);

namespace App\Exporters;

use App\Contracts\ReportExporter;
use App\Exceptions\ExportException;
use App\Exceptions\InvalidReportException;
use App\Support\LogsActivity;
use App\ValueObject\ExportResult;
use App\ValueObject\Report;

abstract class AbstractExporter implements ReportExporter
{
    use LogsActivity;

    /** Шаблонный метод: порядок шагов одинаков для всех форматов. */
    final public function export(Report $report): ExportResult
    {
        $this->validate($report);

        try {
            $this->assertLimits($report);
            $content = $this->render($report);
            $this->log('Экспорт ' . $this->format() . ': ' . strlen($content) . ' байт');

            return new ExportResult(
                $this->format(),
                $content,
                strlen($content),
                new \DateTimeImmutable()
            );
        } catch (ExportException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new ExportException(
                'Ошибка экспорта: ' . $e->getMessage(),
                $this->format(),
                $e
            );
        }
    }

    protected function validate(Report $report): void
    {
        if ($report->columns === []) {
            throw new InvalidReportException('В отчёте нет колонок.');
        }
        $width = count($report->columns);
        foreach ($report->rows as $index => $row) {
            if (count($row) !== $width) {
                throw new InvalidReportException(
                    'Строка ' . ($index + 1) . ': число ячеек не совпадает с числом колонок.'
                );
            }
        }
    }

    abstract protected function assertLimits(Report $report): void;

    abstract protected function render(Report $report): string;
}
