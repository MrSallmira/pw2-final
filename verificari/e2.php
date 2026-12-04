<?php

declare(strict_types=1);

// Clientul HTTP folosește biblioteca standard Python 3 și pornește PHP într-un director temporar.
$python = getenv('PYTHON') ?: (PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3');
$proces = proc_open([$python, __DIR__ . '/scenariu_e2.py', PHP_BINARY], [STDIN, STDOUT, STDERR], $pipes);
exit(is_resource($proces) ? proc_close($proces) : 1);
