<?php

require_once __DIR__ . '/admin.php';

function criarEstruturaMotorista(PDO $pdo): void
{
    criarEstruturaAdministrativa($pdo);

    foreach ([
        'origem_latitude' => 'DECIMAL(10, 7) NULL',
        'origem_longitude' => 'DECIMAL(10, 7) NULL',
        'destino_latitude' => 'DECIMAL(10, 7) NULL',
        'destino_longitude' => 'DECIMAL(10, 7) NULL',
        'rota_geojson' => 'MEDIUMTEXT NULL',
    ] as $coluna => $definicao) {
        if (!colunaExisteAdministracao($pdo, 'pedidos', $coluna)) {
            $pdo->exec("ALTER TABLE pedidos ADD COLUMN {$coluna} {$definicao}");
        }
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS ofertas_pedidos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            pedido_id INT UNSIGNED NOT NULL,
            motorista_id INT UNSIGNED NOT NULL,
            estado VARCHAR(20) NOT NULL DEFAULT "pendente",
            expira_em DATETIME NOT NULL,
            criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            resposta_em DATETIME NULL,
            UNIQUE KEY uq_ofertas_pedido_motorista (pedido_id, motorista_id),
            INDEX idx_ofertas_estado_expiracao (estado, expira_em),
            INDEX idx_ofertas_motorista_estado (motorista_id, estado),
            CONSTRAINT fk_ofertas_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
            CONSTRAINT fk_ofertas_motorista FOREIGN KEY (motorista_id) REFERENCES motoristas(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS historico_pedidos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            pedido_id INT UNSIGNED NOT NULL,
            motorista_id INT UNSIGNED NULL,
            estado_anterior VARCHAR(30) NOT NULL,
            estado_novo VARCHAR(30) NOT NULL,
            criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_historico_pedido_data (pedido_id, criado_em),
            INDEX idx_historico_motorista_data (motorista_id, criado_em),
            CONSTRAINT fk_historico_pedido FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
            CONSTRAINT fk_historico_motorista FOREIGN KEY (motorista_id) REFERENCES motoristas(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

function tentarLoginMotorista(PDO $pdo, string $email, string $senha): bool
{
    $consulta = $pdo->prepare(
        'SELECT id, nome, senha_hash
         FROM motoristas
         WHERE email = :email AND estado = :estado
         LIMIT 1'
    );
    $consulta->execute([
        'email' => mb_strtolower(trim($email), 'UTF-8'),
        'estado' => 'ativo',
    ]);
    $motorista = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$motorista || !password_verify($senha, (string) $motorista['senha_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['motorista_id'] = (int) $motorista['id'];
    $_SESSION['motorista_nome'] = (string) $motorista['nome'];
    $_SESSION['csrf_motorista'] = bin2hex(random_bytes(32));
    unset(
        $_SESSION['administrador_id'],
        $_SESSION['administrador_nome'],
        $_SESSION['cliente_id'],
        $_SESSION['cliente_nome'],
        $_SESSION['csrf_admin'],
        $_SESSION['csrf_home']
    );

    return true;
}

function inteiroPostMotorista(string $campo): ?int
{
    $valor = $_POST[$campo] ?? null;
    if (!is_string($valor) && !is_int($valor)) {
        return null;
    }

    $inteiro = filter_var(
        $valor,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    return $inteiro === false ? null : (int) $inteiro;
}

function obterMotoristaSessao(PDO $pdo): ?array
{
    $motoristaId = filter_var(
        $_SESSION['motorista_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($motoristaId === false) {
        return null;
    }

    $consulta = $pdo->prepare(
        'SELECT id, nome, telefone, disponibilidade, estado
         FROM motoristas
         WHERE id = :id
         LIMIT 1'
    );
    $consulta->execute(['id' => $motoristaId]);
    $motorista = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$motorista || $motorista['estado'] !== 'ativo') {
        unset($_SESSION['motorista_id'], $_SESSION['motorista_nome'], $_SESSION['csrf_motorista']);
        session_regenerate_id(true);
        return null;
    }

    $_SESSION['motorista_nome'] = (string) $motorista['nome'];
    return $motorista;
}

function detalhesDoPedidoMotorista(string $detalhes): array
{
    $dados = json_decode($detalhes, true);
    return is_array($dados) ? $dados : [];
}

function validarGeometriaRotaMotorista(string $rota): ?array
{
    if ($rota === '' || strlen($rota) > 500000) {
        return null;
    }

    try {
        $geometria = json_decode($rota, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $erro) {
        return null;
    }

    if (
        !is_array($geometria)
        || ($geometria['type'] ?? null) !== 'LineString'
        || !is_array($geometria['coordinates'] ?? null)
        || count($geometria['coordinates']) < 2
        || count($geometria['coordinates']) > 20000
    ) {
        return null;
    }

    $coordenadasValidadas = [];
    foreach ($geometria['coordinates'] as $coordenada) {
        if (
            !is_array($coordenada)
            || count($coordenada) !== 2
            || !isset($coordenada[0], $coordenada[1])
            || !is_numeric($coordenada[0])
            || !is_numeric($coordenada[1])
        ) {
            return null;
        }

        $longitude = (float) $coordenada[0];
        $latitude = (float) $coordenada[1];
        if (
            !is_finite($longitude)
            || !is_finite($latitude)
            || $longitude < -180
            || $longitude > 180
            || $latitude < -90
            || $latitude > 90
        ) {
            return null;
        }

        $coordenadasValidadas[] = [$longitude, $latitude];
    }

    return [
        'type' => 'LineString',
        'coordinates' => $coordenadasValidadas,
    ];
}

function assinaturaPainelMotorista(string $disponibilidade, array $viagens, array $ofertas): string
{
    $estadoPainel = [
        'disponibilidade' => $disponibilidade,
        'viagens' => array_map(
            static fn(array $viagem): array => [(int) $viagem['id'], (string) $viagem['estado']],
            $viagens
        ),
        'ofertas' => array_map(
            static fn(array $oferta): array => [(int) $oferta['oferta_id'], (string) $oferta['estado_oferta']],
            $ofertas
        ),
    ];

    return hash('sha256', json_encode($estadoPainel, JSON_THROW_ON_ERROR));
}

function registarAlteracaoEstadoPedido(
    PDO $pdo,
    int $pedidoId,
    ?int $motoristaId,
    string $estadoAnterior,
    string $estadoNovo
): void {
    if ($estadoAnterior === $estadoNovo) {
        return;
    }

    $inserir = $pdo->prepare(
        'INSERT INTO historico_pedidos
            (pedido_id, motorista_id, estado_anterior, estado_novo)
         VALUES
            (:pedido_id, :motorista_id, :estado_anterior, :estado_novo)'
    );
    $inserir->bindValue(':pedido_id', $pedidoId, PDO::PARAM_INT);
    $inserir->bindValue(
        ':motorista_id',
        $motoristaId,
        $motoristaId === null ? PDO::PARAM_NULL : PDO::PARAM_INT
    );
    $inserir->bindValue(':estado_anterior', $estadoAnterior, PDO::PARAM_STR);
    $inserir->bindValue(':estado_novo', $estadoNovo, PDO::PARAM_STR);
    $inserir->execute();
}

function capacidadeViaturaCompativel(string $servico, string $capacidade, array $detalhes): bool
{
    if ($servico !== 'autocarro') {
        return true;
    }

    $passageirosInformados = $detalhes['passageiros'] ?? null;
    if (!is_string($passageirosInformados) && !is_int($passageirosInformados)) {
        return false;
    }
    $passageiros = filter_var(
        $passageirosInformados,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($passageiros === false) {
        return false;
    }

    return preg_match('/(\d+)\s*(?:passageiros|lugares|pessoas)\b/iu', $capacidade, $correspondencia)
        && (int) $correspondencia[1] >= $passageiros;
}

function motoristaTemViaturaCompativel(PDO $pdo, int $motoristaId, array $pedido): bool
{
    $consulta = $pdo->prepare(
        'SELECT capacidade
         FROM viaturas
         WHERE motorista_id = :motorista_id
           AND tipo = :tipo
           AND estado = :estado
         ORDER BY id'
    );
    $consulta->execute([
        'motorista_id' => $motoristaId,
        'tipo' => $pedido['servico'],
        'estado' => 'ativo',
    ]);

    $detalhes = detalhesDoPedidoMotorista((string) $pedido['detalhes']);
    foreach ($consulta->fetchAll(PDO::FETCH_COLUMN) as $capacidade) {
        if (capacidadeViaturaCompativel(
            (string) $pedido['servico'],
            (string) $capacidade,
            $detalhes
        )) {
            return true;
        }
    }

    return false;
}

function obterProximoMotoristaElegivel(PDO $pdo, array $pedido): ?int
{
    $consulta = $pdo->prepare(
        'SELECT m.id, v.capacidade
         FROM motoristas m
         INNER JOIN viaturas v ON v.motorista_id = m.id
         WHERE m.estado = :motorista_ativo
           AND m.disponibilidade = :disponibilidade
           AND v.estado = :viatura_ativa
           AND v.tipo = :tipo
           AND NOT EXISTS (
               SELECT 1
               FROM ofertas_pedidos o
               WHERE o.pedido_id = :pedido_id
                 AND o.motorista_id = m.id
           )
           AND NOT EXISTS (
               SELECT 1
               FROM pedidos p_ativo
               WHERE p_ativo.motorista_id = m.id
                 AND p_ativo.estado IN ("aceite", "a_caminho", "no_local", "em_curso")
           )
         ORDER BY m.id, v.id'
    );
    $consulta->execute([
        'motorista_ativo' => 'ativo',
        'disponibilidade' => 'disponivel',
        'viatura_ativa' => 'ativo',
        'tipo' => $pedido['servico'],
        'pedido_id' => (int) $pedido['id'],
    ]);

    foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $linha) {
        if (capacidadeViaturaCompativel(
            (string) $pedido['servico'],
            (string) $linha['capacidade'],
            detalhesDoPedidoMotorista((string) $pedido['detalhes'])
        )) {
            return (int) $linha['id'];
        }
    }

    return null;
}

function criarProximaOfertaNaTransacao(PDO $pdo, int $pedidoId): bool
{
    $consultaPedido = $pdo->prepare(
        'SELECT id, servico, estado, motorista_id, detalhes
         FROM pedidos
         WHERE id = :id
         LIMIT 1'
    );
    $consultaPedido->execute(['id' => $pedidoId]);
    $pedido = $consultaPedido->fetch(PDO::FETCH_ASSOC);
    if (!$pedido) {
        return false;
    }

    if (
        !in_array($pedido['estado'], ['pendente', 'a_procurar_motorista', 'sem_motorista'], true)
        || $pedido['motorista_id'] !== null
    ) {
        $substituir = $pdo->prepare(
            'UPDATE ofertas_pedidos
             SET estado = :estado, resposta_em = NOW()
             WHERE pedido_id = :pedido_id AND estado = :estado_atual'
        );
        $substituir->execute([
            'estado' => 'substituido',
            'pedido_id' => $pedidoId,
            'estado_atual' => 'pendente',
        ]);
        return false;
    }

    $ofertaAtiva = $pdo->prepare(
        'SELECT id
         FROM ofertas_pedidos
         WHERE pedido_id = :pedido_id
           AND estado = :estado
           AND expira_em > NOW()
         LIMIT 1'
    );
    $ofertaAtiva->execute(['pedido_id' => $pedidoId, 'estado' => 'pendente']);
    if ($ofertaAtiva->fetchColumn()) {
        return true;
    }

    $motoristaId = obterProximoMotoristaElegivel($pdo, $pedido);
    if ($motoristaId === null) {
        $semMotorista = $pdo->prepare(
            'UPDATE pedidos
             SET estado = :novo_estado
             WHERE id = :id AND motorista_id IS NULL'
        );
        $semMotorista->execute(['novo_estado' => 'sem_motorista', 'id' => $pedidoId]);
        registarAlteracaoEstadoPedido(
            $pdo,
            $pedidoId,
            null,
            (string) $pedido['estado'],
            'sem_motorista'
        );
        return false;
    }

    $criarOferta = $pdo->prepare(
        'INSERT INTO ofertas_pedidos (pedido_id, motorista_id, estado, expira_em)
         VALUES (:pedido_id, :motorista_id, :estado, DATE_ADD(NOW(), INTERVAL 60 SECOND))'
    );
    $criarOferta->execute([
        'pedido_id' => $pedidoId,
        'motorista_id' => $motoristaId,
        'estado' => 'pendente',
    ]);

    $atualizarPedido = $pdo->prepare(
        'UPDATE pedidos
         SET estado = :estado
         WHERE id = :id AND motorista_id IS NULL'
    );
    $atualizarPedido->execute(['estado' => 'a_procurar_motorista', 'id' => $pedidoId]);
    registarAlteracaoEstadoPedido(
        $pdo,
        $pedidoId,
        null,
        (string) $pedido['estado'],
        'a_procurar_motorista'
    );

    return true;
}

function atribuirPrimeiraOfertaMotorista(PDO $pdo, int $pedidoId): bool
{
    $iniciarTransacao = !$pdo->inTransaction();
    if ($iniciarTransacao) {
        $pdo->beginTransaction();
    }

    try {
        $bloquearPedido = $pdo->prepare('SELECT id FROM pedidos WHERE id = :id FOR UPDATE');
        $bloquearPedido->execute(['id' => $pedidoId]);
        if (!$bloquearPedido->fetchColumn()) {
            throw new InvalidArgumentException('O pedido não existe.');
        }

        $ofertaCriada = criarProximaOfertaNaTransacao($pdo, $pedidoId);
        if ($iniciarTransacao) {
            $pdo->commit();
        }
        return $ofertaCriada;
    } catch (Throwable $erro) {
        if ($iniciarTransacao && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erro;
    }
}

function processarOfertasSubstituidas(PDO $pdo, int $limite = 100): int
{
    $processadas = 0;
    while ($processadas < $limite) {
        $buscarOferta = $pdo->query(
            'SELECT o.id, o.pedido_id
             FROM ofertas_pedidos o
             INNER JOIN pedidos p ON p.id = o.pedido_id
             WHERE o.estado = "pendente"
               AND (
                    p.motorista_id IS NOT NULL
                    OR p.estado NOT IN ("pendente", "a_procurar_motorista")
               )
             ORDER BY o.id
             LIMIT 1'
        );
        $ofertaCandidata = $buscarOferta->fetch(PDO::FETCH_ASSOC);
        if (!$ofertaCandidata) {
            break;
        }

        $pdo->beginTransaction();
        try {
            $bloquearPedido = $pdo->prepare(
                'SELECT id, estado, motorista_id
                 FROM pedidos
                 WHERE id = :id
                 FOR UPDATE'
            );
            $bloquearPedido->execute(['id' => (int) $ofertaCandidata['pedido_id']]);
            $pedido = $bloquearPedido->fetch(PDO::FETCH_ASSOC);

            $bloquearOferta = $pdo->prepare(
                'SELECT id, estado
                 FROM ofertas_pedidos
                 WHERE id = :id
                 FOR UPDATE'
            );
            $bloquearOferta->execute(['id' => (int) $ofertaCandidata['id']]);
            $oferta = $bloquearOferta->fetch(PDO::FETCH_ASSOC);

            if (
                $pedido
                && $oferta
                && $oferta['estado'] === 'pendente'
                && (
                    $pedido['motorista_id'] !== null
                    || !in_array($pedido['estado'], ['pendente', 'a_procurar_motorista'], true)
                )
            ) {
                $atualizar = $pdo->prepare(
                    'UPDATE ofertas_pedidos
                     SET estado = :estado, resposta_em = NOW()
                     WHERE id = :id'
                );
                $atualizar->execute([
                    'estado' => 'substituido',
                    'id' => (int) $oferta['id'],
                ]);
                $processadas++;
            }

            $pdo->commit();
        } catch (Throwable $erro) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $erro;
        }
    }

    return $processadas;
}

function processarOfertasExpiradas(PDO $pdo, int $limite = 100): int
{
    $processadas = 0;
    while ($processadas < $limite) {
        $buscarExpirada = $pdo->query(
            'SELECT id, pedido_id
             FROM ofertas_pedidos
             WHERE estado = "pendente" AND expira_em <= NOW()
             ORDER BY expira_em, id
             LIMIT 1'
        );
        $ofertaCandidata = $buscarExpirada->fetch(PDO::FETCH_ASSOC);
        if (!$ofertaCandidata) {
            break;
        }

        $pdo->beginTransaction();
        try {
            $bloquearPedido = $pdo->prepare(
                'SELECT id, estado, motorista_id
                 FROM pedidos
                 WHERE id = :id
                 FOR UPDATE'
            );
            $bloquearPedido->execute(['id' => (int) $ofertaCandidata['pedido_id']]);
            $pedido = $bloquearPedido->fetch(PDO::FETCH_ASSOC);

            $bloquearOferta = $pdo->prepare(
                'SELECT id, estado, expira_em, expira_em <= NOW() AS expirou
                 FROM ofertas_pedidos
                 WHERE id = :id
                 FOR UPDATE'
            );
            $bloquearOferta->execute(['id' => (int) $ofertaCandidata['id']]);
            $oferta = $bloquearOferta->fetch(PDO::FETCH_ASSOC);

            if (
                $pedido
                && $oferta
                && $oferta['estado'] === 'pendente'
                && (bool) $oferta['expirou']
            ) {
                if (
                    !in_array($pedido['estado'], ['pendente', 'a_procurar_motorista'], true)
                    || $pedido['motorista_id'] !== null
                ) {
                    $atualizarOferta = $pdo->prepare(
                        'UPDATE ofertas_pedidos
                         SET estado = :estado, resposta_em = NOW()
                         WHERE id = :id'
                    );
                    $atualizarOferta->execute([
                        'estado' => 'substituido',
                        'id' => (int) $oferta['id'],
                    ]);
                } else {
                    $expirarOferta = $pdo->prepare(
                        'UPDATE ofertas_pedidos
                         SET estado = :estado, resposta_em = NOW()
                         WHERE id = :id'
                    );
                    $expirarOferta->execute([
                        'estado' => 'expirado',
                        'id' => (int) $oferta['id'],
                    ]);
                    criarProximaOfertaNaTransacao($pdo, (int) $pedido['id']);
                }
                $processadas++;
            }

            $pdo->commit();
        } catch (Throwable $erro) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $erro;
        }
    }

    return $processadas;
}

function processarPedidosSemOferta(PDO $pdo, int $limite = 100): int
{
    $buscarPedidos = $pdo->prepare(
        'SELECT p.id
         FROM pedidos p
         WHERE p.estado IN ("pendente", "a_procurar_motorista", "sem_motorista")
           AND p.motorista_id IS NULL
           AND NOT EXISTS (
               SELECT 1
               FROM ofertas_pedidos o
               WHERE o.pedido_id = p.id AND o.estado = "pendente"
           )
         ORDER BY p.criado_em, p.id
         LIMIT :limite'
    );
    $buscarPedidos->bindValue(':limite', $limite, PDO::PARAM_INT);
    $buscarPedidos->execute();

    $processados = 0;
    foreach ($buscarPedidos->fetchAll(PDO::FETCH_COLUMN) as $pedidoId) {
        if (atribuirPrimeiraOfertaMotorista($pdo, (int) $pedidoId)) {
            $processados++;
        }
    }

    return $processados;
}

function processarFilaMotoristas(PDO $pdo, bool $reavaliarPedidosSemMotorista = false): void
{
    processarOfertasSubstituidas($pdo);
    processarOfertasExpiradas($pdo);
    if ($reavaliarPedidosSemMotorista) {
        processarPedidosSemOferta($pdo);
    }
}

function redistribuirOfertaMotorista(PDO $pdo, int $pedidoId, int $motoristaId): void
{
    $pdo->beginTransaction();
    try {
        $bloquearPedido = $pdo->prepare(
            'SELECT id FROM pedidos WHERE id = :id FOR UPDATE'
        );
        $bloquearPedido->execute(['id' => $pedidoId]);
        if (!$bloquearPedido->fetchColumn()) {
            $pdo->commit();
            return;
        }

        $substituirOferta = $pdo->prepare(
            'UPDATE ofertas_pedidos
             SET estado = :novo_estado, resposta_em = NOW()
             WHERE pedido_id = :pedido_id
               AND motorista_id = :motorista_id
               AND estado = :estado_atual'
        );
        $substituirOferta->execute([
            'novo_estado' => 'substituido',
            'pedido_id' => $pedidoId,
            'motorista_id' => $motoristaId,
            'estado_atual' => 'pendente',
        ]);

        if ($substituirOferta->rowCount() > 0) {
            criarProximaOfertaNaTransacao($pdo, $pedidoId);
        }
        $pdo->commit();
    } catch (Throwable $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erro;
    }
}

function atualizarDisponibilidadeMotorista(PDO $pdo, int $motoristaId, string $disponibilidade): void
{
    if (!in_array($disponibilidade, ['disponivel', 'indisponivel'], true)) {
        throw new InvalidArgumentException('Estado de disponibilidade inválido.');
    }

    $pdo->beginTransaction();
    try {
        $bloquearMotorista = $pdo->prepare(
            'SELECT id, estado
             FROM motoristas
             WHERE id = :id
             FOR UPDATE'
        );
        $bloquearMotorista->execute(['id' => $motoristaId]);
        $motorista = $bloquearMotorista->fetch(PDO::FETCH_ASSOC);
        if (!$motorista || $motorista['estado'] !== 'ativo') {
            throw new InvalidArgumentException('A conta de motorista não está ativa.');
        }

        $viagemAtiva = $pdo->prepare(
            'SELECT id
             FROM pedidos
             WHERE motorista_id = :motorista_id
               AND estado IN ("aceite", "a_caminho", "no_local", "em_curso")
             LIMIT 1'
        );
        $viagemAtiva->execute(['motorista_id' => $motoristaId]);
        if ($viagemAtiva->fetchColumn()) {
            throw new InvalidArgumentException('Conclua a viagem ativa antes de alterar a disponibilidade.');
        }

        $atualizar = $pdo->prepare(
            'UPDATE motoristas
             SET disponibilidade = :disponibilidade
             WHERE id = :id'
        );
        $atualizar->execute([
            'disponibilidade' => $disponibilidade,
            'id' => $motoristaId,
        ]);
        $pdo->commit();
    } catch (Throwable $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erro;
    }

    if ($disponibilidade === 'indisponivel') {
        $buscarOfertas = $pdo->prepare(
            'SELECT pedido_id
             FROM ofertas_pedidos
             WHERE motorista_id = :motorista_id AND estado = :estado'
        );
        $buscarOfertas->execute(['motorista_id' => $motoristaId, 'estado' => 'pendente']);
        foreach ($buscarOfertas->fetchAll(PDO::FETCH_COLUMN) as $pedidoId) {
            redistribuirOfertaMotorista($pdo, (int) $pedidoId, $motoristaId);
        }
    } else {
        processarPedidosSemOferta($pdo);
    }
}

function responderOfertaMotorista(PDO $pdo, int $motoristaId, int $ofertaId, string $resposta): string
{
    if (!in_array($resposta, ['aceitar', 'recusar'], true)) {
        throw new InvalidArgumentException('Resposta ao pedido inválida.');
    }

    $enviarNovasOfertas = [];
    $pdo->beginTransaction();
    try {
        $buscarOferta = $pdo->prepare(
            'SELECT pedido_id
             FROM ofertas_pedidos
             WHERE id = :oferta_id AND motorista_id = :motorista_id
             LIMIT 1'
        );
        $buscarOferta->execute([
            'oferta_id' => $ofertaId,
            'motorista_id' => $motoristaId,
        ]);
        $pedidoId = $buscarOferta->fetchColumn();
        if (!$pedidoId) {
            throw new InvalidArgumentException('Este pedido já não está associado à sua conta.');
        }

        $bloquearPedido = $pdo->prepare(
            'SELECT id, servico, estado, motorista_id, detalhes
             FROM pedidos
             WHERE id = :id
             FOR UPDATE'
        );
        $bloquearPedido->execute(['id' => (int) $pedidoId]);
        $pedido = $bloquearPedido->fetch(PDO::FETCH_ASSOC);

        $bloquearOferta = $pdo->prepare(
            'SELECT id, estado, expira_em
             FROM ofertas_pedidos
             WHERE id = :id AND motorista_id = :motorista_id
             FOR UPDATE'
        );
        $bloquearOferta->execute([
            'id' => $ofertaId,
            'motorista_id' => $motoristaId,
        ]);
        $oferta = $bloquearOferta->fetch(PDO::FETCH_ASSOC);
        if (!$pedido || !$oferta) {
            throw new InvalidArgumentException('Este pedido já não está disponível.');
        }
        if ($oferta['estado'] !== 'pendente') {
            throw new InvalidArgumentException('Este pedido já expirou ou foi atribuído a outro motorista.');
        }

        if (
            !in_array($pedido['estado'], ['pendente', 'a_procurar_motorista'], true)
            || $pedido['motorista_id'] !== null
        ) {
            $substituir = $pdo->prepare(
                'UPDATE ofertas_pedidos
                 SET estado = :estado, resposta_em = NOW()
                 WHERE id = :id'
            );
            $substituir->execute(['estado' => 'substituido', 'id' => $ofertaId]);
            $pdo->commit();
            return 'substituido';
        }

        $prazoValido = $pdo->prepare(
            'SELECT expira_em > NOW()
             FROM ofertas_pedidos
             WHERE id = :id'
        );
        $prazoValido->execute(['id' => $ofertaId]);
        if (!(bool) $prazoValido->fetchColumn()) {
            $expirar = $pdo->prepare(
                'UPDATE ofertas_pedidos
                 SET estado = :estado, resposta_em = NOW()
                 WHERE id = :id'
            );
            $expirar->execute(['estado' => 'expirado', 'id' => $ofertaId]);
            $ofertaEncaminhada = criarProximaOfertaNaTransacao($pdo, (int) $pedido['id']);
            $pdo->commit();
            return $ofertaEncaminhada ? 'expirado' : 'expirado_sem_motorista';
        }

        if ($resposta === 'recusar') {
            $recusar = $pdo->prepare(
                'UPDATE ofertas_pedidos
                 SET estado = :estado, resposta_em = NOW()
                 WHERE id = :id'
            );
            $recusar->execute(['estado' => 'recusado', 'id' => $ofertaId]);
            $ofertaEncaminhada = criarProximaOfertaNaTransacao($pdo, (int) $pedido['id']);
            $pdo->commit();
            return $ofertaEncaminhada ? 'recusado' : 'recusado_sem_motorista';
        }

        $bloquearMotorista = $pdo->prepare(
            'SELECT id, estado, disponibilidade
             FROM motoristas
             WHERE id = :id
             FOR UPDATE'
        );
        $bloquearMotorista->execute(['id' => $motoristaId]);
        $motorista = $bloquearMotorista->fetch(PDO::FETCH_ASSOC);
        $viagemAtiva = $pdo->prepare(
            'SELECT id
             FROM pedidos
             WHERE motorista_id = :motorista_id
               AND estado IN ("aceite", "a_caminho", "no_local", "em_curso")
             LIMIT 1'
        );
        $viagemAtiva->execute(['motorista_id' => $motoristaId]);

        if (
            !$motorista
            || $motorista['estado'] !== 'ativo'
            || $motorista['disponibilidade'] !== 'disponivel'
            || $viagemAtiva->fetchColumn()
            || !motoristaTemViaturaCompativel($pdo, $motoristaId, $pedido)
        ) {
            $substituir = $pdo->prepare(
                'UPDATE ofertas_pedidos
                 SET estado = :estado, resposta_em = NOW()
                 WHERE id = :id'
            );
            $substituir->execute(['estado' => 'substituido', 'id' => $ofertaId]);
            criarProximaOfertaNaTransacao($pdo, (int) $pedido['id']);
            $pdo->commit();
            return 'substituido';
        }

        $aceitar = $pdo->prepare(
            'UPDATE pedidos
             SET motorista_id = :motorista_id,
                 estado = :estado,
                 aceite_em = COALESCE(aceite_em, NOW())
             WHERE id = :pedido_id
               AND motorista_id IS NULL
               AND estado IN ("pendente", "a_procurar_motorista")'
        );
        $aceitar->execute([
            'motorista_id' => $motoristaId,
            'estado' => 'aceite',
            'pedido_id' => (int) $pedido['id'],
        ]);
        if ($aceitar->rowCount() !== 1) {
            throw new InvalidArgumentException('Outro motorista já aceitou este pedido.');
        }
        registarAlteracaoEstadoPedido(
            $pdo,
            (int) $pedido['id'],
            $motoristaId,
            (string) $pedido['estado'],
            'aceite'
        );

        $aceiteOferta = $pdo->prepare(
            'UPDATE ofertas_pedidos
             SET estado = :estado, resposta_em = NOW()
             WHERE id = :id'
        );
        $aceiteOferta->execute(['estado' => 'aceite', 'id' => $ofertaId]);

        $outrasOfertas = $pdo->prepare(
            'SELECT DISTINCT pedido_id
             FROM ofertas_pedidos
             WHERE motorista_id = :motorista_id
               AND estado = :estado
               AND pedido_id <> :pedido_id'
        );
        $outrasOfertas->execute([
            'motorista_id' => $motoristaId,
            'estado' => 'pendente',
            'pedido_id' => (int) $pedido['id'],
        ]);
        $enviarNovasOfertas = array_map('intval', $outrasOfertas->fetchAll(PDO::FETCH_COLUMN));

        $substituirOutras = $pdo->prepare(
            'UPDATE ofertas_pedidos
             SET estado = :novo_estado, resposta_em = NOW()
             WHERE motorista_id = :motorista_id
               AND estado = :estado_atual
               AND pedido_id <> :pedido_id'
        );
        $substituirOutras->execute([
            'novo_estado' => 'substituido',
            'motorista_id' => $motoristaId,
            'estado_atual' => 'pendente',
            'pedido_id' => (int) $pedido['id'],
        ]);

        $atualizarDisponibilidade = $pdo->prepare(
            'UPDATE motoristas SET disponibilidade = :disponibilidade WHERE id = :id'
        );
        $atualizarDisponibilidade->execute([
            'disponibilidade' => 'em_servico',
            'id' => $motoristaId,
        ]);
        $pdo->commit();
    } catch (Throwable $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erro;
    }

    foreach ($enviarNovasOfertas as $outroPedidoId) {
        redistribuirOfertaMotorista($pdo, $outroPedidoId, $motoristaId);
    }

    return 'aceite';
}

function atualizarEstadoViagemMotorista(PDO $pdo, int $motoristaId, int $pedidoId, string $novoEstado): void
{
    $transicoes = [
        'aceite' => 'a_caminho',
        'a_caminho' => 'no_local',
        'no_local' => 'em_curso',
        'em_curso' => 'concluido',
    ];
    if (!in_array($novoEstado, array_values($transicoes), true)) {
        throw new InvalidArgumentException('Estado de viagem inválido.');
    }

    $pdo->beginTransaction();
    try {
        $bloquearPedido = $pdo->prepare(
            'SELECT estado, motorista_id
             FROM pedidos
             WHERE id = :id
             FOR UPDATE'
        );
        $bloquearPedido->execute(['id' => $pedidoId]);
        $pedido = $bloquearPedido->fetch(PDO::FETCH_ASSOC);
        if (!$pedido || (int) $pedido['motorista_id'] !== $motoristaId) {
            throw new InvalidArgumentException('Esta viagem não pertence à sua conta.');
        }
        if (($transicoes[$pedido['estado']] ?? null) !== $novoEstado) {
            throw new InvalidArgumentException('Atualize as etapas da viagem pela ordem apresentada.');
        }

        $atualizarPedido = $pdo->prepare(
            'UPDATE pedidos SET estado = :novo_estado WHERE id = :id'
        );
        $atualizarPedido->execute(['novo_estado' => $novoEstado, 'id' => $pedidoId]);
        registarAlteracaoEstadoPedido(
            $pdo,
            $pedidoId,
            $motoristaId,
            (string) $pedido['estado'],
            $novoEstado
        );

        if ($novoEstado === 'concluido') {
            $atualizarMotorista = $pdo->prepare(
                'UPDATE motoristas
                 SET disponibilidade = :disponibilidade
                 WHERE id = :id AND estado = :estado'
            );
            $atualizarMotorista->execute([
                'disponibilidade' => 'disponivel',
                'id' => $motoristaId,
                'estado' => 'ativo',
            ]);
        }

        $pdo->commit();
    } catch (Throwable $erro) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $erro;
    }
}
