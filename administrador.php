<?php
require_once __DIR__ . '/model/admin.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

exigirAdministrador();

$pdo = null;
$bancoDisponivel = false;
try {
    require_once __DIR__ . '/model/conexao.php';
    if (!($pdo instanceof PDO)) {
        throw new PDOException('A conexão com a base de dados não foi inicializada.');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    criarEstruturaAdministrativa($pdo);
    $bancoDisponivel = true;
} catch (PDOException $erroBanco) {
    error_log($erroBanco->getMessage());
}

if (empty($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
}

$secao = (string) ($_GET['secao'] ?? 'painel');
$secoesValidas = ['painel', 'clientes', 'motoristas', 'viaturas', 'pedidos'];
if (!in_array($secao, $secoesValidas, true)) {
    $secao = 'painel';
}

$mensagem = $_SESSION['mensagem_admin'] ?? '';
$erro = $_SESSION['erro_admin'] ?? '';
unset($_SESSION['mensagem_admin'], $_SESSION['erro_admin']);
if (!$bancoDisponivel && $erro === '') {
    $erro = 'A base de dados está indisponível. Os dados administrativos não podem ser carregados.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tokenSessao = $_SESSION['csrf_admin'] ?? '';
    $tokenRecebido = valorPostAdministracao('csrf_token');
    if (!is_string($tokenSessao) || $tokenSessao === '' || !hash_equals($tokenSessao, $tokenRecebido)) {
        $_SESSION['erro_admin'] = 'A sessão expirou. Atualize a página e tente novamente.';
        header('Location: ./administrador.php?secao=' . urlencode($secao));
        exit;
    }

    $acao = valorPostAdministracao('acao');
    if (!($pdo instanceof PDO) && $acao !== 'sair') {
        $_SESSION['erro_admin'] = 'A base de dados está indisponível. Tente novamente mais tarde.';
        header('Location: ./administrador.php?secao=' . urlencode($secao));
        exit;
    }

    try {
        if ($acao === 'sair') {
            unset(
                $_SESSION['administrador_id'],
                $_SESSION['administrador_nome'],
                $_SESSION['cliente_id'],
                $_SESSION['cliente_nome'],
                $_SESSION['motorista_id'],
                $_SESSION['motorista_nome'],
                $_SESSION['csrf_motorista'],
                $_SESSION['csrf_admin'],
                $_SESSION['csrf_home']
            );
            session_regenerate_id(true);
            header('Location: ./login.php');
            exit;
        }

        if ($acao === 'bloquear_cliente') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $bloqueado = valorPostAdministracao('bloqueado') === '1' ? 1 : 0;
            if (!$id) {
                throw new InvalidArgumentException('Cliente inválido.');
            }
            $consulta = $pdo->prepare('UPDATE clientes SET bloqueado = :bloqueado WHERE id = :id');
            $consulta->execute(['bloqueado' => $bloqueado, 'id' => $id]);
            $_SESSION['mensagem_admin'] = $bloqueado ? 'Cliente bloqueado.' : 'Cliente desbloqueado.';
        }

        if ($acao === 'criar_motorista') {
            $nome = trim(valorPostAdministracao('nome'));
            $email = mb_strtolower(trim(valorPostAdministracao('email')), 'UTF-8');
            $telefone = preg_replace('/[^0-9+]/', '', trim(valorPostAdministracao('telefone')));
            $senha = valorPostAdministracao('senha');
            $disponibilidade = valorPostAdministracao('disponibilidade');
            if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120) throw new InvalidArgumentException('Informe um nome válido para o motorista.');
            if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Informe um e-mail válido.');
            if (!preg_match('/^\+?[0-9]{7,15}$/D', $telefone)) throw new InvalidArgumentException('Informe um telefone válido.');
            if (strlen($senha) < 8 || strlen($senha) > 72) throw new InvalidArgumentException('A senha deve ter entre 8 e 72 bytes.');
            if (!in_array($disponibilidade, ['disponivel', 'em_servico', 'indisponivel'], true)) throw new InvalidArgumentException('Disponibilidade inválida.');

            $consulta = $pdo->prepare('INSERT INTO motoristas (nome, email, telefone, senha_hash, disponibilidade) VALUES (:nome, :email, :telefone, :senha, :disponibilidade)');
            $consulta->execute([
                'nome' => $nome,
                'email' => $email,
                'telefone' => $telefone,
                'senha' => password_hash($senha, PASSWORD_DEFAULT),
                'disponibilidade' => $disponibilidade,
            ]);
            $_SESSION['mensagem_admin'] = 'Motorista criado.';
        }

        if ($acao === 'editar_motorista') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $nome = trim(valorPostAdministracao('nome'));
            $email = mb_strtolower(trim(valorPostAdministracao('email')), 'UTF-8');
            $telefone = preg_replace('/[^0-9+]/', '', trim(valorPostAdministracao('telefone')));
            $disponibilidade = valorPostAdministracao('disponibilidade');
            if (
                !$id
                || mb_strlen($nome) < 3
                || mb_strlen($nome) > 120
                || strlen($email) > 254
                || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || !preg_match('/^\+?[0-9]{7,15}$/D', $telefone)
            ) throw new InvalidArgumentException('Dados do motorista inválidos.');
            if (!in_array($disponibilidade, ['disponivel', 'em_servico', 'indisponivel'], true)) throw new InvalidArgumentException('Disponibilidade inválida.');
            $consulta = $pdo->prepare('UPDATE motoristas SET nome = :nome, email = :email, telefone = :telefone, disponibilidade = :disponibilidade WHERE id = :id');
            $consulta->execute(['nome' => $nome, 'email' => $email, 'telefone' => $telefone, 'disponibilidade' => $disponibilidade, 'id' => $id]);
            $_SESSION['mensagem_admin'] = 'Motorista atualizado.';
        }

        if ($acao === 'desativar_motorista') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $estado = valorPostAdministracao('estado') === 'ativo' ? 'ativo' : 'inativo';
            if (!$id) throw new InvalidArgumentException('Motorista inválido.');
            $consulta = $pdo->prepare('UPDATE motoristas SET estado = :estado, disponibilidade = CASE WHEN :estado = "inativo" THEN "indisponivel" ELSE disponibilidade END WHERE id = :id');
            $consulta->execute(['estado' => $estado, 'id' => $id]);
            $_SESSION['mensagem_admin'] = $estado === 'inativo' ? 'Motorista desativado. O histórico foi preservado.' : 'Motorista reativado.';
        }

        if ($acao === 'criar_viatura') {
            $motorista = filter_input(INPUT_POST, 'motorista_id', FILTER_VALIDATE_INT);
            $tipo = trim(valorPostAdministracao('tipo'));
            $matricula = mb_strtoupper(trim(valorPostAdministracao('matricula')), 'UTF-8');
            $capacidade = trim(valorPostAdministracao('capacidade'));
            $caracteristicas = trim(valorPostAdministracao('caracteristicas'));
            $motorista = validarMotoristaAtivoAdministracao($pdo, filter_input(INPUT_POST, 'motorista_id', FILTER_VALIDATE_INT));
            if (!in_array($tipo, ['reboque', 'autocarro', 'materiais'], true)) throw new InvalidArgumentException('Tipo de viatura inválido.');
            if ($matricula === '' || mb_strlen($matricula) > 30 || $capacidade === '' || mb_strlen($capacidade) > 120 || mb_strlen($caracteristicas) > 1000) throw new InvalidArgumentException('Informe matrícula, capacidade e características válidas.');
            $consulta = $pdo->prepare('INSERT INTO viaturas (motorista_id, tipo, matricula, capacidade, caracteristicas) VALUES (:motorista, :tipo, :matricula, :capacidade, :caracteristicas)');
            $consulta->execute(['motorista' => $motorista, 'tipo' => $tipo, 'matricula' => $matricula, 'capacidade' => $capacidade, 'caracteristicas' => $caracteristicas]);
            $_SESSION['mensagem_admin'] = 'Viatura criada.';
        }

        if ($acao === 'editar_viatura') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $motorista = filter_input(INPUT_POST, 'motorista_id', FILTER_VALIDATE_INT);
            $tipo = trim(valorPostAdministracao('tipo'));
            $matricula = mb_strtoupper(trim(valorPostAdministracao('matricula')), 'UTF-8');
            $capacidade = trim(valorPostAdministracao('capacidade'));
            $caracteristicas = trim(valorPostAdministracao('caracteristicas'));
            $motorista = validarMotoristaAtivoAdministracao($pdo, filter_input(INPUT_POST, 'motorista_id', FILTER_VALIDATE_INT));
            if (
                !$id
                || !in_array($tipo, ['reboque', 'autocarro', 'materiais'], true)
                || $matricula === ''
                || mb_strlen($matricula) > 30
                || $capacidade === ''
                || mb_strlen($capacidade) > 120
                || mb_strlen($caracteristicas) > 1000
            ) throw new InvalidArgumentException('Dados da viatura inválidos.');
            $consulta = $pdo->prepare('UPDATE viaturas SET motorista_id = :motorista, tipo = :tipo, matricula = :matricula, capacidade = :capacidade, caracteristicas = :caracteristicas WHERE id = :id');
            $consulta->execute(['motorista' => $motorista, 'tipo' => $tipo, 'matricula' => $matricula, 'capacidade' => $capacidade, 'caracteristicas' => $caracteristicas, 'id' => $id]);
            $_SESSION['mensagem_admin'] = 'Viatura atualizada.';
        }

        if ($acao === 'desativar_viatura') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $estado = valorPostAdministracao('estado') === 'ativo' ? 'ativo' : 'inativo';
            if (!$id) throw new InvalidArgumentException('Viatura inválida.');
            $consulta = $pdo->prepare('UPDATE viaturas SET estado = :estado WHERE id = :id');
            $consulta->execute(['estado' => $estado, 'id' => $id]);
            $_SESSION['mensagem_admin'] = $estado === 'inativo' ? 'Viatura desativada. O histórico foi preservado.' : 'Viatura reativada.';
        }

        if ($acao === 'atualizar_pedido') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $estado = valorPostAdministracao('estado');
            $estados = ['pendente', 'a_procurar_motorista', 'aceite', 'a_caminho', 'no_local', 'em_curso', 'concluido', 'cancelado', 'sem_motorista'];
            $motorista = validarMotoristaAtivoAdministracao($pdo, filter_input(INPUT_POST, 'motorista_id', FILTER_VALIDATE_INT));
            $valor = valorPostAdministracao('valor_estimado');
            $valorEstimado = $valor === '' ? null : filter_var($valor, FILTER_VALIDATE_FLOAT);
            if (
                !$id
                || !in_array($estado, $estados, true)
                || $valorEstimado === false
                || ($valorEstimado !== null && (!is_finite((float) $valorEstimado) || (float) $valorEstimado < 0))
            ) throw new InvalidArgumentException('Dados do pedido inválidos.');
            $consulta = $pdo->prepare('UPDATE pedidos SET estado = :estado, motorista_id = :motorista, valor_estimado = :valor, aceite_em = CASE WHEN :estado IN ("aceite", "a_caminho", "no_local", "em_curso", "concluido") THEN COALESCE(aceite_em, NOW()) ELSE aceite_em END WHERE id = :id');
            $consulta->execute(['estado' => $estado, 'motorista' => $motorista ?: null, 'valor' => $valorEstimado, 'id' => $id]);
            $_SESSION['mensagem_admin'] = 'Pedido atualizado.';
        }

        header('Location: ./administrador.php?secao=' . urlencode($secao));
        exit;
    } catch (PDOException $erroBanco) {
        error_log($erroBanco->getMessage());
        $_SESSION['erro_admin'] = 'Não foi possível concluir a ação. Verifique os dados e tente novamente.';
    } catch (InvalidArgumentException $erroAcao) {
        $_SESSION['erro_admin'] = $erroAcao->getMessage();
    } catch (Throwable $erroAcao) {
        error_log($erroAcao->getMessage());
        $_SESSION['erro_admin'] = 'Não foi possível concluir a ação. Tente novamente.';
    }

    header('Location: ./administrador.php?secao=' . urlencode($secao));
    exit;
}

