<?php

require_once __DIR__ . '/model/motorista.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

function respostaAssincronaMotoristaSolicitada(): bool
{
    $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
    $pedidoCom = (string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');

    return str_contains($accept, 'application/json')
        || strcasecmp($pedidoCom, 'XMLHttpRequest') === 0;
}

function responderJsonMotorista(bool $sucesso, string $mensagem, array $erros = []): never
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'sucesso' => $sucesso,
        'mensagem' => $mensagem,
        'erros' => $erros,
        'csrf_token' => $_SESSION['csrf_motorista'] ?? null,
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

if (empty($_SESSION['motorista_id'])) {
    header('Location: ./login.php');
    exit;
}

$pdo = null;
$erroMotorista = '';
$mensagemMotorista = $_SESSION['mensagem_motorista'] ?? '';
unset($_SESSION['mensagem_motorista']);
$motorista = null;
$viagensAtivas = [];
$ofertasMotorista = [];
$historicoMotorista = [];
$mapaConfigurado = false;
$dadosMapa = null;
$dadosPerfilMotorista = [
    'nome' => '',
    'telefone' => '',
];
$dadosOriginaisPerfilMotorista = [
    'nome' => '',
    'telefone' => '',
];
$errosPerfilMotorista = [];
$mensagemPerfilMotorista = $_SESSION['mensagem_perfil_motorista'] ?? '';
unset($_SESSION['mensagem_perfil_motorista']);

if (empty($_SESSION['csrf_motorista'])) {
    $_SESSION['csrf_motorista'] = bin2hex(random_bytes(32));
}

try {
    require_once __DIR__ . '/model/conexao.php';
    if (!($pdo instanceof PDO)) {
        throw new PDOException('A ligação à base de dados não foi inicializada.');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    if (!empty($_SESSION['motorista_id']) || $_SERVER['REQUEST_METHOD'] === 'POST') {
        criarEstruturaMotorista($pdo);
        $motorista = obterMotoristaSessao($pdo);
        if ($motorista) {
            processarFilaMotoristas($pdo, true);
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $tokenSessao = $_SESSION['csrf_motorista'] ?? '';
        $tokenRecebido = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
        if (!is_string($tokenSessao) || $tokenSessao === '' || !hash_equals($tokenSessao, $tokenRecebido)) {
            throw new InvalidArgumentException('A sessão expirou. Atualize a página e tente novamente.');
        }

        $motorista = obterMotoristaSessao($pdo);
        if (!$motorista) {
            throw new InvalidArgumentException('A conta de motorista não está ativa. Contacte o administrador.');
        }

        $acao = is_string($_POST['acao'] ?? null) ? $_POST['acao'] : '';
        if ($acao === 'sair') {
            unset($_SESSION['motorista_id'], $_SESSION['motorista_nome'], $_SESSION['csrf_motorista']);
            session_regenerate_id(true);
            header('Location: ./login.php');
            exit;
        }

        if ($acao === 'perfil') {
            $dadosOriginaisPerfilMotorista = [
                'nome' => (string) $motorista['nome'],
                'telefone' => (string) ($motorista['telefone'] ?? ''),
            ];
            $dadosPerfilMotorista['nome'] = preg_replace(
                '/\s+/u',
                ' ',
                trim(is_string($_POST['nome'] ?? null) ? $_POST['nome'] : '')
            );
            $telefoneOriginal = trim(is_string($_POST['telefone'] ?? null) ? $_POST['telefone'] : '');
            $dadosPerfilMotorista['telefone'] = preg_match('/^\+?[0-9][0-9\s().-]*$/D', $telefoneOriginal) === 1
                ? preg_replace('/[^0-9+]/', '', $telefoneOriginal)
                : $telefoneOriginal;

            if (
                mb_strlen((string) $dadosPerfilMotorista['nome'], 'UTF-8') < 3
                || mb_strlen((string) $dadosPerfilMotorista['nome'], 'UTF-8') > 120
            ) {
                $errosPerfilMotorista['nome'] = 'Informe um nome com 3 a 120 caracteres.';
            }
            if (!preg_match('/^\+?[0-9]{7,15}$/D', (string) $dadosPerfilMotorista['telefone'])) {
                $errosPerfilMotorista['telefone'] = 'Informe um telefone com código do país e 7 a 15 dígitos.';
            }

            if (!$errosPerfilMotorista) {
                $atualizarPerfil = $pdo->prepare(
                    'UPDATE motoristas
                     SET nome = :nome, telefone = :telefone
                     WHERE id = :id AND estado = :estado'
                );
                $atualizarPerfil->execute([
                    'nome' => $dadosPerfilMotorista['nome'],
                    'telefone' => $dadosPerfilMotorista['telefone'],
                    'id' => (int) $motorista['id'],
                    'estado' => 'ativo',
                ]);

                if ($atualizarPerfil->rowCount() !== 1) {
                    $perfilAtual = $pdo->prepare(
                        'SELECT id FROM motoristas
                         WHERE id = :id AND estado = :estado
                           AND nome = :nome AND telefone = :telefone
                         LIMIT 1'
                    );
                    $perfilAtual->execute([
                        'id' => (int) $motorista['id'],
                        'estado' => 'ativo',
                        'nome' => $dadosPerfilMotorista['nome'],
                        'telefone' => $dadosPerfilMotorista['telefone'],
                    ]);
                    if (!$perfilAtual->fetch()) {
                        throw new InvalidArgumentException('Não foi possível confirmar a atualização do perfil.');
                    }
                }

                $_SESSION['motorista_nome'] = $dadosPerfilMotorista['nome'];
                $_SESSION['mensagem_perfil_motorista'] = 'Perfil atualizado com sucesso.';
                $_SESSION['csrf_motorista'] = bin2hex(random_bytes(32));
                if (respostaAssincronaMotoristaSolicitada()) {
                    responderJsonMotorista(true, 'Perfil atualizado com sucesso.');
                }
                header('Location: ./motorista.php');
                exit;
            }
            if (respostaAssincronaMotoristaSolicitada()) {
                responderJsonMotorista(false, 'Não foi possível atualizar o perfil. Corrija os campos indicados.', $errosPerfilMotorista);
            }
        } elseif ($acao === 'disponibilidade') {
            $disponibilidade = is_string($_POST['disponibilidade'] ?? null)
                ? $_POST['disponibilidade']
                : '';
            atualizarDisponibilidadeMotorista($pdo, (int) $motorista['id'], $disponibilidade);
            $_SESSION['mensagem_motorista'] = $disponibilidade === 'disponivel'
                ? 'A sua disponibilidade foi atualizada.'
                : 'Ficou indisponível. As ofertas pendentes foram encaminhadas a outros motoristas.';
        } elseif ($acao === 'responder_oferta') {
            $ofertaId = inteiroPostMotorista('oferta_id');
            if ($ofertaId === null) {
                throw new InvalidArgumentException('Pedido inválido.');
            }

            $resposta = is_string($_POST['resposta'] ?? null) ? $_POST['resposta'] : '';
            $resultado = responderOfertaMotorista($pdo, (int) $motorista['id'], $ofertaId, $resposta);
            $_SESSION['mensagem_motorista'] = match ($resultado) {
                'aceite' => 'Pedido aceite. Os dados de contacto do cliente já estão disponíveis na viagem.',
                'recusado' => 'Pedido recusado e encaminhado ao próximo motorista elegível.',
                'recusado_sem_motorista' => 'Pedido recusado. Neste momento, não há outro motorista elegível para o serviço.',
                'expirado' => 'O prazo de resposta terminou. O pedido foi encaminhado ao próximo motorista elegível.',
                'expirado_sem_motorista' => 'O prazo de resposta terminou e não há outro motorista elegível neste momento.',
                default => 'Este pedido foi atribuído a outro motorista ou deixou de ser compatível com a sua disponibilidade.',
            };
        } elseif ($acao === 'atualizar_viagem') {
            $pedidoId = inteiroPostMotorista('pedido_id');
            $novoEstado = is_string($_POST['estado'] ?? null) ? $_POST['estado'] : '';
            if ($pedidoId === null) {
                throw new InvalidArgumentException('Viagem inválida.');
            }

            atualizarEstadoViagemMotorista($pdo, (int) $motorista['id'], $pedidoId, $novoEstado);
            $_SESSION['mensagem_motorista'] = $novoEstado === 'concluido'
                ? 'Serviço concluído. Consulte o resumo e os valores registados abaixo.'
                : 'Estado da viagem atualizado.';
        } else {
            throw new InvalidArgumentException('Ação inválida.');
        }

        if (!($acao === 'perfil' && $errosPerfilMotorista)) {
            if (respostaAssincronaMotoristaSolicitada()) {
                $_SESSION['csrf_motorista'] = bin2hex(random_bytes(32));
                responderJsonMotorista(true, $_SESSION['mensagem_motorista'] ?? 'Ação concluída com sucesso.');
            }
            header('Location: ./motorista.php');
            exit;
        }
    }

    $motorista = obterMotoristaSessao($pdo);
    if ($motorista) {
        $consultaViagens = $pdo->prepare(
            'SELECT p.id, p.servico, p.estado, p.origem, p.destino, p.data_hora,
                    p.detalhes, p.valor_estimado, p.origem_latitude, p.origem_longitude,
                    p.destino_latitude, p.destino_longitude,
                    p.rota_geojson,
                    c.nome_completo AS cliente_nome, c.telefone AS cliente_telefone
             FROM pedidos p
             INNER JOIN clientes c ON c.id = p.cliente_id
             WHERE p.motorista_id = :motorista_id
               AND p.estado IN ("aceite", "a_caminho", "no_local", "em_curso")
             ORDER BY p.aceite_em, p.id
             LIMIT 5'
        );
        $consultaViagens->execute(['motorista_id' => (int) $motorista['id']]);
        $viagensAtivas = $consultaViagens->fetchAll(PDO::FETCH_ASSOC);

        $consultaOfertas = $pdo->prepare(
            'SELECT o.id AS oferta_id, o.estado AS estado_oferta, o.expira_em,
                    GREATEST(TIMESTAMPDIFF(SECOND, NOW(), o.expira_em), 0) AS segundos_restantes,
                    p.id AS pedido_id, p.servico, p.estado AS estado_pedido,
                    p.origem, p.destino, p.data_hora, p.detalhes, p.valor_estimado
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
        $ofertasMotorista = $consultaOfertas->fetchAll(PDO::FETCH_ASSOC);

        $consultaHistorico = $pdo->prepare(
            'SELECT id, servico, origem, destino, data_hora, detalhes,
                    valor_estimado, estado
             FROM pedidos
             WHERE motorista_id = :motorista_id AND estado = :estado
             ORDER BY data_hora DESC, id DESC
             LIMIT 10'
        );
        $consultaHistorico->execute([
            'motorista_id' => (int) $motorista['id'],
            'estado' => 'concluido',
        ]);
        $historicoMotorista = $consultaHistorico->fetchAll(PDO::FETCH_ASSOC);

        $viagemAtiva = $viagensAtivas[0] ?? null;
        $tileUrl = trim((string) ($_ENV['MAP_TILE_URL'] ?? ''));
        $atribuicaoMapa = trim((string) ($_ENV['MAP_ATTRIBUTION'] ?? ''));
        if ($tileUrl === '') {
            $tileUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
        }
        if ($atribuicaoMapa === '') {
            $atribuicaoMapa = '© OpenStreetMap contributors';
        }
        $urlTilesValida = preg_match('/^https:\/\//i', $tileUrl)
            && strpos($tileUrl, '{z}') !== false
            && strpos($tileUrl, '{x}') !== false
            && strpos($tileUrl, '{y}') !== false;
        $coordenadasValidas = $viagemAtiva
            && is_numeric($viagemAtiva['origem_latitude'])
            && is_numeric($viagemAtiva['origem_longitude'])
            && is_numeric($viagemAtiva['destino_latitude'])
            && is_numeric($viagemAtiva['destino_longitude'])
            && (float) $viagemAtiva['origem_latitude'] >= -90
            && (float) $viagemAtiva['origem_latitude'] <= 90
            && (float) $viagemAtiva['origem_longitude'] >= -180
            && (float) $viagemAtiva['origem_longitude'] <= 180
            && (float) $viagemAtiva['destino_latitude'] >= -90
            && (float) $viagemAtiva['destino_latitude'] <= 90
            && (float) $viagemAtiva['destino_longitude'] >= -180
            && (float) $viagemAtiva['destino_longitude'] <= 180;
        $mapaConfigurado = (bool) ($urlTilesValida && $atribuicaoMapa !== '' && $coordenadasValidas);
        if ($mapaConfigurado && $viagemAtiva) {
            $dadosMapa = [
                'tiles' => $tileUrl,
                'atribuicao' => $atribuicaoMapa,
                'rota' => validarGeometriaRotaMotorista((string) $viagemAtiva['rota_geojson']),
                'origem' => [
                    'latitude' => (float) $viagemAtiva['origem_latitude'],
                    'longitude' => (float) $viagemAtiva['origem_longitude'],
                ],
                'destino' => [
                    'latitude' => (float) $viagemAtiva['destino_latitude'],
                    'longitude' => (float) $viagemAtiva['destino_longitude'],
                ],
            ];
        }
    }
} catch (InvalidArgumentException $erro) {
    $erroMotorista = $erro->getMessage();
    if (respostaAssincronaMotoristaSolicitada() && $_SERVER['REQUEST_METHOD'] === 'POST') {
        responderJsonMotorista(false, $erroMotorista);
    }
} catch (PDOException $erro) {
    error_log($erro->getMessage());
    $erroMotorista = 'Não foi possível carregar a área do motorista. Tente novamente mais tarde.';
    if (respostaAssincronaMotoristaSolicitada() && $_SERVER['REQUEST_METHOD'] === 'POST') {
        responderJsonMotorista(false, $erroMotorista);
    }
}

if (!$motorista) {
    $_SESSION['erro_login'] = $erroMotorista !== ''
        ? $erroMotorista
        : 'A conta de motorista não está ativa. Contacte o administrador.';
    header('Location: ./login.php');
    exit;
}

if (empty($_SESSION['csrf_motorista'])) {
    $_SESSION['csrf_motorista'] = bin2hex(random_bytes(32));
}

if ($motorista && !$errosPerfilMotorista && $dadosPerfilMotorista['nome'] === '') {
    $dadosPerfilMotorista = [
        'nome' => (string) $motorista['nome'],
        'telefone' => (string) ($motorista['telefone'] ?? ''),
    ];
    $dadosOriginaisPerfilMotorista = $dadosPerfilMotorista;
}

$servicosMotorista = [
    'reboque' => 'Reboque',
    'autocarro' => 'Aluguer de autocarro',
    'materiais' => 'Transporte de materiais',
];
$estadosMotorista = [
    'aceite' => 'Pedido aceite',
    'a_caminho' => 'A caminho da origem',
    'no_local' => 'Cheguei à origem',
    'em_curso' => 'Serviço iniciado',
    'concluido' => 'Serviço concluído',
];
$rotulosDetalhes = [
    'veiculo' => 'Veículo',
    'matricula' => 'Matrícula',
    'passageiros' => 'Passageiros',
    'carga' => 'Carga',
    'dimensoes' => 'Dimensões ou peso',
];

function escaparMotorista(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rotuloOfertaMotorista(string $estado, string $estadoPedido): string
{
    return match ($estado) {
        'recusado' => $estadoPedido === 'sem_motorista'
            ? 'Recusado — pedido sem motorista'
            : ($estadoPedido === 'a_procurar_motorista'
                ? 'Recusado — encaminhado a outro motorista'
                : 'Recusado'),
        'expirado' => $estadoPedido === 'sem_motorista'
            ? 'Prazo expirado — sem outro motorista elegível'
            : 'Prazo expirado — encaminhado ao próximo motorista',
        'substituido' => 'Atribuído a outro motorista',
        default => $estado,
    };
}

function escaparDetalhesMotorista(array $detalhes, array $rotulos): string
{
    $itens = [];
    foreach ($rotulos as $campo => $rotulo) {
        if (isset($detalhes[$campo]) && (is_string($detalhes[$campo]) || is_numeric($detalhes[$campo]))) {
            $valor = trim((string) $detalhes[$campo]);
            if ($valor !== '') {
                $itens[] = '<span><strong>' . escaparMotorista($rotulo) . ':</strong> '
                    . escaparMotorista($valor) . '</span>';
            }
        }
    }
    return implode('', $itens);
}

function telefoneMotoristaLink(string $telefone): string
{
    return preg_replace('/[^0-9+]/', '', $telefone) ?? '';
}

$estadoDisponibilidade = $viagensAtivas
    ? 'em_servico'
    : (string) ($motorista['disponibilidade'] ?? 'indisponivel');
$versaoMotorista = $motorista
    ? assinaturaPainelMotorista($estadoDisponibilidade, $viagensAtivas, $ofertasMotorista)
    : '';
$rotulosDisponibilidade = [
    'disponivel' => 'Disponível',
    'em_servico' => 'Em serviço',
    'indisponivel' => 'Indisponível',
];
$proximasEtapas = [
    'aceite' => ['a_caminho', 'A caminho'],
    'a_caminho' => ['no_local', 'Cheguei à origem'],
    'no_local' => ['em_curso', 'Iniciar serviço'],
    'em_curso' => ['concluido', 'Concluir serviço'],
];
$jsonMapa = $dadosMapa
    ? json_encode($dadosMapa, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
    : '';
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#162d3a">
    <meta name="description" content="Área reservada aos motoristas da Transporta.">
    <link rel="icon" href="./public/img/transporta-favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="./public/css/motorista.css?v=<?= filemtime(__DIR__ . '/public/css/motorista.css') ?>">
    <link rel="stylesheet" href="./public/css/navegacao.css">
    <?php if ($mapaConfigurado): ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
            integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <?php endif; ?>
    <title>Área do motorista | Transporta</title>
</head>

<body class="pagina-motorista" data-versao="<?= escaparMotorista($versaoMotorista) ?>">
    <a class="atalho-conteudo-motorista" href="#conteudo">Saltar para o conteúdo</a>
    <header class="cabecalho-motorista">
        <a class="marca-motorista" href="./motorista.php" aria-label="Transporta — área do motorista">
            <img src="./public/img/transporta-2.png" alt="">
            <span>transporta<span class="ponto-marca-motorista">.</span></span>
        </a>
        <?php if ($motorista): ?>
            <div class="acoes-cabecalho-motorista">
                <button class="botao-perfil-motorista" id="abrir-perfil-motorista" type="button"
                    aria-label="Abrir perfil do motorista" aria-haspopup="dialog">
                    <img src="./public/img/usuario.jpg" alt="">
                </button>
            </div>
        <?php else: ?>
            <a class="link-voltar-motorista" href="./login.php">Acesso de cliente</a>
        <?php endif; ?>
    </header>

    <main class="conteudo-motorista" id="conteudo">
        <?php if ($erroMotorista !== ''): ?>
            <div class="aviso-motorista aviso-erro-motorista" role="alert"><?= escaparMotorista($erroMotorista) ?></div>
        <?php endif; ?>
        <?php if ($mensagemMotorista !== ''): ?>
            <div class="aviso-motorista aviso-sucesso-motorista" role="status" aria-live="polite">
                <?= escaparMotorista($mensagemMotorista) ?>
            </div>
        <?php endif; ?>

        <?php if (!$motorista): ?>
            <section class="entrada-motorista" aria-labelledby="titulo-entrada-motorista">
                <h1 id="titulo-entrada-motorista">Acesso reservado</h1>
                <p>Inicie sessão pela <a href="./login.php">página de acesso da Transporta</a>.</p>
            </section>
        <?php else: ?>
            <section class="boas-vindas-motorista" aria-labelledby="titulo-boas-vindas">
                <div>
                    <p class="etiqueta-motorista"><span aria-hidden="true"></span> Área do motorista</p>
                    <h1 id="titulo-boas-vindas">Bom caminho, <?= escaparMotorista((string) $motorista['nome']) ?>.</h1>
                    <p>Consulte os pedidos compatíveis e mantenha o estado do serviço atualizado.</p>
                </div>
                <div class="estado-disponibilidade estado-<?= escaparMotorista($estadoDisponibilidade) ?>">
                    <span class="ponto-disponibilidade" aria-hidden="true"></span>
                    <span><?= escaparMotorista($rotulosDisponibilidade[$estadoDisponibilidade] ?? 'Indisponível') ?></span>
                </div>
            </section>

            <section class="painel-disponibilidade" aria-labelledby="titulo-disponibilidade">
                <div>
                    <p class="sobretitulo-motorista">Estado de trabalho</p>
                    <h2 id="titulo-disponibilidade">Disponibilidade</h2>
                    <p>
                        <?= $viagensAtivas
                            ? 'Tem uma viagem ativa. Conclua-a antes de receber outro serviço.'
                            : 'Fique disponível para receber ofertas compatíveis com o seu perfil e a sua viatura.' ?>
                    </p>
                </div>
                <div class="acoes-disponibilidade">
                    <?php if (!$viagensAtivas && $estadoDisponibilidade !== 'disponivel'): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= escaparMotorista((string) $_SESSION['csrf_motorista']) ?>">
                            <input type="hidden" name="acao" value="disponibilidade">
                            <input type="hidden" name="disponibilidade" value="disponivel">
                            <button class="botao-principal-motorista" type="submit">Ficar disponível</button>
                        </form>
                    <?php endif; ?>
                    <?php if (!$viagensAtivas && $estadoDisponibilidade === 'disponivel'): ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= escaparMotorista((string) $_SESSION['csrf_motorista']) ?>">
                            <input type="hidden" name="acao" value="disponibilidade">
                            <input type="hidden" name="disponibilidade" value="indisponivel">
                            <button class="botao-secundario-motorista" type="submit">Ficar indisponível</button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>

            <?php foreach ($viagensAtivas as $viagem): ?>
                <?php
                $detalhesViagem = detalhesDoPedidoMotorista((string) $viagem['detalhes']);
                $proximaEtapa = $proximasEtapas[$viagem['estado']] ?? null;
                $telefoneCliente = telefoneMotoristaLink((string) $viagem['cliente_telefone']);
                ?>
                <section class="cartao-viagem-ativa" aria-labelledby="titulo-viagem-<?= (int) $viagem['id'] ?>">
                    <div class="cabecalho-cartao-viagem">
                        <div>
                            <p class="sobretitulo-motorista">Viagem em curso · #<?= (int) $viagem['id'] ?></p>
                            <h2 id="titulo-viagem-<?= (int) $viagem['id'] ?>">
                                <?= escaparMotorista($servicosMotorista[$viagem['servico']] ?? 'Serviço de transporte') ?>
                            </h2>
                        </div>
                        <span class="etiqueta-estado-viagem"><?= escaparMotorista($estadosMotorista[$viagem['estado']] ?? $viagem['estado']) ?></span>
                    </div>

                    <div class="grelha-percurso-motorista">
                        <div class="ponto-percurso-motorista">
                            <span class="marcador-percurso marcador-origem" aria-hidden="true"></span>
                            <div><small>Origem</small><strong><?= escaparMotorista((string) $viagem['origem']) ?></strong></div>
                        </div>
                        <div class="linha-percurso-motorista" aria-hidden="true"></div>
                        <div class="ponto-percurso-motorista">
                            <span class="marcador-percurso marcador-destino" aria-hidden="true"></span>
                            <div><small>Destino</small><strong><?= escaparMotorista((string) $viagem['destino']) ?></strong></div>
                        </div>
                    </div>

                    <div class="grelha-informacao-viagem">
                        <div class="informacao-viagem">
                            <span class="rotulo-informacao-viagem">Data e hora</span>
                            <strong><?= escaparMotorista(date('d/m/Y · H:i', strtotime((string) $viagem['data_hora']))) ?></strong>
                        </div>
                        <div class="informacao-viagem informacao-cliente">
                            <span class="rotulo-informacao-viagem">Contacto do cliente</span>
                            <strong><?= escaparMotorista((string) $viagem['cliente_nome']) ?></strong>
                            <a href="tel:<?= escaparMotorista($telefoneCliente) ?>"><?= escaparMotorista((string) $viagem['cliente_telefone']) ?></a>
                        </div>
                        <div class="informacao-viagem informacao-detalhes">
                            <span class="rotulo-informacao-viagem">Detalhes do serviço</span>
                            <div class="lista-detalhes-motorista">
                                <?= escaparDetalhesMotorista($detalhesViagem, $rotulosDetalhes) ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($mapaConfigurado && $dadosMapa): ?>
                        <div class="mapa-motorista-conteudo">
                            <div id="mapa-viagem" class="mapa-viagem-motorista"
                                data-config-mapa="<?= escaparMotorista((string) $jsonMapa) ?>"
                                role="region" aria-label="Mapa com a origem e o destino da viagem"></div>
                            <p class="nota-mapa-motorista" id="estado-mapa-motorista" role="status">
                                Mapa da viagem. A origem e o destino correspondem às coordenadas fornecidas no pedido.
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="mapa-indisponivel-motorista" role="status">
                            <span aria-hidden="true">⌖</span>
                            <p><strong>Mapa não disponível</strong>As moradas da origem e do destino continuam visíveis acima.</p>
                        </div>
                    <?php endif; ?>

                    <?php if ($proximaEtapa): ?>
                        <form class="formulario-etapa-viagem" method="post">
                            <input type="hidden" name="csrf_token" value="<?= escaparMotorista((string) $_SESSION['csrf_motorista']) ?>">
                            <input type="hidden" name="acao" value="atualizar_viagem">
                            <input type="hidden" name="pedido_id" value="<?= (int) $viagem['id'] ?>">
                            <input type="hidden" name="estado" value="<?= escaparMotorista($proximaEtapa[0]) ?>">
                            <button class="botao-principal-motorista" type="submit">
                                <?= escaparMotorista($proximaEtapa[1]) ?> <span aria-hidden="true">↗</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>

            <section class="secao-ofertas-motorista" aria-labelledby="titulo-ofertas-motorista">
                <div class="cabecalho-secao-motorista">
                    <div>
                        <p class="sobretitulo-motorista">Pedidos compatíveis</p>
                        <h2 id="titulo-ofertas-motorista">Ofertas recebidas</h2>
                    </div>
                    <span class="contador-ofertas"><?= count(array_filter($ofertasMotorista, static fn(array $oferta): bool => $oferta['estado_oferta'] === 'pendente')) ?> disponíveis</span>
                </div>
                <p class="estado-atualizacao-motorista" id="estado-atualizacao-motorista" role="status" aria-live="polite">
                    Ofertas e estados atualizados automaticamente.
                </p>

                <?php
                $ofertasPendentes = array_filter(
                    $ofertasMotorista,
                    static fn(array $oferta): bool => $oferta['estado_oferta'] === 'pendente'
                );
                $ofertasAnteriores = array_filter(
                    $ofertasMotorista,
                    static fn(array $oferta): bool => $oferta['estado_oferta'] !== 'pendente'
                );
                ?>
                <?php if (!$ofertasPendentes): ?>
                    <div class="estado-vazio-motorista">
                        <span class="icone-vazio-motorista" aria-hidden="true">↗</span>
                        <h3>Sem novas ofertas por agora</h3>
                        <p>Quando estiver disponível, os pedidos compatíveis aparecerão aqui.</p>
                    </div>
                <?php else: ?>
                    <div class="grelha-ofertas-motorista">
                        <?php foreach ($ofertasPendentes as $oferta): ?>
                            <?php $detalhesOferta = detalhesDoPedidoMotorista((string) $oferta['detalhes']); ?>
                            <article class="cartao-oferta-motorista" data-oferta-id="<?= (int) $oferta['oferta_id'] ?>">
                                <div class="cabecalho-oferta-motorista">
                                    <div>
                                        <span class="etiqueta-oferta-pendente">Novo pedido</span>
                                        <h3><?= escaparMotorista($servicosMotorista[$oferta['servico']] ?? 'Serviço de transporte') ?></h3>
                                    </div>
                                    <span class="prazo-oferta-motorista" data-segundos-restantes="<?= (int) $oferta['segundos_restantes'] ?>">
                                        Responda em <strong><?= (int) $oferta['segundos_restantes'] ?>s</strong>
                                    </span>
                                </div>
                                <p class="percurso-oferta-motorista">
                                    <span><?= escaparMotorista((string) $oferta['origem']) ?></span>
                                    <span aria-hidden="true">→</span>
                                    <span><?= escaparMotorista((string) $oferta['destino']) ?></span>
                                </p>
                                <p class="data-oferta-motorista">
                                    <?= escaparMotorista(date('d/m/Y · H:i', strtotime((string) $oferta['data_hora']))) ?>
                                </p>
                                <div class="lista-detalhes-motorista">
                                    <?= escaparDetalhesMotorista($detalhesOferta, $rotulosDetalhes) ?>
                                </div>
                                <p class="nota-contacto-oferta">Os dados de contacto do cliente serão apresentados após aceitar o pedido.</p>
                                <div class="acoes-oferta-motorista">
                                    <form method="post">
                                        <input type="hidden" name="csrf_token" value="<?= escaparMotorista((string) $_SESSION['csrf_motorista']) ?>">
                                        <input type="hidden" name="acao" value="responder_oferta">
                                        <input type="hidden" name="oferta_id" value="<?= (int) $oferta['oferta_id'] ?>">
                                        <input type="hidden" name="resposta" value="recusar">
                                        <button class="botao-recusar-oferta" type="submit">Recusar</button>
                                    </form>
                                    <form method="post">
                                        <input type="hidden" name="csrf_token" value="<?= escaparMotorista((string) $_SESSION['csrf_motorista']) ?>">
                                        <input type="hidden" name="acao" value="responder_oferta">
                                        <input type="hidden" name="oferta_id" value="<?= (int) $oferta['oferta_id'] ?>">
                                        <input type="hidden" name="resposta" value="aceitar">
                                        <button class="botao-principal-motorista" type="submit" <?= $viagensAtivas ? 'disabled' : '' ?>>Aceitar pedido <span aria-hidden="true">↗</span></button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($ofertasAnteriores): ?>
                    <details class="historico-ofertas-motorista">
                        <summary>Pedidos recusados, expirados ou encaminhados</summary>
                        <ul>
                            <?php foreach ($ofertasAnteriores as $oferta): ?>
                                <li>
                                    <span>#<?= (int) $oferta['pedido_id'] ?> · <?= escaparMotorista($servicosMotorista[$oferta['servico']] ?? 'Transporte') ?></span>
                                    <strong class="estado-oferta-<?= escaparMotorista($oferta['estado_oferta']) ?>">
                                        <?= escaparMotorista(rotuloOfertaMotorista(
                                            (string) $oferta['estado_oferta'],
                                            (string) $oferta['estado_pedido']
                                        )) ?>
                                    </strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                <?php endif; ?>
            </section>

            <section class="secao-historico-motorista" aria-labelledby="titulo-historico-motorista">
                <div class="cabecalho-secao-motorista">
                    <div>
                        <p class="sobretitulo-motorista">Percurso profissional</p>
                        <h2 id="titulo-historico-motorista">Serviços concluídos</h2>
                    </div>
                </div>
                <?php if (!$historicoMotorista): ?>
                    <p class="texto-historico-vazio">Os serviços concluídos e os valores registados aparecerão aqui.</p>
                <?php else: ?>
                    <div class="tabela-historico-motorista">
                        <?php foreach ($historicoMotorista as $servicoConcluido): ?>
                            <article class="linha-historico-motorista">
                                <div>
                                    <strong><?= escaparMotorista($servicosMotorista[$servicoConcluido['servico']] ?? 'Transporte') ?> · #<?= (int) $servicoConcluido['id'] ?></strong>
                                    <span><?= escaparMotorista((string) $servicoConcluido['origem']) ?> → <?= escaparMotorista((string) $servicoConcluido['destino']) ?></span>
                                    <small><?= escaparMotorista(date('d/m/Y · H:i', strtotime((string) $servicoConcluido['data_hora']))) ?></small>
                                </div>
                                <div class="valor-registado-motorista">
                                    <span>Valor estimado registado</span>
                                    <strong>
                                        <?= $servicoConcluido['valor_estimado'] !== null
                                            ? escaparMotorista(number_format((float) $servicoConcluido['valor_estimado'], 2, ',', ' ')) . ' Kz'
                                            : 'Sem valor registado' ?>
                                    </strong>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <p class="nota-valores-motorista">Os valores apresentados são estimativas registadas pela equipa; não confirmam pagamentos nem correspondem a um cálculo de salário.</p>
            </section>
        <?php endif; ?>
    </main>

    <?php if ($motorista): ?>
        <dialog class="dialogo-perfil-motorista" id="dialogo-perfil-motorista" aria-labelledby="titulo-perfil-motorista">
            <div class="cabecalho-dialogo-perfil-motorista">
                <div class="identidade-perfil-motorista">
                    <button class="avatar-perfil-motorista" id="avatar-perfil-motorista" type="button"
                        aria-label="Escolher imagem de perfil">
                        <img id="imagem-perfil-motorista" src="./public/img/usuario.jpg" alt="Imagem do perfil">
                    </button>
                    <input type="file" id="ficheiro-avatar-motorista" accept="image/*" hidden>
                    <div>
                        <p>A sua conta</p>
                        <h2 id="titulo-perfil-motorista">O meu perfil</h2>
                    </div>
                </div>
                <button class="fechar-dialogo-perfil-motorista" id="fechar-perfil-motorista" type="button"
                    aria-label="Fechar">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form class="formulario-perfil-motorista" action="./motorista.php" method="post" id="formulario-perfil-motorista">
                <input type="hidden" name="acao" value="perfil">
                <input type="hidden" name="csrf_token" value="<?= escaparMotorista((string) $_SESSION['csrf_motorista']) ?>">
                <?php if ($mensagemPerfilMotorista !== ''): ?>
                    <div class="aviso-perfil-motorista aviso-perfil-sucesso-motorista" role="status" aria-live="polite">
                        <?= escaparMotorista($mensagemPerfilMotorista) ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($errosPerfilMotorista['geral'])): ?>
                    <div class="aviso-perfil-motorista aviso-perfil-erro-motorista" role="alert">
                        <?= escaparMotorista($errosPerfilMotorista['geral']) ?>
                    </div>
                <?php endif; ?>
                <div class="campo-perfil-motorista">
                    <label for="perfil-motorista-nome">Nome completo</label>
                    <input type="text" name="nome" id="perfil-motorista-nome"
                        value="<?= escaparMotorista((string) $dadosPerfilMotorista['nome']) ?>"
                        minlength="3" maxlength="120" autocomplete="name" required readonly
                        data-original="<?= escaparMotorista((string) $dadosOriginaisPerfilMotorista['nome']) ?>"
                        aria-invalid="<?= isset($errosPerfilMotorista['nome']) ? 'true' : 'false' ?>"
                        aria-describedby="erro-perfil-motorista-nome">
                    <?php if (isset($errosPerfilMotorista['nome'])): ?>
                        <span class="erro-perfil-motorista" id="erro-perfil-motorista-nome">
                            <?= escaparMotorista($errosPerfilMotorista['nome']) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="campo-perfil-motorista">
                    <label for="perfil-motorista-telefone">Número de telefone</label>
                    <input type="tel" name="telefone" id="perfil-motorista-telefone"
                        value="<?= escaparMotorista((string) $dadosPerfilMotorista['telefone']) ?>"
                        maxlength="16" autocomplete="tel" required readonly
                        data-original="<?= escaparMotorista((string) $dadosOriginaisPerfilMotorista['telefone']) ?>"
                        aria-invalid="<?= isset($errosPerfilMotorista['telefone']) ? 'true' : 'false' ?>"
                        aria-describedby="ajuda-perfil-motorista-telefone erro-perfil-motorista-telefone">
                    <span class="ajuda-perfil-motorista" id="ajuda-perfil-motorista-telefone">Inclua o indicativo do país.</span>
                    <?php if (isset($errosPerfilMotorista['telefone'])): ?>
                        <span class="erro-perfil-motorista" id="erro-perfil-motorista-telefone">
                            <?= escaparMotorista($errosPerfilMotorista['telefone']) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="acoes-perfil-motorista">
                    <button class="botao-perfil-editar-motorista" id="editar-perfil-motorista" type="button">Editar</button>
                    <button class="botao-perfil-cancelar-motorista" id="cancelar-perfil-motorista" type="button" hidden>Cancelar</button>
                    <button class="botao-perfil-salvar-motorista" type="submit" hidden>Salvar</button>
                </div>
            </form>
            <form class="formulario-sair-motorista" action="./motorista.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= escaparMotorista((string) $_SESSION['csrf_motorista']) ?>">
                <input type="hidden" name="acao" value="sair">
                <button class="botao-terminar-sessao-motorista" type="submit">Terminar sessão</button>
            </form>
        </dialog>
        <?php if ($mapaConfigurado): ?>
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
                integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <?php endif; ?>
        <script src="./public/js/motorista.js?v=<?= filemtime(__DIR__ . '/public/js/motorista.js') ?>" defer></script>
    <?php endif; ?>
</body>

</html>
