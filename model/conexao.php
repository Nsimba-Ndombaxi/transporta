<?php
$raizProjeto = dirname(__DIR__);
require_once $raizProjeto . '/vendor/autoload.php';

if (is_file($raizProjeto . '/.env')) {
    Dotenv\Dotenv::createImmutable($raizProjeto)->safeLoad();
}

$host = $_ENV['DB_HOST'] ?? 'localhost';
$porta = filter_var(
    $_ENV['DB_PORT'] ?? '3306',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 65535]]
);
$nomeBanco = $_ENV['DB_NAME'] ?? 'transporta';
$utilizador = $_ENV['DB_USER'] ?? 'root';
$senhaBanco = $_ENV['DB_PASSWORD'] ?? '';

if ($porta === false) {
    throw new PDOException('Configuração da base de dados inválida.');
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$porta};dbname={$nomeBanco};charset=utf8mb4",
        $utilizador,
        $senhaBanco,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    error_log('Falha de ligação à base de dados: ' . $e->getMessage());
    throw new PDOException('Não foi possível ligar à base de dados.');
}