$pesquisa = trim((string) ($_GET['q'] ?? ''));
$estadoFiltro = trim((string) ($_GET['estado'] ?? ''));

$nomesEstados = [
    'pendente' => 'Pendente',
    'a_procurar_motorista' => 'À procura de motorista',
    'aceite' => 'Aceite',
    'a_caminho' => 'A caminho',
    'no_local' => 'No local',
    'em_curso' => 'Em curso',
    'concluido' => 'Concluído',
    'cancelado' => 'Cancelado',
    'sem_motorista' => 'Sem motorista',
];
$nomesServicos = [
    'reboque' => 'Reboque',
    'autocarro' => 'Aluguer de autocarro',
    'materiais' => 'Transporte de materiais',
];
$periodosDisponiveis = [
    '30' => 'Últimos 30 dias',
    '90' => 'Últimos 90 dias',
    '180' => 'Últimos 6 meses',
    '365' => 'Últimos 12 meses',
];
$periodo = (string) ($_GET['periodo'] ?? '30');
if (!isset($periodosDisponiveis[$periodo])) {
    $periodo = '30';
}
$diasPeriodo = (int) $periodo;
$rotuloPeriodo = $periodosDisponiveis[$periodo];
$fimPeriodo = (new DateTimeImmutable('tomorrow'))->setTime(0, 0);
$inicioPeriodo = $fimPeriodo->modify('-' . $diasPeriodo . ' days');
$agruparPorMes = $diasPeriodo > 90;
$expressaoPeriodo = $agruparPorMes
    ? "DATE_FORMAT(criado_em, '%Y-%m')"
    : 'DATE(criado_em)';
