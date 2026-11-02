<?php
declare(strict_types=1);

namespace App\Contracts;

use App\ValueObject\ExportResult;
use App\ValueObject\Report;

interface ReportExporter
{
    public function format(): string;

    public function export(Report $report): ExportResult;
}
