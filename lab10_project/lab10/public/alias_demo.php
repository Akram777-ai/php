<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Exporters\CsvExporter as CsvOut;
use App\ValueObject\Report;

$exporter = new CsvOut();
$result = $exporter->export(new Report('Демо', ['A', 'B'], [[1, 2]]));
echo "Через псевдоним CsvOut получен формат: {$result->format}\n";
echo $result->content;
