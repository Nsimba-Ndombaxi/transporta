<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/model/conexao.php';
require_once dirname(__DIR__) . '/model/motorista.php';

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
criarEstruturaMotorista($pdo);

$ofertasSubstituidas = processarOfertasSubstituidas($pdo);
$ofertasExpiradas = processarOfertasExpiradas($pdo);
$pedidosReavaliados = processarPedidosSemOferta($pdo);

printf(
    "Ofertas encaminhadas a outro motorista: %d\nOfertas expiradas processadas: %d\nPedidos reavaliados: %d\n",
    $ofertasSubstituidas,
    $ofertasExpiradas,
    $pedidosReavaliados
);
