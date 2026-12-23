<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found.');
}

require_once __DIR__ . '/../model/Don.php';

$expiredCount = Don::createWithDatabase()->expirePending();
echo $expiredCount . ' don(s) expire(s).' . PHP_EOL;
