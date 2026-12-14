#!/usr/bin/env php
<?php

declare(strict_types=1);

$backendDir = dirname(__DIR__);
$cloverPath = $argv[1] ?? ($backendDir . '/coverage.xml');

if (extension_loaded('pcov') || extension_loaded('xdebug')) {
    $cmd = sprintf(
        'php -d pcov.enabled=1 %s -c %s --coverage-clover %s',
        escapeshellarg($backendDir . '/vendor/bin/phpunit'),
        escapeshellarg($backendDir . '/phpunit.xml'),
        escapeshellarg($cloverPath)
    );
    passthru($cmd, $exitCode);
    exit($exitCode);
}

if (PHP_SAPI !== 'phpdbg') {
    fwrite(STDERR, "Error: ejecuta con 'phpdbg -qrr bin/run-coverage.php' o habilita pcov/xdebug.\n");
    exit(1);
}

require $backendDir . '/vendor/autoload.php';

$appDir = realpath($backendDir . '/app');
$appFiles = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appDir));
foreach ($it as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $real = $file->getRealPath();
        if ($real !== false) {
            $appFiles[] = $real;
            require_once $real;
        }
    }
}
sort($appFiles);

$preExecutable = phpdbg_get_executable(['files' => $appFiles]);
phpdbg_start_oplog();

$app = new PHPUnit\TextUI\Application();
$exitCode = $app->run(['phpunit', '-c', $backendDir . '/phpunit.xml']);

$oplog = phpdbg_end_oplog();
$postExecutable = phpdbg_get_executable(['files' => $appFiles]);

$totalStatements = 0;
$coveredStatements = 0;
$fileMetrics = [];

foreach ($appFiles as $file) {
    $execMap = ($postExecutable[$file] ?? []) + ($preExecutable[$file] ?? []);
    $execLines = array_keys($execMap);
    $stmts = count($execLines);
    if ($stmts === 0) {
        continue;
    }
    $executedLines = array_keys($oplog[$file] ?? []);
    $covered = count(array_intersect($execLines, $executedLines));
    $totalStatements += $stmts;
    $coveredStatements += $covered;
    $fileMetrics[$file] = [$covered, $stmts];
}

$pct = $totalStatements > 0 ? ($coveredStatements / $totalStatements) * 100.0 : 0.0;
fwrite(STDOUT, sprintf("\nLine Coverage (phpdbg oplog): %.2f%% (%d / %d statements across %d files)\n", $pct, $coveredStatements, $totalStatements, count($fileMetrics)));
foreach ($fileMetrics as $file => [$cov, $tot]) {
    $short = basename(dirname($file)) . '/' . basename($file);
    fwrite(STDOUT, sprintf("  %-42s %3d / %3d (%5.1f%%)\n", $short, $cov, $tot, ($cov / $tot) * 100.0));
}

$ts = time();
$xml = new DOMDocument('1.0', 'UTF-8');
$xml->formatOutput = true;
$coverage = $xml->createElement('coverage');
$coverage->setAttribute('generated', (string) $ts);
$project = $xml->createElement('project');
$project->setAttribute('timestamp', (string) $ts);
$metrics = $xml->createElement('metrics');
$metrics->setAttribute('files', (string) count($fileMetrics));
$metrics->setAttribute('statements', (string) $totalStatements);
$metrics->setAttribute('coveredstatements', (string) $coveredStatements);
$project->appendChild($metrics);
$coverage->appendChild($project);
$xml->appendChild($coverage);

$dir = dirname($cloverPath);
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}
$xml->save($cloverPath);

exit($exitCode);
