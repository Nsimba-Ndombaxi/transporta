<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function escaparAdministracao(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function valorPostAdministracao(string $campo): string
{
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) || is_numeric($valor) ? (string) $valor : '';
}

function colunaExisteAdministracao(PDO $pdo, string $tabela, string $coluna): bool
{
    $consulta = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tabela AND COLUMN_NAME = :coluna'
    );
    $consulta->execute(['tabela' => $tabela, 'coluna' => $coluna]);
    return (int) $consulta->fetchColumn() > 0;
}

function criarEstruturaAdministrativa(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS clientes (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nome_completo VARCHAR(120) NOT NULL,
            email VARCHAR(254) NOT NULL,
            telefone VARCHAR(16) NOT NULL,
            senha_hash VARCHAR(255) NOT NULL,
            criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_clientes_email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS pedidos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            cliente_id INT UNSIGNED NOT NULL,
            servico VARCHAR(20) NOT NULL,
            origem VARCHAR(255) NOT NULL,
            destino VARCHAR(255) NOT NULL,
            data_hora DATETIME NOT NULL,
            detalhes TEXT NOT NULL,
            latitude_cliente DECIMAL(10, 7) NULL,
            longitude_cliente DECIMAL(10, 7) NULL,
            gps_autorizado TINYINT(1) NOT NULL DEFAULT 0,
            estado VARCHAR(30) NOT NULL DEFAULT "pendente",
            latitude_motorista DECIMAL(10, 7) NULL,
            longitude_motorista DECIMAL(10, 7) NULL,
            motorista_partilha_localizacao TINYINT(1) NOT NULL DEFAULT 0,
            criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pedidos_cliente_criado (cliente_id, criado_em)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS administradores (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL,
            email VARCHAR(254) NOT NULL UNIQUE,
            senha_hash VARCHAR(255) NOT NULL,
            criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS motoristas (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL,
            email VARCHAR(254) NOT NULL UNIQUE,
            telefone VARCHAR(16) NOT NULL,
            senha_hash VARCHAR(255) NOT NULL,
            disponibilidade VARCHAR(20) NOT NULL DEFAULT "indisponivel",
            estado VARCHAR(20) NOT NULL DEFAULT "ativo",
            criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS viaturas (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            motorista_id INT UNSIGNED NULL,
            tipo VARCHAR(30) NOT NULL,
            matricula VARCHAR(30) NOT NULL,
            capacidade VARCHAR(120) NOT NULL,
            caracteristicas TEXT NULL,
            estado VARCHAR(20) NOT NULL DEFAULT "ativo",
            criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_viaturas_matricula (matricula),
            INDEX idx_viaturas_motorista (motorista_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    if (!colunaExisteAdministracao($pdo, 'clientes', 'bloqueado')) {
        $pdo->exec('ALTER TABLE clientes ADD COLUMN bloqueado TINYINT(1) NOT NULL DEFAULT 0');
    }

    if (!colunaExisteAdministracao($pdo, 'pedidos', 'motorista_id')) {
        $pdo->exec('ALTER TABLE pedidos ADD COLUMN motorista_id INT UNSIGNED NULL');
    }
    if (!colunaExisteAdministracao($pdo, 'pedidos', 'valor_estimado')) {
        $pdo->exec('ALTER TABLE pedidos ADD COLUMN valor_estimado DECIMAL(12,2) NULL');
    }
    if (!colunaExisteAdministracao($pdo, 'pedidos', 'aceite_em')) {
        $pdo->exec('ALTER TABLE pedidos ADD COLUMN aceite_em DATETIME NULL');
    }

    $senhaAdministrador = password_hash('12345678', PASSWORD_DEFAULT);
    $inserir = $pdo->prepare(
        'INSERT INTO administradores (nome, email, senha_hash)
         VALUES ("Administrador", "admin@gmail.com", :senha)
         ON DUPLICATE KEY UPDATE nome = VALUES(nome), senha_hash = VALUES(senha_hash)'
    );
    $inserir->execute(['senha' => $senhaAdministrador]);
}

function exigirAdministrador(): void
{
    if (empty($_SESSION['administrador_id'])) {
        $_SESSION['erro_login'] = 'Inicie sessão como administrador.';
        header('Location: ./login.php');
        exit;
    }
}

function tentarLoginAdministrador(PDO $pdo, string $email, string $senha): bool
{
    $consulta = $pdo->prepare(
        'SELECT id, nome, senha_hash FROM administradores WHERE email = :email LIMIT 1'
    );
    $consulta->execute(['email' => mb_strtolower(trim($email), 'UTF-8')]);
    $administrador = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$administrador || !password_verify($senha, (string) $administrador['senha_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['administrador_id'] = (int) $administrador['id'];
    $_SESSION['administrador_nome'] = $administrador['nome'];
    unset($_SESSION['cliente_id'], $_SESSION['cliente_nome']);
    return true;
}
