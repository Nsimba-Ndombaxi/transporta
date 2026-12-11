<?php

require_once __DIR__ . '/model/motorista.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderAtualizacaoMotorista(405, ['erro' => 'Método não permitido.']);
}

function responderAtualizacaoMotorista(int $codigo, array $dados): void
{
    http_response_code($codigo);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

if (empty($_SESSION['motorista_id'])) {
    responderAtualizacaoMotorista(401, ['erro' => 'Sessão de motorista necessária.']);
}

try {
    require_once __DIR__ . '/model/conexao.php';
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    processarFilaMotoristas($pdo);
    $motorista = obterMotoristaSessao($pdo);
    if (!$motorista) {
        responderAtualizacaoMotorista(401, ['erro' => 'A conta de motorista já não está ativa.']);
    }

    $consultaViagens = $pdo->prepare(
        'SELECT id, estado
         FROM pedidos
         WHERE motorista_id = :motorista_id
           AND estado IN ("aceite", "a_caminho", "no_local", "em_curso")
         ORDER BY aceite_em, id
         LIMIT 5'
    );
    $consultaViagens->execute(['motorista_id' => (int) $motorista['id']]);
    $viagens = $consultaViagens->fetchAll(PDO::FETCH_ASSOC);

    $consultaOfertas = $pdo->prepare(
        'SELECT o.id AS oferta_id, o.estado AS estado_oferta
         FROM ofertas_pedidos o
         INNER JOIN pedidos p ON p.id = o.pedido_id
         WHERE o.motorista_id = :motorista_id
           AND (
                (o.estado = "pendente" AND o.expira_em > NOW()
                 AND p.estado IN ("pendente", "a_procurar_motorista")
                 AND p.motorista_id IS NULL)
                OR o.estado IN ("recusado", "expirado", "substituido")
           )
         ORDER BY o.criado_em DESC
         LIMIT 20'
    );
    $consultaOfertas->execute(['motorista_id' => (int) $motorista['id']]);
    $ofertas = $consultaOfertas->fetchAll(PDO::FETCH_ASSOC);

    $disponibilidade = $viagens
        ? 'em_servico'
        : (string) $motorista['disponibilidade'];

    responderAtualizacaoMotorista(200, [
        'versao' => assinaturaPainelMotorista($disponibilidade, $viagens, $ofertas),
    ]);
} catch (PDOException $erro) {
    error_log($erro->getMessage());
    responderAtualizacaoMotorista(503, ['erro' => 'Não foi possível atualizar a área do motorista.']);
} catch (JsonException $erro) {
    error_log($erro->getMessage());
    responderAtualizacaoMotorista(500, ['erro' => 'Não foi possível preparar a atualização.']);
}
