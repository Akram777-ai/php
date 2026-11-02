<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Contracts\ReportExporter;
use App\Exceptions\ExportException;
use App\Exceptions\InvalidReportException;
use App\Exporters\{AbstractExporter, CsvExporter, JsonExporter};
use App\Services\ExportService;
use App\ValueObject\{ExportResult, Report};

$passed = 0;
$total = 0;

function check(string $label, bool $condition): void
{
    global $passed, $total;
    $total++;
    if ($condition) {
        $passed++;
    }
    echo ($condition ? 'OK  ' : 'FAIL') . ": $label\n";
}

/** @param class-string<Throwable> $expected */
function expectException(callable $action, string $expected, string $label): ?Throwable
{
    try {
        $action();
        check($label . ' (исключение не выброшено)', false);
        return null;
    } catch (Throwable $e) {
        check($label . ' — ' . $e::class, $e instanceof $expected);
        return $e;
    }
}

$service = new ExportService([new CsvExporter(), new JsonExporter()]);
$good = new Report('Тест', ['ФИО', 'Балл'], [['Алия', 90], ['Данияр', 80]]);

// 1. Корректный CSV
$csv = $service->export($good, 'csv');
check('1. CSV: формат csv и есть заголовок', $csv->format === 'csv' && str_starts_with($csv->content, 'ФИО,Балл'));

// 2. Корректный JSON
$json = $service->export($good, 'json');
check('2. JSON: валидный документ', json_decode($json->content, true)['title'] === 'Тест');

// 3. Неверная ширина строки
expectException(
    fn() => $service->export(new Report('X', ['A', 'B'], [[1]]), 'csv'),
    InvalidReportException::class,
    '3. Строка короче числа колонок'
);

// 4. Пустой список колонок
expectException(
    fn() => $service->export(new Report('X', [], []), 'json'),
    InvalidReportException::class,
    '4. Нет колонок'
);

// 5. Неизвестный формат
expectException(fn() => $service->export($good, 'xml'), ExportException::class, '5. Формат xml не поддерживается');

// 6. JSON: битый UTF-8 -> ExportException с previous
$bad = new Report('Битый', ['A'], [["\xB1\x31"]]);
$e = expectException(fn() => $service->export($bad, 'json'), ExportException::class, '6. Невалидный UTF-8 в JSON');
check('6a. previous сохранён (JsonException)', $e?->getPrevious() instanceof JsonException);

// 7. CSV: более 1000 строк
$rows = array_fill(0, 1001, ['v']);
$e = expectException(
    fn() => $service->export(new Report('Много', ['A'], $rows), 'csv'),
    ExportException::class,
    '7. CSV длиннее 1000 строк'
);
check('7a. previous сохранён (LengthException)', $e?->getPrevious() instanceof LengthException);

// 8. Журнал экспортёра после успеха
$csvExporter = new CsvExporter();
$csvExporter->export($good);
check('8. logEntries() содержит запись', count($csvExporter->logEntries()) === 1);

// 9. finally при успехе и при ошибке
$finallyRuns = 0;
foreach ([$good, $bad] as $r) {
    try {
        $service->export($r, 'json');
    } catch (ExportException) {
    } finally {
        $finallyRuns++;
    }
}
check('9. finally выполнен в обоих сценариях', $finallyRuns === 2);

// 10. Абстрактный класс нельзя создать
expectException(fn() => new AbstractExporter(), Error::class, '10. new AbstractExporter()');

// 11. Подмена реализации через интерфейс
$stub = new class implements ReportExporter {
    public function format(): string
    {
        return 'stub';
    }

    public function export(Report $report): ExportResult
    {
        return new ExportResult('stub', 'ok', 2, new DateTimeImmutable());
    }
};
$custom = new ExportService([$stub]);
check('11. Сервис работает с чужой реализацией интерфейса', $custom->export($good, 'stub')->content === 'ok');

// 12. Trait во втором классе (ExportService)
check('12. Trait в ExportService: журнал не пуст', count($service->logEntries()) >= 1);

echo "\nИтого: $passed из $total\n";
exit($passed === $total ? 0 : 1);