$formatoRotuloMes = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];

$resumoPedidos = [];
$estatisticas = [
    'clientes_ativos' => 0,
    'clientes_bloqueados' => 0,
    'motoristas_disponiveis' => 0,
    'motoristas_servico' => 0,
    'motoristas_indisponiveis' => 0,
];
$atividade = [];
$clientes = [];
$motoristas = [];
$viaturas = [];
$pedidos = [];
$todosMotoristas = [];
$dadosPedidosPeriodo = ['labels' => [], 'valores' => []];
$dadosPedidosEstado = ['labels' => [], 'valores' => []];
$dadosServicos = ['labels' => [], 'valores' => []];
$dadosMotoristas = ['labels' => [], 'valores' => []];
$dadosValoresEstimados = ['labels' => [], 'valores' => []];
$temPedidosPeriodo = false;
$temPedidosEstado = false;
$temServicos = false;
$temMotoristas = false;
$temValoresEstimados = false;
$erroDadosPainel = false;

if ($bancoDisponivel && $pdo instanceof PDO) {
    try {
        $resumoPedidos = $pdo->query(
            'SELECT estado, COUNT(*) total FROM pedidos GROUP BY estado'
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        $estatisticas = [
            'clientes_ativos' => (int) $pdo->query('SELECT COUNT(*) FROM clientes WHERE bloqueado = 0')->fetchColumn(),
            'clientes_bloqueados' => (int) $pdo->query('SELECT COUNT(*) FROM clientes WHERE bloqueado = 1')->fetchColumn(),
            'motoristas_disponiveis' => (int) $pdo->query('SELECT COUNT(*) FROM motoristas WHERE estado = "ativo" AND disponibilidade = "disponivel"')->fetchColumn(),
            'motoristas_servico' => (int) $pdo->query('SELECT COUNT(*) FROM motoristas WHERE estado = "ativo" AND disponibilidade = "em_servico"')->fetchColumn(),
            'motoristas_indisponiveis' => (int) $pdo->query('SELECT COUNT(*) FROM motoristas WHERE estado = "ativo" AND disponibilidade = "indisponivel"')->fetchColumn(),
        ];

        $atividade = $pdo->query(
            'SELECT p.id, p.servico, p.estado, p.criado_em, c.nome_completo
             FROM pedidos p JOIN clientes c ON c.id = p.cliente_id
             ORDER BY p.criado_em DESC LIMIT 8'
        )->fetchAll(PDO::FETCH_ASSOC);

        if ($secao === 'clientes') {
            $sql = 'SELECT id, nome_completo, email, telefone, bloqueado, criado_em FROM clientes WHERE 1=1';
            $parametros = [];
            if ($pesquisa !== '') {
                $sql .= ' AND (nome_completo LIKE :pesquisa OR email LIKE :pesquisa OR telefone LIKE :pesquisa)';
                $parametros['pesquisa'] = '%' . $pesquisa . '%';
            }
            if ($estadoFiltro === 'ativos') $sql .= ' AND bloqueado = 0';
            if ($estadoFiltro === 'bloqueados') $sql .= ' AND bloqueado = 1';
            $sql .= ' ORDER BY criado_em DESC LIMIT 100';
            $consulta = $pdo->prepare($sql);
            $consulta->execute($parametros);
            $clientes = $consulta->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($secao === 'motoristas') {
            $sql = 'SELECT id, nome, email, telefone, disponibilidade, estado, criado_em FROM motoristas WHERE 1=1';
            $parametros = [];
            if ($pesquisa !== '') {
                $sql .= ' AND (nome LIKE :pesquisa OR email LIKE :pesquisa OR telefone LIKE :pesquisa)';
                $parametros['pesquisa'] = '%' . $pesquisa . '%';
            }
            if (in_array($estadoFiltro, ['disponivel', 'em_servico', 'indisponivel', 'ativo', 'inativo'], true)) {
                $sql .= in_array($estadoFiltro, ['ativo', 'inativo'], true) ? ' AND estado = :estado' : ' AND disponibilidade = :estado';
                $parametros['estado'] = $estadoFiltro;
            }
            $sql .= ' ORDER BY criado_em DESC LIMIT 100';
            $consulta = $pdo->prepare($sql);
            $consulta->execute($parametros);
            $motoristas = $consulta->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($secao === 'viaturas') {
            $sql = 'SELECT v.*, m.nome AS motorista_nome FROM viaturas v LEFT JOIN motoristas m ON m.id = v.motorista_id WHERE 1=1';
            $parametros = [];
            if ($pesquisa !== '') {
                $sql .= ' AND (v.matricula LIKE :pesquisa OR v.tipo LIKE :pesquisa OR v.capacidade LIKE :pesquisa)';
                $parametros['pesquisa'] = '%' . $pesquisa . '%';
            }
            if (in_array($estadoFiltro, ['ativo', 'inativo'], true)) {
                $sql .= ' AND v.estado = :estado';
                $parametros['estado'] = $estadoFiltro;
            }
            $sql .= ' ORDER BY v.criado_em DESC LIMIT 100';
            $consulta = $pdo->prepare($sql);
            $consulta->execute($parametros);
            $viaturas = $consulta->fetchAll(PDO::FETCH_ASSOC);
        }

        if ($secao === 'pedidos') {
            $sql = 'SELECT p.id, p.servico, p.estado, p.motorista_id, p.origem, p.destino,
                           p.data_hora, p.detalhes, p.valor_estimado, c.nome_completo,
                           m.nome AS motorista_nome
                    FROM pedidos p
                    JOIN clientes c ON c.id = p.cliente_id
                    LEFT JOIN motoristas m ON m.id = p.motorista_id
                    WHERE 1=1';
            $parametros = [];
            if ($pesquisa !== '') {
                $sql .= ' AND (c.nome_completo LIKE :pesquisa OR p.origem LIKE :pesquisa OR p.destino LIKE :pesquisa)';
                $parametros['pesquisa'] = '%' . $pesquisa . '%';
            }
            if ($estadoFiltro !== '') {
                $sql .= ' AND p.estado = :estado';
                $parametros['estado'] = $estadoFiltro;
            }
            $sql .= ' ORDER BY p.criado_em DESC LIMIT 100';
            $consulta = $pdo->prepare($sql);
            $consulta->execute($parametros);
            $pedidos = $consulta->fetchAll(PDO::FETCH_ASSOC);
        }

        $todosMotoristas = $pdo->query('SELECT id, nome FROM motoristas WHERE estado = "ativo" ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);

        if ($secao === 'painel') {
            $parametrosPeriodo = [
                'inicio' => $inicioPeriodo->format('Y-m-d H:i:s'),
                'fim' => $fimPeriodo->format('Y-m-d H:i:s'),
            ];
            $rotuloAgrupamento = $agruparPorMes ? $expressaoPeriodo : $expressaoPeriodo;
            $consulta = $pdo->prepare(
                "SELECT {$rotuloAgrupamento} AS periodo, COUNT(*) AS total
                 FROM pedidos
                 WHERE criado_em >= :inicio AND criado_em < :fim
                 GROUP BY periodo
                 ORDER BY periodo"
            );
            $consulta->execute($parametrosPeriodo);
            $contagemPorPeriodo = $consulta->fetchAll(PDO::FETCH_KEY_PAIR);

            if ($agruparPorMes) {
                $mesAtual = $inicioPeriodo->modify('first day of this month');
                $ultimoMes = $fimPeriodo->modify('first day of this month');
                while ($mesAtual < $ultimoMes) {
                    $chavePeriodo = $mesAtual->format('Y-m');
                    $dadosPedidosPeriodo['labels'][] = $formatoRotuloMes[(int) $mesAtual->format('n') - 1] . ' ' . $mesAtual->format('Y');
                    $dadosPedidosPeriodo['valores'][] = (int) ($contagemPorPeriodo[$chavePeriodo] ?? 0);
                    $mesAtual = $mesAtual->modify('+1 month');
                }
            } else {
                for ($indice = 0; $indice < $diasPeriodo; $indice++) {
                    $dia = $inicioPeriodo->modify('+' . $indice . ' days');
                    $chavePeriodo = $dia->format('Y-m-d');
                    $dadosPedidosPeriodo['labels'][] = $dia->format('d/m');
                    $dadosPedidosPeriodo['valores'][] = (int) ($contagemPorPeriodo[$chavePeriodo] ?? 0);
                }
            }
            $temPedidosPeriodo = array_sum($dadosPedidosPeriodo['valores']) > 0;

            $consulta = $pdo->prepare(
                'SELECT estado, COUNT(*) AS total
                 FROM pedidos
                 WHERE criado_em >= :inicio AND criado_em < :fim
                 GROUP BY estado'
            );
            $consulta->execute($parametrosPeriodo);
            $estadosNoPeriodo = $consulta->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($nomesEstados as $estado => $nomeEstado) {
                $dadosPedidosEstado['labels'][] = $nomeEstado;
                $dadosPedidosEstado['valores'][] = (int) ($estadosNoPeriodo[$estado] ?? 0);
            }
            $temPedidosEstado = array_sum($dadosPedidosEstado['valores']) > 0;

            $consulta = $pdo->prepare(
                'SELECT servico, COUNT(*) AS total
                 FROM pedidos
                 WHERE criado_em >= :inicio AND criado_em < :fim
                 GROUP BY servico'
            );
            $consulta->execute($parametrosPeriodo);
            $servicosNoPeriodo = $consulta->fetchAll(PDO::FETCH_KEY_PAIR);
            $totaisServicos = array_fill_keys(array_keys($nomesServicos), 0);
            foreach ($servicosNoPeriodo as $servico => $total) {
                $totaisServicos[$servico] = (int) $total;
            }
            foreach ($totaisServicos as $servico => $total) {
                $dadosServicos['labels'][] = $nomesServicos[$servico] ?? 'Outro (' . $servico . ')';
                $dadosServicos['valores'][] = $total;
            }
            $temServicos = array_sum($dadosServicos['valores']) > 0;

            $consulta = $pdo->prepare(
                'SELECT disponibilidade, COUNT(*) AS total
                 FROM motoristas
                 WHERE estado = :estado
                 GROUP BY disponibilidade'
            );
            $consulta->execute(['estado' => 'ativo']);
            $disponibilidadeMotoristas = $consulta->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ([
                'disponivel' => 'Disponíveis',
                'em_servico' => 'Em serviço',
                'indisponivel' => 'Indisponíveis',
            ] as $disponibilidade => $rotuloDisponibilidade) {
                $dadosMotoristas['labels'][] = $rotuloDisponibilidade;
                $dadosMotoristas['valores'][] = (int) ($disponibilidadeMotoristas[$disponibilidade] ?? 0);
            }
            $temMotoristas = array_sum($dadosMotoristas['valores']) > 0;

            $consulta = $pdo->prepare(
                "SELECT {$rotuloAgrupamento} AS periodo, COUNT(*) AS registos, SUM(valor_estimado) AS total
                 FROM pedidos
                 WHERE criado_em >= :inicio AND criado_em < :fim AND valor_estimado IS NOT NULL
                 GROUP BY periodo
                 ORDER BY periodo"
            );
            $consulta->execute($parametrosPeriodo);
            $valoresPorPeriodo = [];
            foreach ($consulta->fetchAll(PDO::FETCH_ASSOC) as $linha) {
                $valoresPorPeriodo[$linha['periodo']] = (float) $linha['total'];
                $temValoresEstimados = $temValoresEstimados || (int) $linha['registos'] > 0;
            }
            foreach ($dadosPedidosPeriodo['labels'] as $indice => $rotulo) {
                $diaOuMes = $agruparPorMes
                    ? $inicioPeriodo->modify('first day of this month')->modify('+' . $indice . ' months')->format('Y-m')
                    : $inicioPeriodo->modify('+' . $indice . ' days')->format('Y-m-d');
                $dadosValoresEstimados['labels'][] = $rotulo;
                $dadosValoresEstimados['valores'][] = $valoresPorPeriodo[$diaOuMes] ?? 0;
            }
        }
    } catch (PDOException $erroConsulta) {
        error_log($erroConsulta->getMessage());
        $erroDadosPainel = true;
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administração | Transporta</title>
    <link rel="icon" href="./public/img/transporta-favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="./public/css/administracao.css?v=<?= filemtime(__DIR__ . '/public/css/administracao.css') ?>">
    <link rel="stylesheet" href="./public/css/navegacao.css">
</head>
<body>
    <a class="atalho-conteudo" href="#conteudo">Saltar para o conteúdo</a>
    <aside class="barra-lateral" id="barra-lateral">
        <a class="marca-administracao" href="./administrador.php">
            <img src="./public/img/transporta-2.png" alt="">
            <span>transporta<span class="marca-ponto">.</span></span>
        </a>
        <nav class="navegacao-administracao" aria-label="Navegação administrativa">
            <a href="./administrador.php?secao=painel" <?= $secao === 'painel' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">⌂</span><span>Painel</span></a>
            <a href="./administrador.php?secao=clientes" <?= $secao === 'clientes' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">◉</span><span>Clientes</span></a>
            <a href="./administrador.php?secao=motoristas" <?= $secao === 'motoristas' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">♟</span><span>Motoristas</span></a>
            <a href="./administrador.php?secao=viaturas" <?= $secao === 'viaturas' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">▰</span><span>Viaturas</span></a>
            <a href="./administrador.php?secao=pedidos" <?= $secao === 'pedidos' ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true">≡</span><span>Pedidos e viagens</span></a>
        </nav>
        <form method="post" class="formulario-sair">
            <input type="hidden" name="csrf_token" value="<?= escaparAdministracao($_SESSION['csrf_admin']) ?>">
            <input type="hidden" name="acao" value="sair">
            <button type="submit"><span aria-hidden="true">↗</span> Terminar sessão</button>
        </form>
    </aside>
    <button class="fundo-menu" id="fundo-menu" type="button" aria-label="Fechar navegação" tabindex="-1"></button>

    <div class="area-admin">
        <header class="cabecalho-admin">
            <button class="botao-menu" id="botao-menu" type="button" aria-controls="barra-lateral" aria-expanded="false"><span aria-hidden="true">☰</span><span>Menu</span></button>
            <div class="saudacao-admin">
                <p>Área administrativa</p>
                <strong>Olá, <?= escaparAdministracao((string) ($_SESSION['administrador_nome'] ?? 'Administrador')) ?></strong>
            </div>
        </header>

        <main class="conteudo-admin" id="conteudo">
            <?php if ($mensagem !== ''): ?>
                <div class="aviso-admin aviso-sucesso" role="status"><?= escaparAdministracao($mensagem) ?></div>
            <?php endif; ?>
            <?php if ($erro !== ''): ?>
                <div class="aviso-admin aviso-erro" role="alert"><?= escaparAdministracao($erro) ?></div>
            <?php endif; ?>

            <?php if ($secao === 'painel'): ?>
                <div class="titulo-admin titulo-admin-com-filtros">
                    <div><p>Visão geral</p><h1>Operação</h1></div>
                    <form class="seletor-periodo" method="get">
                        <input type="hidden" name="secao" value="painel">
                        <label for="periodo">Período</label>
                        <select id="periodo" name="periodo" onchange="this.form.submit()">
                            <?php foreach ($periodosDisponiveis as $valor => $nome): ?>
                                <option value="<?= $valor ?>" <?= $periodo === $valor ? 'selected' : '' ?>><?= $nome ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <section class="grelha-metricas" aria-label="Resumo operacional">
                    <article class="metrica-pendente"><span>Pedidos pendentes</span><strong><?= (int) ($resumoPedidos['pendente'] ?? 0) ?></strong></article>
                    <article class="metrica-procura"><span>À procura</span><strong><?= (int) ($resumoPedidos['a_procurar_motorista'] ?? 0) ?></strong></article>
                    <article class="metrica-aceite"><span>Aceites</span><strong><?= (int) ($resumoPedidos['aceite'] ?? 0) ?></strong></article>
                    <article class="metrica-curso"><span>Em curso</span><strong><?= (int) ($resumoPedidos['em_curso'] ?? 0) ?></strong></article>
                    <article class="metrica-concluido"><span>Concluídos</span><strong><?= (int) ($resumoPedidos['concluido'] ?? 0) ?></strong></article>
                    <article class="metrica-cancelado"><span>Cancelados</span><strong><?= (int) ($resumoPedidos['cancelado'] ?? 0) ?></strong></article>
                    <article class="metrica-sem-motorista"><span>Sem motorista</span><strong><?= (int) ($resumoPedidos['sem_motorista'] ?? 0) ?></strong></article>
                </section>

                <section class="grelha-graficos" aria-label="Gráficos de pedidos">
                    <article class="painel-admin">
                        <div class="cabecalho-painel"><h2>Pedidos no período</h2></div>
                        <div class="grafico-admin">
                            <canvas
                                id="grafico-pedidos-mensais"
                                role="img"
                                aria-label="Quantidade de pedidos no período selecionado"
                                data-labels="<?= escaparAdministracao((string) json_encode($dadosPedidosPeriodo['labels'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                                data-valores="<?= escaparAdministracao((string) json_encode($dadosPedidosPeriodo['valores'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                            >Gráfico de pedidos no período selecionado.</canvas>
                        </div>
                    </article>
                    <article class="painel-admin">
                        <div class="cabecalho-painel"><h2>Pedidos por estado</h2></div>
                        <?php if ($dadosPedidosEstado['valores']): ?>
                            <div class="grafico-admin">
                                <canvas
                                    id="grafico-pedidos-estado"
                                    role="img"
                                    aria-label="Distribuição dos pedidos por estado"
                                    data-labels="<?= escaparAdministracao((string) json_encode($dadosPedidosEstado['labels'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                                    data-valores="<?= escaparAdministracao((string) json_encode($dadosPedidosEstado['valores'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                                >Gráfico de pedidos por estado.</canvas>
                            </div>
                        <?php else: ?>
                            <p class="estado-vazio">Ainda não existem pedidos para apresentar.</p>
                        <?php endif; ?>
                    </article>
                </section>

                <section class="grelha-dados">
                    <article class="painel-admin">
                        <div class="cabecalho-painel"><h2>Clientes</h2><a href="./administrador.php?secao=clientes">Gerir</a></div>
                        <p><strong><?= $estatisticas['clientes_ativos'] ?></strong> ativos</p>
                        <p><strong><?= $estatisticas['clientes_bloqueados'] ?></strong> bloqueados</p>
                    </article>
                    <article class="painel-admin">
                        <div class="cabecalho-painel"><h2>Motoristas</h2><a href="./administrador.php?secao=motoristas">Gerir</a></div>
                        <p><strong><?= $estatisticas['motoristas_disponiveis'] ?></strong> disponíveis</p>
                        <p><strong><?= $estatisticas['motoristas_servico'] ?></strong> em serviço</p>
                        <p><strong><?= $estatisticas['motoristas_indisponiveis'] ?></strong> indisponíveis</p>
                    </article>
                    <article class="painel-admin painel-mapa">
                        <div class="cabecalho-painel"><h2>Mapa operacional</h2></div>
                        <div class="estado-mapa" role="status">
                            <strong>Localizações não configuradas</strong>
                            <span>Apenas são mostradas posições recolhidas e partilhadas com autorização. Não há integrações ou posições fictícias configuradas.</span>
                        </div>
                    </article>
                </section>

                <section class="painel-admin">
                    <div class="cabecalho-painel"><h2>Atividade recente</h2><a href="./administrador.php?secao=pedidos">Ver pedidos</a></div>
                    <?php if (!$atividade): ?>
                        <p class="estado-vazio">Ainda não existe atividade registada.</p>
                    <?php else: ?>
                        <div class="tabela-responsiva"><table><thead><tr><th>Pedido</th><th>Cliente</th><th>Serviço</th><th>Estado</th><th>Data</th></tr></thead><tbody>
                        <?php foreach ($atividade as $item): ?>
                            <tr><td>#<?= (int) $item['id'] ?></td><td><?= escaparAdministracao($item['nome_completo']) ?></td><td><?= escaparAdministracao($nomesServicos[$item['servico']] ?? $item['servico']) ?></td><td><?= escaparAdministracao($nomesEstados[$item['estado']] ?? $item['estado']) ?></td><td><?= escaparAdministracao(date('d/m/Y H:i', strtotime($item['criado_em']))) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody></table></div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if ($secao === 'clientes'): ?>
                <div class="titulo-admin"><p>Gestão</p><h1>Clientes</h1></div>
                <form class="barra-filtros" method="get">
                    <input type="hidden" name="secao" value="clientes">
                    <label>Pesquisar<input type="search" name="q" value="<?= escaparAdministracao($pesquisa) ?>" placeholder="Nome, e-mail ou telefone"></label>
                    <label>Estado<select name="estado"><option value="">Todos</option><option value="ativos" <?= $estadoFiltro === 'ativos' ? 'selected' : '' ?>>Ativos</option><option value="bloqueados" <?= $estadoFiltro === 'bloqueados' ? 'selected' : '' ?>>Bloqueados</option></select></label>
                    <button type="submit">Filtrar</button>
                </form>
                <div class="resumo-filtros" role="status"><strong><?= count($clientes) ?></strong> <?= count($clientes) === 1 ? 'cliente encontrado' : 'clientes encontrados' ?><?= ($pesquisa !== '' || $estadoFiltro !== '') ? ' <a href="./administrador.php?secao=clientes">Limpar filtros</a>' : '' ?></div>
                <?php if (!$clientes): ?>
                    <p class="estado-vazio">Nenhum cliente corresponde aos filtros.</p>
                <?php else: ?>
                    <div class="tabela-responsiva"><table><thead><tr><th>Cliente</th><th>Contacto</th><th>Estado</th><th>Cadastro</th><th>Ações</th></tr></thead><tbody>
                    <?php foreach ($clientes as $cliente): ?>
                        <tr><td><strong><?= escaparAdministracao($cliente['nome_completo']) ?></strong></td><td><?= escaparAdministracao($cliente['email']) ?><br><?= escaparAdministracao($cliente['telefone']) ?></td><td><?= (int) $cliente['bloqueado'] === 1 ? 'Bloqueado' : 'Ativo' ?></td><td><?= escaparAdministracao(date('d/m/Y', strtotime($cliente['criado_em']))) ?></td><td><form method="post" class="acao-confirmada"><input type="hidden" name="csrf_token" value="<?= escaparAdministracao($_SESSION['csrf_admin']) ?>"><input type="hidden" name="acao" value="bloquear_cliente"><input type="hidden" name="id" value="<?= (int) $cliente['id'] ?>"><input type="hidden" name="bloqueado" value="<?= (int) $cliente['bloqueado'] === 1 ? '0' : '1' ?>"><button type="submit" data-confirmacao="<?= (int) $cliente['bloqueado'] === 1 ? 'Desbloquear esta conta?' : 'Bloquear esta conta?' ?>"><?= (int) $cliente['bloqueado'] === 1 ? 'Desbloquear' : 'Bloquear' ?></button></form></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($secao === 'motoristas'): ?>
                <div class="titulo-admin"><p>Gestão</p><h1>Motoristas</h1></div>
                <details class="formulario-painel"><summary>Criar motorista</summary>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= escaparAdministracao($_SESSION['csrf_admin']) ?>"><input type="hidden" name="acao" value="criar_motorista">
                        <div class="grelha-formulario"><label>Nome completo<input name="nome" minlength="3" maxlength="120" required></label><label>E-mail<input type="email" name="email" required></label><label>Telefone<input name="telefone" maxlength="16" required></label><label>Senha inicial<input type="password" name="senha" minlength="8" required></label><label>Disponibilidade<select name="disponibilidade"><option value="disponivel">Disponível</option><option value="em_servico">Em serviço</option><option value="indisponivel">Indisponível</option></select></label></div>
                        <button class="botao-principal" type="submit">Criar motorista</button>
                    </form>
                </details>
                <form class="barra-filtros" method="get"><input type="hidden" name="secao" value="motoristas"><label>Pesquisar<input type="search" name="q" value="<?= escaparAdministracao($pesquisa) ?>" placeholder="Nome, e-mail ou telefone"></label><label>Filtro<select name="estado"><option value="">Todos</option><option value="disponivel">Disponíveis</option><option value="em_servico">Em serviço</option><option value="indisponivel">Indisponíveis</option><option value="ativo">Contas ativas</option><option value="inativo">Contas desativadas</option></select></label><button type="submit">Filtrar</button></form>
                <div class="resumo-filtros" role="status"><strong><?= count($motoristas) ?></strong> <?= count($motoristas) === 1 ? 'motorista encontrado' : 'motoristas encontrados' ?><?= ($pesquisa !== '' || $estadoFiltro !== '') ? ' <a href="./administrador.php?secao=motoristas">Limpar filtros</a>' : '' ?></div>
                <?php if (!$motoristas): ?><p class="estado-vazio">Nenhum motorista corresponde aos filtros.</p><?php else: ?>
                    <div class="tabela-responsiva"><table><thead><tr><th>Motorista</th><th>Contacto</th><th>Disponibilidade</th><th>Conta</th><th>Ações</th></tr></thead><tbody>
                    <?php foreach ($motoristas as $motorista): ?>
                        <tr><td><strong><?= escaparAdministracao($motorista['nome']) ?></strong></td><td><?= escaparAdministracao($motorista['email']) ?><br><?= escaparAdministracao($motorista['telefone']) ?></td><td><?= ['disponivel'=>'Disponível','em_servico'=>'Em serviço','indisponivel'=>'Indisponível'][$motorista['disponibilidade']] ?? $motorista['disponibilidade'] ?></td><td><?= $motorista['estado'] === 'ativo' ? 'Ativa' : 'Desativada' ?></td><td><details class="acao-inline"><summary>Editar</summary><form method="post"><input type="hidden" name="csrf_token" value="<?= escaparAdministracao($_SESSION['csrf_admin']) ?>"><input type="hidden" name="acao" value="editar_motorista"><input type="hidden" name="id" value="<?= (int) $motorista['id'] ?>"><label>Nome<input name="nome" value="<?= escaparAdministracao($motorista['nome']) ?>" required></label><label>E-mail<input type="email" name="email" value="<?= escaparAdministracao($motorista['email']) ?>" required></label><label>Telefone<input name="telefone" value="<?= escaparAdministracao($motorista['telefone']) ?>"></label><label>Disponibilidade<select name="disponibilidade"><option value="disponivel" <?= $motorista['disponibilidade']==='disponivel'?'selected':'' ?>>Disponível</option><option value="em_servico" <?= $motorista['disponibilidade']==='em_servico'?'selected':'' ?>>Em serviço</option><option value="indisponivel" <?= $motorista['disponibilidade']==='indisponivel'?'selected':'' ?>>Indisponível</option></select></label><button type="submit">Guardar</button></form></details><form method="post" class="acao-confirmada"><input type="hidden" name="csrf_token" value="<?= escaparAdministracao($_SESSION['csrf_admin']) ?>"><input type="hidden" name="acao" value="desativar_motorista"><input type="hidden" name="id" value="<?= (int) $motorista['id'] ?>"><input type="hidden" name="estado" value="<?= $motorista['estado'] === 'ativo' ? 'inativo' : 'ativo' ?>"><button type="submit" data-confirmacao="<?= $motorista['estado'] === 'ativo' ? 'Desativar este motorista e preservar o histórico?' : 'Reativar este motorista?' ?>"><?= $motorista['estado'] === 'ativo' ? 'Desativar' : 'Reativar' ?></button></form></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($secao === 'viaturas'): ?>
                <div class="titulo-admin"><p>Gestão</p><h1>Viaturas</h1></div>
                <details class="formulario-painel"><summary>Criar viatura</summary><form method="post"><input type="hidden" name="csrf_token" value="<?= escaparAdministracao($_SESSION['csrf_admin']) ?>"><input type="hidden" name="acao" value="criar_viatura"><div class="grelha-formulario"><label>Tipo<select name="tipo"><option value="reboque">Reboque</option><option value="autocarro">Autocarro</option><option value="materiais">Transporte de materiais</option></select></label><label>Matrícula<input name="matricula" maxlength="30" required></label><label>Capacidade<input name="capacidade" maxlength="120" placeholder="Ex.: 12 passageiros" required></label><label>Motorista<select name="motorista_id"><option value="">Sem associação</option><?php foreach ($todosMotoristas as $motorista): ?><option value="<?= (int) $motorista['id'] ?>"><?= escaparAdministracao($motorista['nome']) ?></option><?php endforeach; ?></select></label><label>Características<textarea name="caracteristicas" maxlength="1000"></textarea></label></div><button class="botao-principal" type="submit">Criar viatura</button></form></details>
                <form class="barra-filtros" method="get"><input type="hidden" name="secao" value="viaturas"><label>Pesquisar<input type="search" name="q" value="<?= escaparAdministracao($pesquisa) ?>" placeholder="Matrícula, tipo ou capacidade"></label><label>Estado<select name="estado"><option value="">Todas</option><option value="ativo">Ativas</option><option value="inativo">Desativadas</option></select></label><button type="submit">Filtrar</button></form>
                <div class="resumo-filtros" role="status"><strong><?= count($viaturas) ?></strong> <?= count($viaturas) === 1 ? 'viatura encontrada' : 'viaturas encontradas' ?><?= ($pesquisa !== '' || $estadoFiltro !== '') ? ' <a href="./administrador.php?secao=viaturas">Limpar filtros</a>' : '' ?></div>
                <?php if (!$viaturas): ?><p class="estado-vazio">Nenhuma viatura corresponde aos filtros.</p><?php else: ?><div class="tabela-responsiva"><table><thead><tr><th>Viatura</th><th>Tipo</th><th>Motorista</th><th>Capacidade</th><th>Estado</th><th>Ações</th></tr></thead><tbody><?php foreach ($viaturas as $viatura): ?><tr><td><strong><?= escaparAdministracao($viatura['matricula']) ?></strong></td><td><?= escaparAdministracao($nomesServicos[$viatura['tipo']] ?? $viatura['tipo']) ?></td><td><?= escaparAdministracao($viatura['motorista_nome'] ?: 'Sem associação') ?></td><td><?= escaparAdministracao($viatura['capacidade']) ?></td><td><?= $viatura['estado'] === 'ativo' ? 'Ativa' : 'Desativada' ?></td><td><details class="acao-inline"><summary>Editar</summary><form method="post"><input type="hidden" name="csrf_token" value="<?= escaparAdministracao($_SESSION['csrf_admin']) ?>"><input type="hidden" name="acao" value="editar_viatura"><input type="hidden" name="id" value="<?= (int) $viatura['id'] ?>"><label>Tipo<select name="tipo"><option value="reboque" <?= $viatura['tipo']==='reboque'?'selected':'' ?>>Reboque</option><option value="autocarro" <?= $viatura['tipo']==='autocarro'?'selected':'' ?>>Autocarro</option><option value="materiais" <?= $viatura['tipo']==='materiais'?'selected':'' ?>>Materiais</option></select></label><label>Matrícula<input name="matricula" value="<?= escaparAdministracao($viatura['matricula']) ?>"></label><label>Capacidade<input name="capacidade" value="<?= escaparAdministracao($viatura['capacidade']) ?>"></label><label>Motorista<select name="motorista_id"><option value="">Sem associação</option><?php foreach ($todosMotoristas as $motorista): ?><option value="<?= (int) $motorista['id'] ?>" <?= (int)$viatura['motorista_id'] === (int)$motorista['id']?'selected':'' ?>><?= escaparAdministracao($motorista['nome']) ?></option><?php endforeach; ?></select></label><label>Características<textarea name="caracteristicas" maxlength="1000"><?= escaparAdministracao((string) $viatura['caracteristicas']) ?></textarea></label><button type="submit">Guardar</button></form></details><form method="post" class="acao-confirmada"><input type="hidden" name="csrf_token" value="<?= escaparAdministracao($_SESSION['csrf_admin']) ?>"><input type="hidden" name="acao" value="desativar_viatura"><input type="hidden" name="id" value="<?= (int) $viatura['id'] ?>"><input type="hidden" name="estado" value="<?= $viatura['estado'] === 'ativo' ? 'inativo' : 'ativo' ?>"><button type="submit" data-confirmacao="<?= $viatura['estado'] === 'ativo' ? 'Desativar esta viatura e preservar o histórico?' : 'Reativar esta viatura?' ?>"><?= $viatura['estado'] === 'ativo' ? 'Desativar' : 'Reativar' ?></button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
            <?php endif; ?>

            <?php if ($secao === 'pedidos'): ?>
                <div class="titulo-admin"><p>Operação</p><h1>Pedidos e viagens</h1></div>
                <form class="barra-filtros" method="get"><input type="hidden" name="secao" value="pedidos"><label>Pesquisar<input type="search" name="q" value="<?= escaparAdministracao($pesquisa) ?>" placeholder="Cliente, origem ou destino"></label><label>Estado<select name="estado"><option value="">Todos</option><?php foreach ($nomesEstados as $valor => $nome): ?><option value="<?= $valor ?>" <?= $estadoFiltro === $valor ? 'selected' : '' ?>><?= $nome ?></option><?php endforeach; ?></select></label><button type="submit">Filtrar</button></form>
                <div class="resumo-filtros" role="status"><strong><?= count($pedidos) ?></strong> <?= count($pedidos) === 1 ? 'pedido encontrado' : 'pedidos encontrados' ?><?= ($pesquisa !== '' || $estadoFiltro !== '') ? ' <a href="./administrador.php?secao=pedidos">Limpar filtros</a>' : '' ?></div>
                <?php if (!$pedidos): ?><p class="estado-vazio">Nenhum pedido corresponde aos filtros.</p><?php else: ?><div class="lista-pedidos-admin"><?php foreach ($pedidos as $pedido): ?><article class="pedido-admin"><div class="pedido-admin-cabecalho"><div><strong><?= escaparAdministracao($nomesServicos[$pedido['servico']] ?? $pedido['servico']) ?> · #<?= (int) $pedido['id'] ?></strong><span><?= escaparAdministracao($pedido['nome_completo']) ?></span></div><span class="estado-etiqueta estado-<?= escaparAdministracao((string) $pedido['estado']) ?>"><?= escaparAdministracao($nomesEstados[$pedido['estado']] ?? $pedido['estado']) ?></span></div><p><strong>Percurso:</strong> <?= escaparAdministracao($pedido['origem']) ?> → <?= escaparAdministracao($pedido['destino']) ?></p><p><strong>Data do serviço:</strong> <?= escaparAdministracao(date('d/m/Y H:i', strtotime($pedido['data_hora']))) ?></p><?php $detalhes = json_decode((string) $pedido['detalhes'], true); if (is_array($detalhes)): ?><p><strong>Detalhes:</strong> <?= escaparAdministracao(json_encode($detalhes, JSON_UNESCAPED_UNICODE)) ?></p><?php endif; ?><form method="post" class="formulario-pedido-admin"><input type="hidden" name="csrf_token" value="<?= escaparAdministracao($_SESSION['csrf_admin']) ?>"><input type="hidden" name="acao" value="atualizar_pedido"><input type="hidden" name="id" value="<?= (int) $pedido['id'] ?>"><label>Estado<select name="estado"><?php foreach ($nomesEstados as $valor => $nome): ?><option value="<?= $valor ?>" <?= $pedido['estado'] === $valor ? 'selected' : '' ?>><?= $nome ?></option><?php endforeach; ?></select></label><label>Motorista<select name="motorista_id"><option value="">Sem motorista</option><?php foreach ($todosMotoristas as $motorista): ?><option value="<?= (int) $motorista['id'] ?>" <?= (int) $pedido['motorista_id'] === (int) $motorista['id'] ? 'selected' : '' ?>><?= escaparAdministracao($motorista['nome']) ?></option><?php endforeach; ?></select></label><label>Valor estimado (Kz)<input type="number" name="valor_estimado" min="0" step="0.01" value="<?= escaparAdministracao((string) ($pedido['valor_estimado'] ?? '')) ?>"></label><button type="submit">Atualizar pedido</button></form></article><?php endforeach; ?></div><?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
    <dialog class="dialogo-confirmacao" id="dialogo-confirmacao" aria-labelledby="titulo-confirmacao">
        <div class="dialogo-confirmacao-conteudo">
            <h2 id="titulo-confirmacao">Confirmar ação</h2>
            <p id="texto-confirmacao">Tem a certeza?</p>
            <div class="dialogo-confirmacao-acoes">
                <button type="button" id="cancelar-confirmacao">Cancelar</button>
                <button type="button" class="confirmar-acao" id="confirmar-acao">Confirmar</button>
            </div>
        </div>
    </dialog>
    <?php if ($secao === 'painel'): ?>
        <script src="./public/js/chart.js?v=<?= filemtime(__DIR__ . '/public/js/chart.js') ?>" defer></script>
    <?php endif; ?>
    <script src="./public/js/administracao.js?v=<?= filemtime(__DIR__ . '/public/js/administracao.js') ?>" defer></script>
</body>
</html>

