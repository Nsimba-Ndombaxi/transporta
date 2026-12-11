<?php
require_once __DIR__ . '/sessao.php';
if (PHP_SAPI !== 'cli') {
    iniciarSessaoSegura();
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

function validarMotoristaAtivoAdministracao(PDO $pdo, mixed $valor): ?int
{
    if ($valor === null || $valor === false || $valor === '') {
        return null;
    }

    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        throw new InvalidArgumentException('Motorista inválido.');
    }

    $consulta = $pdo->prepare(
        'SELECT id FROM motoristas WHERE id = :id AND estado = :estado LIMIT 1'
    );
    $consulta->execute(['id' => $id, 'estado' => 'ativo']);
    if (!$consulta->fetchColumn()) {
        throw new InvalidArgumentException('Selecione um motorista ativo.');
    }

    return (int) $id;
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

function provisionarAdministradorInicial(PDO $pdo): void
{
    $nome = trim((string) ($_ENV['ADMIN_BOOTSTRAP_NAME'] ?? 'Administrador'));
    $email = mb_strtolower(trim((string) ($_ENV['ADMIN_BOOTSTRAP_EMAIL'] ?? '')), 'UTF-8');
    $senha = (string) ($_ENV['ADMIN_BOOTSTRAP_PASSWORD'] ?? '');

    if ($email === '' && $senha === '') {
        return;
    }

    if (
        $nome === ''
        || mb_strlen($nome, 'UTF-8') > 120
        || strlen($email) > 254
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($senha) < 12
        || strlen($senha) > 72
    ) {
        error_log('Configuração de provisionamento administrativo inválida.');
        return;
    }

    $administradores = (int) $pdo->query('SELECT COUNT(*) FROM administradores')->fetchColumn();
    $senhaHash = password_hash($senha, PASSWORD_DEFAULT);

    if ($administradores === 0) {
        $inserir = $pdo->prepare(
            'INSERT INTO administradores (nome, email, senha_hash)
             VALUES (:nome, :email, :senha_hash)'
        );
        $inserir->execute([
            'nome' => $nome,
            'email' => $email,
            'senha_hash' => $senhaHash,
        ]);
        return;
    }

    $buscarAdministradorPadrao = $pdo->prepare(
        'SELECT id, senha_hash FROM administradores WHERE email = :email LIMIT 1'
    );
    $buscarAdministradorPadrao->execute(['email' => 'admin@gmail.com']);
    $administradorPadrao = $buscarAdministradorPadrao->fetch(PDO::FETCH_ASSOC);

    if (
        !$administradorPadrao
        || !password_verify('12345678', (string) $administradorPadrao['senha_hash'])
    ) {
        return;
    }

    $conflitoEmail = $pdo->prepare(
        'SELECT id FROM administradores WHERE email = :email AND id <> :id LIMIT 1'
    );
    $conflitoEmail->execute([
        'email' => $email,
        'id' => (int) $administradorPadrao['id'],
    ]);
    if ($conflitoEmail->fetchColumn()) {
        error_log('O e-mail de provisionamento já pertence a outro administrador.');
        return;
    }

    $atualizar = $pdo->prepare(
        'UPDATE administradores
         SET nome = :nome, email = :email, senha_hash = :senha_hash
         WHERE id = :id'
    );
    $atualizar->execute([
        'nome' => $nome,
        'email' => $email,
        'senha_hash' => $senhaHash,
        'id' => (int) $administradorPadrao['id'],
    ]);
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
            INDEX idx_pedidos_cliente_criado (cliente_id, criado_em),
            CONSTRAINT fk_pedidos_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id)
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

    provisionarAdministradorInicial($pdo);
}

function exigirAdministrador(): void
{
    if (empty($_SESSION['administrador_id'])) {
        $_SESSION['erro_login'] = 'Inicie sessão como administrador.';
        header('Location: ./login.php');
        exit;
    }

    unset(
        $_SESSION['cliente_id'],
        $_SESSION['cliente_nome'],
        $_SESSION['motorista_id'],
        $_SESSION['motorista_nome'],
        $_SESSION['csrf_motorista']
    );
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

    if (hash_equals('12345678', $senha)) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['administrador_id'] = (int) $administrador['id'];
    $_SESSION['administrador_nome'] = $administrador['nome'];
    unset(
        $_SESSION['cliente_id'],
        $_SESSION['cliente_nome'],
        $_SESSION['motorista_id'],
        $_SESSION['motorista_nome'],
        $_SESSION['csrf_motorista'],
        $_SESSION['csrf_home'],
        $_SESSION['csrf_admin']
    );
    return true;
}
