<?php
require_once __DIR__ . '/sessao.php';
iniciarSessaoSegura();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (empty($_SESSION['csrf_home'])) {
    $_SESSION['csrf_home'] = bin2hex(random_bytes(32));
}

$errosPedido = [];
$mensagemPedido = $_SESSION['mensagem_pedido'] ?? '';
unset($_SESSION['mensagem_pedido']);
$dadosPedido = [
    'servico' => 'reboque',
    'origem' => '',
    'destino' => '',
    'detalhes' => [],
];
$dadosPerfilCliente = [
    'nome_completo' => '',
    'telefone' => '',
];
$dadosOriginaisPerfil = [
    'nome_completo' => '',
    'telefone' => '',
];
$errosPerfil = [];
$mensagemPerfil = $_SESSION['mensagem_perfil'] ?? '';
unset($_SESSION['mensagem_perfil']);
$pedidosCliente = [];
$viagemAtiva = null;
$quantidadeNotificacoes = 0;
$mensagemNotificacoes = $_SESSION['mensagem_notificacoes'] ?? '';
$erroNotificacoes = $_SESSION['erro_notificacoes'] ?? '';
unset($_SESSION['mensagem_notificacoes'], $_SESSION['erro_notificacoes']);
$localizacaoCliente = null;
$localizacaoMotorista = null;
$erroPedidos = '';

function escaparHome(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
}

function valorPostHome(string $campo): string
{
    $valor = $_POST[$campo] ?? '';

    return is_string($valor) || is_numeric($valor) ? (string) $valor : '';
}

