<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

use App\Config\Database;
use App\Migration\MigrationRunner;

$runner = new MigrationRunner(Database::connect(), __DIR__ . '/../migrations');
$applied = $runner->run();

if ($applied === []) {
    echo "Aucune migration en attente.\n";
    exit;
}

foreach ($applied as $version) {
    echo "Migration appliquée : {$version}\n";
}
