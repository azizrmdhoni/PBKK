<?php

// Used only by the demo integration tests.
declare(strict_types=1);

use App\Services\BookingService;
use App\Services\CheckInService;
use CodeIgniter\Boot;
use Config\Paths;

$root = dirname(__DIR__);
define('FCPATH', $root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);
define('ENVIRONMENT', 'development');

require $root . '/app/Config/Paths.php';
$paths = new Paths();
require $paths->systemDirectory . '/Boot.php';
Boot::bootConsole($paths);
date_default_timezone_set(config('App')->appTimezone);

if (!filter_var(env('tiketin.demo', false), FILTER_VALIDATE_BOOL)) {
    fwrite(STDERR, "This worker only runs against demo databases.\n");
    exit(1);
}
$db = db_connect();
try {
    switch ($argv[1] ?? '') {
        case 'reserve':
            $result = (new BookingService($db))->reserve((int) $argv[2], (int) $argv[3], (int) $argv[4],
                [['name' => 'Peserta Konkurensi', 'email' => 'concurrency@example.test']]);
            break;
        case 'check-in':
            $result = (new CheckInService($db))->admit((int) $argv[2], (int) $argv[3], $argv[4]);
            break;
        case 'expire':
            $result = (new BookingService($db))->expire();
            break;
        default:
            throw new InvalidArgumentException('Unknown test action.');
    }
    echo json_encode(['ok' => true, 'result' => $result], JSON_THROW_ON_ERROR);
} catch (DomainException $error) {
    echo json_encode(['ok' => false, 'reason' => $error->getMessage()], JSON_THROW_ON_ERROR);
}
