<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

use App\Config\Database;
use App\Repository\UserRepository;
use App\Security\PasswordHasher;

$email = $argv[1] ?? null;
$password = $argv[2] ?? null;

if ($email === null || $password === null) {
    fwrite(STDERR, "Usage: php bin/create-admin.php <email> <mot-de-passe>\n");
    exit(1);
}

$passwordHash = (new PasswordHasher())->hash($password);

$pdo = Database::connect();
(new UserRepository($pdo))->create($email, $passwordHash);

echo "Compte admin cree localement : {$email}\n\n";
echo "Pour la production (OVH), copie cette requete dans l'onglet SQL de phpMyAdmin :\n";
echo 'INSERT INTO users (email, password_hash) VALUES (' .
    $pdo->quote($email) . ', ' . $pdo->quote($passwordHash) . ");\n";
