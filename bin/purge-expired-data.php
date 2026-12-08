<?php

declare(strict_types=1);

// Purge manuelle ou par tâche planifiée OVH ; le site la lance déjà seul une fois par jour.
require_once __DIR__ . '/../config/bootstrap.php';

use App\Config\Database;
use App\Privacy\DataRetention;

foreach ((new DataRetention(Database::connect()))->purgeExpired() as $category => $count) {
    echo "{$category} : {$count} supprimé(s)\n";
}
