<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Exceptions\ExportException;
use App\Exceptions\InvalidReportException;
use App\Exporters\{CsvExporter, JsonExporter};
use App\Services\ExportService;
use App\ValueObject\Report;

$service = new ExportService([new CsvExporter(), new JsonExporter()]);

$report = new Report(
    'Успеваемость группы ИС-31',
    ['ФИО', 'Курс', 'Балл'],
    [
        ['Алия Нур', 'PHP', 92],
        ['Данияр Серик', 'PHP', 85],
    ]
);

$format = $argv[1] ?? 'csv';

try {
    $result = $service->export($report, $format);
    echo "Формат: {$result->format}, размер: {$result->bytes} байт\n";
    echo $result->content . PHP_EOL;
} catch (InvalidReportException $e) {
    echo 'Проверьте данные отчёта: ' . $e->getMessage() . PHP_EOL;
} catch (ExportException $e) {
    error_log($e->__toString());
    echo 'Не удалось выполнить экспорт.' . PHP_EOL;
} finally {
    echo "Сценарий завершён.\n";
}
