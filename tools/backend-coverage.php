<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

$coverage = require __DIR__.'/../build/coverage.php';
$report = $coverage->getReport();
$total = $report->numberOfExecutableBranches();
$covered = $report->numberOfExecutedBranches();

printf("Backend C1: %d/%d branches%s\n", $covered, $total, $total === 0 ? ' (no measurable branches)' : '');
exit($covered === $total ? 0 : 1);
