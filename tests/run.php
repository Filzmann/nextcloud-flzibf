<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/Support/FrameworkStubs.php';

foreach (['*Test.php', '*/*Test.php'] as $pattern) {
    foreach (glob(__DIR__ . '/' . $pattern) ?: [] as $testFile) {
        require_once $testFile;
    }
}

\Flzibf\Tests\TestRunner::finish();