function respostaAssincronaHomeSolicitada(): bool
{
    $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
    $pedidoCom = (string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');

    return str_contains($accept, 'application/json')
        || strcasecmp($pedidoCom, 'XMLHttpRequest') === 0;
}

function responderJsonHome(bool $sucesso, string $mensagem, array $erros = [], bool $limparPedido = false): never
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'sucesso' => $sucesso,
        'mensagem' => $mensagem,
        'erros' => $erros,
        'limpar_pedido' => $limparPedido,
        'csrf_token' => $_SESSION['csrf_home'] ?? null,
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function estadoPedidoAceite(string $estado): bool
{
    return in_array($estado, ['aceite', 'a_caminho', 'no_local', 'em_curso'], true);
}

function nomeEstadoPedidoCliente(string $estado): string
{
    return [
        'pendente' => 'Pendente de análise',
        'a_procurar_motorista' => 'À procura de motorista',
        'aceite' => 'Aceite por motorista',
        'a_caminho' => 'Motorista a caminho',
        'no_local' => 'Motorista no local',
        'em_curso' => 'Serviço em curso',
        'concluido' => 'Concluído',
        'cancelado' => 'Cancelado',
        'sem_motorista' => 'Sem motorista disponível',
    ][$estado] ?? 'Estado em atualização';
}

function obterViagemAtivaCliente(PDO $pdo, int $clienteId): ?array
{
    $consulta = $pdo->prepare(
        'SELECT id, servico, origem, destino, estado, criado_em,
                gps_autorizado, latitude_cliente, longitude_cliente,
                latitude_motorista, longitude_motorista,
                motorista_partilha_localizacao
         FROM pedidos
         WHERE cliente_id = :cliente_id
           AND oculto_cliente = 0
           AND estado IN ("aceite", "a_caminho", "no_local", "em_curso")
         ORDER BY criado_em DESC, id DESC
         LIMIT 1'
    );
    $consulta->execute(['cliente_id' => $clienteId]);
    $viagem = $consulta->fetch(PDO::FETCH_ASSOC);

    return $viagem === false ? null : $viagem;
}

function pedidoPodeSerCanceladoCliente(string $estado): bool
{
    return in_array($estado, ['pendente', 'a_procurar_motorista'], true);
}

function pedidoPodeSerArquivadoCliente(string $estado): bool
{
    return in_array($estado, ['concluido', 'cancelado', 'sem_motorista'], true);
}

function clienteEstaAtivo(PDO $pdo, int $clienteId): bool
{
    $consulta = $pdo->prepare(
        'SELECT bloqueado FROM clientes WHERE id = :id LIMIT 1'
    );
    $consulta->execute(['id' => $clienteId]);
    $cliente = $consulta->fetch(PDO::FETCH_ASSOC);

    return $cliente !== false && (int) $cliente['bloqueado'] === 0;
}

function obterCorrespondenciasCredenciais(PDO $pdo, string $email, string $senha): array
{
    $consultas = [
        'administrador' => [
            'sql' => 'SELECT id, senha_hash FROM administradores WHERE email = :email LIMIT 1',
            'parametros' => [],
        ],
        'motorista' => [
            'sql' => 'SELECT id, senha_hash FROM motoristas WHERE email = :email AND estado = :estado LIMIT 1',
            'parametros' => ['estado' => 'ativo'],
        ],
        'cliente' => [
            'sql' => 'SELECT id, nome_completo, senha_hash FROM clientes
                      WHERE email = :email AND bloqueado = :bloqueado LIMIT 1',
            'parametros' => ['bloqueado' => 0],
        ],
    ];
    $correspondencias = [];

    foreach ($consultas as $perfil => $dadosConsulta) {
        $consulta = $pdo->prepare($dadosConsulta['sql']);
        $consulta->execute(['email' => $email] + $dadosConsulta['parametros']);
        $conta = $consulta->fetch(PDO::FETCH_ASSOC);

        if (
            $conta
            && password_verify($senha, (string) $conta['senha_hash'])
            && !($perfil === 'administrador' && hash_equals('12345678', $senha))
        ) {
            $correspondencias[$perfil] = $conta;
        }
    }

    return $correspondencias;
}

function criarTabelaPedidos(PDO $pdo): void
{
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
            estado VARCHAR(30) NOT NULL DEFAULT \'pendente\',
            latitude_motorista DECIMAL(10, 7) NULL,
            longitude_motorista DECIMAL(10, 7) NULL,
            motorista_partilha_localizacao TINYINT(1) NOT NULL DEFAULT 0,
            criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pedidos_cliente_criado (cliente_id, criado_em),
            CONSTRAINT fk_pedidos_cliente FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    if (!colunaExisteAdministracao($pdo, 'pedidos', 'oculto_cliente')) {
        $pdo->exec(
            'ALTER TABLE pedidos ADD COLUMN oculto_cliente TINYINT(1) NOT NULL DEFAULT 0'
        );
    }
}

require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/motorista.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['senha'])) {
    $tokenSessao = $_SESSION['csrf_home'] ?? '';
    $tokenRecebido = valorPostHome('csrf_token');
    if (!is_string($tokenSessao) || $tokenSessao === '' || !hash_equals($tokenSessao, $tokenRecebido)) {
        $_SESSION['erro_login'] = 'A sessão expirou. Atualize a página e tente novamente.';
        header('Location: ./login.php');
        exit;
    }

    $email = mb_strtolower(trim(valorPostHome('email')), 'UTF-8');
    $senha = valorPostHome('senha');

    try {
        require_once __DIR__ . '/conexao.php';
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        criarEstruturaAdministrativa($pdo);

        $correspondencias = obterCorrespondenciasCredenciais($pdo, $email, $senha);
        if (count($correspondencias) !== 1) {
            $_SESSION['erro_login'] = count($correspondencias) > 1
                ? 'Estas credenciais correspondem a mais de uma conta. Contacte a administração.'
                : 'E-mail ou senha inválidos, ou conta indisponível.';
            header('Location: ./login.php');
            exit;
        }

        $perfil = array_key_first($correspondencias);
        if ($perfil === 'administrador' && tentarLoginAdministrador($pdo, $email, $senha)) {
            header('Location: ./administrador.php');
            exit;
        }

        if ($perfil === 'motorista' && tentarLoginMotorista($pdo, $email, $senha)) {
            header('Location: ./motorista.php');
            exit;
        }

        if ($perfil !== 'cliente') {
            $_SESSION['erro_login'] = 'E-mail ou senha inválidos, ou conta indisponível.';
            header('Location: ./login.php');
            exit;
        }

        $cliente = $correspondencias['cliente'];
        session_regenerate_id(true);
        $_SESSION['cliente_id'] = (int) $cliente['id'];
        $_SESSION['cliente_nome'] = $cliente['nome_completo'];
        $_SESSION['csrf_home'] = bin2hex(random_bytes(32));
        unset(
            $_SESSION['administrador_id'],
            $_SESSION['administrador_nome'],
            $_SESSION['motorista_id'],
            $_SESSION['motorista_nome'],
            $_SESSION['csrf_motorista'],
            $_SESSION['csrf_admin']
        );
        header('Location: ./home.php');
        exit;
    } catch (PDOException $erro) {
        error_log($erro->getMessage());
        $_SESSION['erro_login'] = 'Não foi possível iniciar sessão agora. Tente novamente.';
        header('Location: ./login.php');
        exit;
    }
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['tipo_formulario'])
    && $_POST['tipo_formulario'] === 'terminar_sessao'
) {
    $tokenSessao = $_SESSION['csrf_home'] ?? '';
    $tokenRecebido = valorPostHome('csrf_token');

    if (!empty($_SESSION['administrador_id'])) {
        header('Location: ./administrador.php');
        exit;
    }

    if (!empty($_SESSION['motorista_id'])) {
        header('Location: ./motorista.php');
        exit;
    }

    if (
        empty($_SESSION['cliente_id'])
        || !is_string($tokenSessao)
        || $tokenSessao === ''
        || !hash_equals($tokenSessao, $tokenRecebido)
    ) {
        $_SESSION['erro_login'] = 'A sessão expirou. Atualize a página e tente novamente.';
        header('Location: ./login.php');
        exit;
    }

    unset(
        $_SESSION['cliente_id'],
        $_SESSION['cliente_nome'],
        $_SESSION['csrf_home']
    );
    session_regenerate_id(true);
    header('Location: ./login.php');
    exit;
}

