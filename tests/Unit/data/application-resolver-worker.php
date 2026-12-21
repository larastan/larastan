<?php

declare(strict_types=1);

use Larastan\Larastan\ApplicationResolver;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

require __DIR__ . '/../../../vendor/autoload.php';

$_ENV['APP_BASE_PATH'] = $argv[1];
$app = ApplicationResolver::resolve();
echo 'MANIFEST:', json_encode(['manifest' => $app->getCachedServicesPath()], JSON_THROW_ON_ERROR), "\n";
flush();
if (trim((string) fgets(STDIN)) === 'SPAWN') {
    $input = new InputStream();
    $child = new Process([PHP_BINARY, '-d', 'opcache.enable_cli=0', __FILE__, $argv[1]]);
    $child->setInput($input);
    $child->start();
    if (! $child->waitUntil(static fn ($type, $output) => str_contains($output, 'MANIFEST:'))) {
        fwrite(STDERR, $child->getErrorOutput());
        exit(1);
    }
    echo 'CHILD:', trim(substr($child->getOutput(), 9)), "\n";
    flush();
    fgets(STDIN);
    $input->close();
    $child->wait();
}
