<?php

declare(strict_types=1);

$appRoot = dirname(__DIR__);

// Coverage-Wrapping (CI PHP 8.3): Anders als das Harness PhpTestRunner, das jede
// Testdatei einzeln unter phpcov ausfuehrt, laeuft dieser Runner in einem Prozess.
// Bei gesetzten Coverage-Umgebungsvariablen wird der Gesamtlauf einmalig unter phpcov
// neu ausgefuehrt und erzeugt so einen Clover-Bericht fuer lib/ (Schema wie im Harness).
if (getenv('FLZIBF_COV_WRAPPED') === false
    && trim((string)getenv('PHP_COVERAGE_COMMAND')) !== ''
    && trim((string)getenv('PHP_COVERAGE_OUTPUT_DIR')) !== ''
) {
    $covTool = trim((string)getenv('PHP_COVERAGE_COMMAND'));
    $covOut = rtrim(trim((string)getenv('PHP_COVERAGE_OUTPUT_DIR')), '/');
    if (!is_file($covTool) || !is_executable($covTool)) {
        fwrite(STDERR, "Coverage-Werkzeug ist nicht ausführbar: {$covTool}\n");
        exit(1);
    }
    if (!is_dir($covOut) && !mkdir($covOut, 0775, true) && !is_dir($covOut)) {
        fwrite(STDERR, "Coverage-Ausgabe konnte nicht angelegt werden: {$covOut}\n");
        exit(1);
    }
    $identifier = hash('sha256', __FILE__);
    $report = $covOut . '/' . $identifier . '.xml';
    $wrapper = $covOut . '/run-' . $identifier . '.php';
    if (file_put_contents($wrapper, "<?php\nputenv('FLZIBF_COV_WRAPPED=1');\nrequire " . var_export(__FILE__, true) . ";\n") === false) {
        fwrite(STDERR, "Coverage-Testwrapper konnte nicht angelegt werden: {$wrapper}\n");
        exit(1);
    }
    $command = implode(' ', array_map('escapeshellarg', [
        $covTool, 'execute', '--clover', $report, '--include', $appRoot . '/lib', '--add-uncovered', $wrapper,
    ]));
    passthru($command, $exitCode);
    exit($exitCode);
}

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/Support/FrameworkStubs.php';

foreach (['*Test.php', '*/*Test.php'] as $pattern) {
    foreach (glob(__DIR__ . '/' . $pattern) ?: [] as $testFile) {
        require_once $testFile;
    }
}

\Flzibf\Tests\TestRunner::finish();