if (!empty($_SESSION['administrador_id'])) {
    unset(
        $_SESSION['cliente_id'],
        $_SESSION['cliente_nome'],
        $_SESSION['motorista_id'],
        $_SESSION['motorista_nome'],
        $_SESSION['csrf_motorista']
    );
}

if (!empty($_SESSION['cliente_id'])) {
    try {
        require_once __DIR__ . '/conexao.php';
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        if (!clienteEstaAtivo($pdo, (int) $_SESSION['cliente_id'])) {
            unset(
                $_SESSION['cliente_id'],
                $_SESSION['cliente_nome'],
                $_SESSION['csrf_home']
            );
            session_regenerate_id(true);
            $_SESSION['erro_login'] = 'A sua conta não está disponível. Inicie sessão com uma conta ativa.';
            header('Location: ./login.php');
            exit;
        }

        $consultaPerfil = $pdo->prepare(
            'SELECT nome_completo, telefone FROM clientes WHERE id = :id AND bloqueado = 0 LIMIT 1'
        );
        $consultaPerfil->execute(['id' => (int) $_SESSION['cliente_id']]);
        $perfilCliente = $consultaPerfil->fetch(PDO::FETCH_ASSOC);
        if ($perfilCliente) {
            $dadosPerfilCliente = [
                'nome_completo' => (string) $perfilCliente['nome_completo'],
                'telefone' => (string) $perfilCliente['telefone'],
            ];
            $dadosOriginaisPerfil = $dadosPerfilCliente;
            $_SESSION['cliente_nome'] = $dadosPerfilCliente['nome_completo'];
        }
    } catch (PDOException $erro) {
        error_log($erro->getMessage());
        $_SESSION['erro_login'] = 'Não foi possível verificar a sua sessão. Tente novamente.';
        header('Location: ./login.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tipo_formulario']) && $_POST['tipo_formulario'] === 'perfil') {
    if (!hash_equals($_SESSION['csrf_home'], valorPostHome('csrf_token'))) {
        $errosPerfil['geral'] = 'A sessão expirou. Atualize a página e tente novamente.';
    } elseif (empty($_SESSION['cliente_id'])) {
        $_SESSION['erro_login'] = 'Inicie sessão para editar o seu perfil.';
        header('Location: ./login.php');
        exit;
    } else {
        $dadosPerfilCliente['nome_completo'] = preg_replace(
            '/\s+/u',
            ' ',
            trim(valorPostHome('nome_completo'))
        );
        $telefoneOriginal = trim(valorPostHome('telefone'));
        $telefoneFormatado = preg_match('/^\+?[0-9][0-9\s().-]*$/D', $telefoneOriginal) === 1;
        $dadosPerfilCliente['telefone'] = $telefoneFormatado
            ? preg_replace('/[^0-9+]/', '', $telefoneOriginal)
            : $telefoneOriginal;

        if (
            mb_strlen($dadosPerfilCliente['nome_completo'], 'UTF-8') < 3 ||
            mb_strlen($dadosPerfilCliente['nome_completo'], 'UTF-8') > 120
        ) {
            $errosPerfil['nome_completo'] = 'Informe um nome com 3 a 120 caracteres.';
        }
        if (!preg_match('/^\+?[0-9]{7,15}$/D', $dadosPerfilCliente['telefone'])) {
            $errosPerfil['telefone'] = 'Informe um telefone com código do país e 7 a 15 dígitos.';
        }

        if (!$errosPerfil) {
            try {
                require_once __DIR__ . '/conexao.php';
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $atualizarPerfil = $pdo->prepare(
                    'UPDATE clientes
                     SET nome_completo = :nome_completo, telefone = :telefone
                     WHERE id = :id AND bloqueado = 0'
                );
                $atualizarPerfil->execute([
                    'nome_completo' => $dadosPerfilCliente['nome_completo'],
                    'telefone' => $dadosPerfilCliente['telefone'],
                    'id' => (int) $_SESSION['cliente_id'],
                ]);

                if ($atualizarPerfil->rowCount() !== 1) {
                    $consultaAtual = $pdo->prepare(
                        'SELECT id FROM clientes
                         WHERE id = :id AND bloqueado = 0
                         AND nome_completo = :nome_completo
                         AND telefone = :telefone
                         LIMIT 1'
                    );
                    $consultaAtual->execute([
                        'id' => (int) $_SESSION['cliente_id'],
                        'nome_completo' => $dadosPerfilCliente['nome_completo'],
                        'telefone' => $dadosPerfilCliente['telefone'],
                    ]);
                    if (!$consultaAtual->fetch()) {
                        throw new RuntimeException('Não foi possível confirmar a atualização do perfil.');
                    }
                }

                $_SESSION['cliente_nome'] = $dadosPerfilCliente['nome_completo'];
                $_SESSION['mensagem_perfil'] = 'Perfil atualizado com sucesso.';
                $_SESSION['csrf_home'] = bin2hex(random_bytes(32));
                header('Location: ./home.php');
                exit;
            } catch (PDOException | RuntimeException $erro) {
                error_log($erro->getMessage());
                $errosPerfil['geral'] = 'Não foi possível guardar as alterações agora. Tente novamente.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tipo_formulario']) && $_POST['tipo_formulario'] === 'pedido') {
    if (!hash_equals($_SESSION['csrf_home'], valorPostHome('csrf_token'))) {
        $errosPedido['geral'] = 'A sessão expirou. Atualize a página e tente novamente.';
    } elseif (empty($_SESSION['cliente_id'])) {
        $_SESSION['erro_login'] = 'Inicie sessão para enviar o seu pedido.';
        header('Location: ./login.php');
        exit;
    } else {
        $servicosValidos = ['reboque', 'autocarro', 'materiais'];
        $dadosPedido['servico'] = valorPostHome('servico');
        $dadosPedido['origem'] = trim(valorPostHome('origem'));
        $dadosPedido['destino'] = trim(valorPostHome('destino'));

        if (!in_array($dadosPedido['servico'], $servicosValidos, true)) {
            $errosPedido['servico'] = 'Escolha um dos serviços disponíveis.';
        }
        if (mb_strlen($dadosPedido['origem'], 'UTF-8') < 3 || mb_strlen($dadosPedido['origem'], 'UTF-8') > 255) {
            $errosPedido['origem'] = 'Indique uma origem com 3 a 255 caracteres.';
        }
        if (mb_strlen($dadosPedido['destino'], 'UTF-8') < 3 || mb_strlen($dadosPedido['destino'], 'UTF-8') > 255) {
            $errosPedido['destino'] = 'Indique um destino com 3 a 255 caracteres.';
        }
        $origemLatitude = trim(valorPostHome('origem_latitude'));
        $origemLongitude = trim(valorPostHome('origem_longitude'));
        if (
            !is_numeric($origemLatitude) ||
            !is_numeric($origemLongitude) ||
            (float) $origemLatitude < -90 ||
            (float) $origemLatitude > 90 ||
            (float) $origemLongitude < -180 ||
            (float) $origemLongitude > 180
        ) {
            $errosPedido['origem'] = 'Selecione uma sugestão válida para a origem.';
        }
        $destinoLatitude = trim(valorPostHome('destino_latitude'));
        $destinoLongitude = trim(valorPostHome('destino_longitude'));
        if (
            !is_numeric($destinoLatitude) ||
            !is_numeric($destinoLongitude) ||
            (float) $destinoLatitude < -90 ||
            (float) $destinoLatitude > 90 ||
            (float) $destinoLongitude < -180 ||
            (float) $destinoLongitude > 180
        ) {
            $errosPedido['destino'] = 'Selecione uma sugestão válida para o destino.';
        }
        $geometriaRota = validarGeometriaRotaMotorista(valorPostHome('rota_geojson'));
        if ($geometriaRota === null) {
            $errosPedido['geral'] = 'Calcule uma rota válida antes de enviar o pedido.';
        }
        if (valorPostHome('opcao_transporte') !== 'analise') {
            $errosPedido['opcao_transporte'] = 'Selecione a opção de pedido de orçamento.';
        }

        $detalhes = [];
        if ($dadosPedido['servico'] === 'reboque') {
            $detalhes['veiculo'] = trim(valorPostHome('veiculo'));
            $detalhes['matricula'] = trim(valorPostHome('matricula'));
            if ($detalhes['veiculo'] === '' || mb_strlen($detalhes['veiculo'], 'UTF-8') > 120) {
                $errosPedido['detalhes'] = 'Indique a marca e o modelo do veículo avariado.';
            }
            if (mb_strlen($detalhes['matricula'], 'UTF-8') > 30) {
                $errosPedido['detalhes'] = 'A matrícula deve ter no máximo 30 caracteres.';
            }
        } elseif ($dadosPedido['servico'] === 'autocarro') {
            $numeroPassageiros = valorPostHome('passageiros');
            $passageiros = filter_var($numeroPassageiros, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 100],
            ]);
            $detalhes['passageiros'] = $passageiros === false ? $numeroPassageiros : $passageiros;
            if ($passageiros === false) {
                $errosPedido['detalhes'] = 'Indique um número de passageiros entre 1 e 100.';
            }
        } elseif ($dadosPedido['servico'] === 'materiais') {
            $detalhes['carga'] = trim(valorPostHome('carga'));
            $detalhes['dimensoes'] = trim(valorPostHome('dimensoes'));
            if ($detalhes['carga'] === '' || mb_strlen($detalhes['carga'], 'UTF-8') > 1000) {
                $errosPedido['detalhes'] = 'Descreva a carga em até 1000 caracteres.';
            }
            if (mb_strlen($detalhes['dimensoes'], 'UTF-8') > 120) {
                $errosPedido['detalhes'] = 'As dimensões ou o peso devem ter no máximo 120 caracteres.';
            }
        }
        $dadosPedido['detalhes'] = $detalhes;

        $gpsAutorizado = valorPostHome('gps_autorizado') === '1';
        $latitude = trim(valorPostHome('latitude_cliente'));
        $longitude = trim(valorPostHome('longitude_cliente'));
        $temCoordenadas = $latitude !== '' || $longitude !== '';
        if ($temCoordenadas && (
            !$gpsAutorizado ||
            !is_numeric($latitude) ||
            !is_numeric($longitude) ||
            (float) $latitude < -90 ||
            (float) $latitude > 90 ||
            (float) $longitude < -180 ||
            (float) $longitude > 180
        )) {
            $errosPedido['geral'] = 'A localização só pode ser enviada após a sua autorização e com coordenadas válidas.';
        }

        if ($errosPedido && respostaAssincronaHomeSolicitada()) {
            responderJsonHome(false, 'Não foi possível enviar o pedido. Corrija os campos indicados.', $errosPedido, false);
        }

        if (!$errosPedido) {
            try {
                require_once __DIR__ . '/conexao.php';
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                criarTabelaPedidos($pdo);
                criarEstruturaMotorista($pdo);
                $pdo->beginTransaction();
                try {
                    $bloquearCliente = $pdo->prepare(
                        'SELECT id
                         FROM clientes
                         WHERE id = :id AND bloqueado = 0
                         FOR UPDATE'
                    );
                    $bloquearCliente->execute(['id' => (int) $_SESSION['cliente_id']]);
                    if (!$bloquearCliente->fetch()) {
                        throw new InvalidArgumentException('A sua conta não está disponível para criar pedidos.');
                    }

                    $viagemAtiva = obterViagemAtivaCliente($pdo, (int) $_SESSION['cliente_id']);
                    if ($viagemAtiva !== null) {
                        throw new InvalidArgumentException(
                            'Não pode criar um novo pedido enquanto tiver uma viagem em curso (' .
                            nomeEstadoPedidoCliente((string) $viagemAtiva['estado']) .
                            '). Aguarde a conclusão ou o cancelamento da viagem atual.'
                        );
                    }

                    $inserirPedido = $pdo->prepare(
                        'INSERT INTO pedidos
                        (
                            cliente_id, servico, origem, destino, data_hora, detalhes,
                            origem_latitude, origem_longitude, destino_latitude, destino_longitude,
                            rota_geojson, latitude_cliente, longitude_cliente, gps_autorizado
                        )
                        VALUES
                        (
                            :cliente_id, :servico, :origem, :destino, NOW(), :detalhes,
                            :origem_latitude, :origem_longitude, :destino_latitude, :destino_longitude,
                            :rota_geojson, :latitude_cliente, :longitude_cliente, :gps_autorizado
                        )'
                    );
                    $inserirPedido->execute([
                        'cliente_id' => (int) $_SESSION['cliente_id'],
                        'servico' => $dadosPedido['servico'],
                        'origem' => $dadosPedido['origem'],
                        'destino' => $dadosPedido['destino'],
                        'detalhes' => json_encode($detalhes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'origem_latitude' => $origemLatitude,
                        'origem_longitude' => $origemLongitude,
                        'destino_latitude' => $destinoLatitude,
                        'destino_longitude' => $destinoLongitude,
                        'rota_geojson' => json_encode($geometriaRota, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                        'latitude_cliente' => $gpsAutorizado && $temCoordenadas ? $latitude : null,
                        'longitude_cliente' => $gpsAutorizado && $temCoordenadas ? $longitude : null,
                        'gps_autorizado' => $gpsAutorizado && $temCoordenadas ? 1 : 0,
                    ]);

                    $pedidoId = (int) $pdo->lastInsertId();
                    $ofertaCriada = atribuirPrimeiraOfertaMotorista($pdo, $pedidoId);
                    $pdo->commit();
                } catch (Throwable $erro) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    throw $erro;
                }

                $mensagemPedido = $ofertaCriada
                    ? 'Pedido enviado. O primeiro motorista elegível tem 60 segundos para responder; o orçamento será confirmado pela equipa.'
                    : 'Pedido enviado, mas não há motorista elegível disponível neste momento.';
                $_SESSION['mensagem_pedido'] = $mensagemPedido;
                $_SESSION['csrf_home'] = bin2hex(random_bytes(32));
                if (respostaAssincronaHomeSolicitada()) {
                    responderJsonHome(true, $mensagemPedido, [], true);
                }
                header('Location: ./home.php');
                exit;
            } catch (InvalidArgumentException $erro) {
                error_log($erro->getMessage());
                $errosPedido['geral'] = $erro->getMessage();
                if (respostaAssincronaHomeSolicitada()) {
                    responderJsonHome(false, $erro->getMessage(), $errosPedido, false);
                }
            } catch (PDOException | JsonException $erro) {
                error_log($erro->getMessage());
                $errosPedido['geral'] = 'Não foi possível guardar o pedido agora. Tente novamente.';
                if (respostaAssincronaHomeSolicitada()) {
                    responderJsonHome(false, $errosPedido['geral'], $errosPedido, false);
                }
            }
        }
    }
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['tipo_formulario'])
    && $_POST['tipo_formulario'] === 'acao_pedido'
) {
    $tokenSessao = $_SESSION['csrf_home'] ?? '';
    $tokenRecebido = valorPostHome('csrf_token');

    if (
        empty($_SESSION['cliente_id'])
        || !is_string($tokenSessao)
        || $tokenSessao === ''
        || !hash_equals($tokenSessao, $tokenRecebido)
    ) {
        $_SESSION['erro_notificacoes'] = 'Não foi possível autorizar esta ação. Atualize a página e tente novamente.';
        header('Location: ./home.php');
        exit;
    }

    $pedidoId = filter_var(
        $_POST['pedido_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $acao = valorPostHome('acao');

    if ($pedidoId === false || !in_array($acao, ['cancelar', 'arquivar'], true)) {
        $_SESSION['erro_notificacoes'] = 'A ação solicitada é inválida.';
        header('Location: ./home.php');
        exit;
    }

    try {
        require_once __DIR__ . '/conexao.php';
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        criarEstruturaMotorista($pdo);
        criarTabelaPedidos($pdo);

        $pdo->beginTransaction();
        $bloquearPedido = $pdo->prepare(
            'SELECT id, estado, motorista_id
             FROM pedidos
             WHERE id = :id AND cliente_id = :cliente_id
             FOR UPDATE'
        );
        $bloquearPedido->execute([
            'id' => (int) $pedidoId,
            'cliente_id' => (int) $_SESSION['cliente_id'],
        ]);
        $pedido = $bloquearPedido->fetch(PDO::FETCH_ASSOC);

        if (!$pedido) {
            throw new InvalidArgumentException('Este pedido não pertence à sua conta.');
        }

        $estadoAtual = (string) $pedido['estado'];

        if ($acao === 'cancelar') {
            if (!pedidoPodeSerCanceladoCliente($estadoAtual)) {
                throw new InvalidArgumentException('Este pedido já não pode ser cancelado.');
            }

            $atualizarPedido = $pdo->prepare(
                'UPDATE pedidos SET estado = :novo_estado
                 WHERE id = :id AND cliente_id = :cliente_id'
            );
            $atualizarPedido->execute([
                'novo_estado' => 'cancelado',
                'id' => (int) $pedidoId,
                'cliente_id' => (int) $_SESSION['cliente_id'],
            ]);

            $cancelarOfertas = $pdo->prepare(
                'UPDATE ofertas_pedidos
                 SET estado = :novo_estado, resposta_em = NOW()
                 WHERE pedido_id = :pedido_id AND estado = :estado_atual'
            );
            $cancelarOfertas->execute([
                'novo_estado' => 'cancelado',
                'pedido_id' => (int) $pedidoId,
                'estado_atual' => 'pendente',
            ]);

            registarAlteracaoEstadoPedido(
                $pdo,
                (int) $pedidoId,
                null,
                $estadoAtual,
                'cancelado'
            );
            $_SESSION['mensagem_notificacoes'] = 'Pedido cancelado com sucesso.';
        } else {
            if (!pedidoPodeSerArquivadoCliente($estadoAtual)) {
                throw new InvalidArgumentException('Este pedido ainda não pode ser arquivado.');
            }

            $arquivarPedido = $pdo->prepare(
                'UPDATE pedidos SET oculto_cliente = 1
                 WHERE id = :id AND cliente_id = :cliente_id'
            );
            $arquivarPedido->execute([
                'id' => (int) $pedidoId,
                'cliente_id' => (int) $_SESSION['cliente_id'],
            ]);
            $_SESSION['mensagem_notificacoes'] = 'Pedido arquivado da sua área de notificações.';
        }

        $pdo->commit();
    } catch (Throwable $erro) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($erro->getMessage());
        $_SESSION['erro_notificacoes'] =
            $erro instanceof InvalidArgumentException
                ? $erro->getMessage()
                : 'Não foi possível atualizar o pedido agora. Tente novamente.';
    }

    $_SESSION['csrf_home'] = bin2hex(random_bytes(32));
    header('Location: ./home.php');
    exit;
}

if (!empty($_SESSION['cliente_id'])) {
    try {
        require_once __DIR__ . '/conexao.php';
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        criarEstruturaMotorista($pdo);
        processarFilaMotoristas($pdo);
        criarTabelaPedidos($pdo);
        $consultaPedidos = $pdo->prepare(
            'SELECT id, servico, origem, destino, data_hora, estado, gps_autorizado,
                latitude_cliente, longitude_cliente, latitude_motorista, longitude_motorista,
                motorista_partilha_localizacao, criado_em
            FROM pedidos
            WHERE cliente_id = :cliente_id
                AND oculto_cliente = 0
            ORDER BY CASE WHEN estado IN (\'aceite\', \'a_caminho\', \'no_local\', \'em_curso\') THEN 0 ELSE 1 END,
                criado_em DESC
            LIMIT 10'
        );
        $consultaPedidos->execute(['cliente_id' => (int) $_SESSION['cliente_id']]);
        $pedidosCliente = $consultaPedidos->fetchAll(PDO::FETCH_ASSOC);

        $contarNotificacoes = $pdo->prepare(
            'SELECT COUNT(*)
             FROM pedidos
             WHERE cliente_id = :cliente_id
               AND oculto_cliente = 0
               AND estado IN (
                   "pendente", "a_procurar_motorista", "aceite",
                   "a_caminho", "no_local", "em_curso"
               )'
        );
        $contarNotificacoes->execute(['cliente_id' => (int) $_SESSION['cliente_id']]);
        $quantidadeNotificacoes = (int) $contarNotificacoes->fetchColumn();

        $viagemAtiva = obterViagemAtivaCliente($pdo, (int) $_SESSION['cliente_id']);
        $pedidoMapa = $viagemAtiva;
        if ($pedidoMapa) {
            if (
                (int) $pedidoMapa['gps_autorizado'] === 1 &&
                $pedidoMapa['latitude_cliente'] !== null &&
                $pedidoMapa['longitude_cliente'] !== null
            ) {
                $localizacaoCliente = [
                    'latitude' => (float) $pedidoMapa['latitude_cliente'],
                    'longitude' => (float) $pedidoMapa['longitude_cliente'],
                ];
            }
            if (
                estadoPedidoAceite($pedidoMapa['estado']) &&
                (int) $pedidoMapa['motorista_partilha_localizacao'] === 1 &&
                $pedidoMapa['latitude_motorista'] !== null &&
                $pedidoMapa['longitude_motorista'] !== null
            ) {
                $localizacaoMotorista = [
                    'latitude' => (float) $pedidoMapa['latitude_motorista'],
                    'longitude' => (float) $pedidoMapa['longitude_motorista'],
                ];
            }
        }
    } catch (PDOException $erro) {
        error_log($erro->getMessage());
        $erroPedidos = 'Não foi possível carregar os seus pedidos. Tente novamente mais tarde.';
    }
}

$estadosPedido = [
    'pendente' => 'Pendente de análise',
    'a_procurar_motorista' => 'À procura de motorista',
    'aceite' => 'Aceite por motorista',
    'a_caminho' => 'Motorista a caminho',
    'no_local' => 'Motorista no local',
    'em_curso' => 'Serviço em curso',
    'concluido' => 'Concluído',
    'cancelado' => 'Cancelado',
    'sem_motorista' => 'Sem motorista disponível',
];
$servicosPedido = [
    'reboque' => 'Reboque',
    'autocarro' => 'Aluguer de autocarro',
    'materiais' => 'Transporte de materiais',
];
