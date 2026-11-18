<?php
require_once __DIR__ . '/model/home.php';
$clienteAutenticado = !empty($_SESSION['cliente_id']);
$dadosMapa = [
    'cliente' => $localizacaoCliente,
    'motorista' => $localizacaoMotorista,
];
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fffaf8">
    <meta name="description" content="Solicite e acompanhe o seu pedido de transporte na Transporta.">
    <link rel="icon" href="./public/img/transporta-favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="./public/css/style.css">
    <link rel="stylesheet" href="./public/css/home.css?v=<?= filemtime(__DIR__ . '/public/css/home.css') ?>">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <title>Solicitar transporte | Transporta</title>
</head>

<body class="pagina-pedido">
    <a class="atalho-conteudo" href="#conteudo">Saltar para o conteúdo</a>
    <header class="cabecalho-pedido">
        <a class="marca" href="./index.php" aria-label="Transporta — página inicial">
            <img src="./public/img/transporta-2.png" alt="">
            <span>transporta<span class="marca-ponto">.</span></span>
        </a>
        <div class="acoes-cabecalho">
            <?php if ($clienteAutenticado): ?>
                <span class="nome-cliente">Olá, <?= escaparHome((string) ($_SESSION['cliente_nome'] ?? 'cliente')) ?></span>
                <a class="link-sessao" href="./index.php">Página inicial <span aria-hidden="true">↗</span></a>
            <?php else: ?>
                <span class="nome-cliente">Já tem conta?</span>
                <a class="link-sessao" href="./login.php">Iniciar sessão <span aria-hidden="true">↗</span></a>
            <?php endif; ?>
        </div>
    </header>

    <main class="pedido-layout" id="conteudo">
        <section class="painel-pedido" aria-labelledby="titulo-pedido">
            <div class="painel-introducao">
                <p class="etiqueta-pedido"><span aria-hidden="true"></span> O seu próximo caminho</p>
                <h1 id="titulo-pedido">De que transporte precisa?</h1>
                <p>Partilhe os detalhes. O orçamento e a disponibilidade são confirmados pela equipa.</p>
            </div>

            <?php if ($mensagemPedido !== ''): ?>
                <div class="aviso-pedido aviso-sucesso" role="status" aria-live="polite">
                    <?= escaparHome($mensagemPedido) ?>
                </div>
            <?php endif; ?>
            <?php if (isset($errosPedido['geral'])): ?>
                <div class="aviso-pedido aviso-erro" role="alert">
                    <?= escaparHome($errosPedido['geral']) ?>
                </div>
            <?php endif; ?>

            <form class="formulario-pedido" action="./home.php" method="post" id="formulario-pedido">
                <input type="hidden" name="tipo_formulario" value="pedido">
                <input type="hidden" name="csrf_token" value="<?= escaparHome($_SESSION['csrf_home']) ?>">
                <input type="hidden" name="latitude_cliente" id="latitude-cliente" value="">
                <input type="hidden" name="longitude_cliente" id="longitude-cliente" value="">
                <input type="hidden" name="gps_autorizado" id="gps-autorizado" value="0">

                <fieldset class="grupo-servicos">
                    <legend>1. Escolha o serviço</legend>
                    <div class="opcoes-servico">
                        <?php foreach ($servicosPedido as $valorServico => $nomeServico): ?>
                            <label class="opcao-servico">
                                <input type="radio" name="servico" value="<?= escaparHome($valorServico) ?>"
                                    <?= $dadosPedido['servico'] === $valorServico ? 'checked' : '' ?>>
                                <span><?= escaparHome($nomeServico) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($errosPedido['servico'])): ?>
                        <span class="erro-campo"><?= escaparHome($errosPedido['servico']) ?></span>
                    <?php endif; ?>
                </fieldset>

                <fieldset class="grupo-campos">
                    <legend>2. Indique o percurso</legend>
                    <div class="campo-pedido">
                        <label for="origem">Origem</label>
                        <input type="text" name="origem" id="origem" value="<?= escaparHome($dadosPedido['origem']) ?>"
                            placeholder="Endereço ou local de recolha" maxlength="255" autocomplete="street-address" required>
                        <?php if (isset($errosPedido['origem'])): ?>
                            <span class="erro-campo"><?= escaparHome($errosPedido['origem']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="campo-pedido">
                        <label for="destino">Destino</label>
                        <input type="text" name="destino" id="destino" value="<?= escaparHome($dadosPedido['destino']) ?>"
                            placeholder="Endereço ou local de entrega" maxlength="255" required>
                        <?php if (isset($errosPedido['destino'])): ?>
                            <span class="erro-campo"><?= escaparHome($errosPedido['destino']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="campo-pedido">
                        <label for="data-hora">Data e hora</label>
                        <input type="datetime-local" name="data_hora" id="data-hora"
                            value="<?= escaparHome($dadosPedido['data_hora']) ?>" required>
                        <?php if (isset($errosPedido['data_hora'])): ?>
                            <span class="erro-campo"><?= escaparHome($errosPedido['data_hora']) ?></span>
                        <?php endif; ?>
                    </div>
                </fieldset>

                <fieldset class="grupo-campos grupo-detalhes">
                    <legend>3. Detalhes do serviço</legend>
                    <div class="detalhe-servico" data-servico="reboque">
                        <div class="campo-pedido">
                            <label for="veiculo">Marca e modelo do veículo avariado</label>
                            <input type="text" name="veiculo" id="veiculo" value="<?= escaparHome((string) ($dadosPedido['detalhes']['veiculo'] ?? '')) ?>" placeholder="Ex.: Toyota Corolla" maxlength="120">
                        </div>
                        <div class="campo-pedido">
                            <label for="matricula">Matrícula <span>(opcional)</span></label>
                            <input type="text" name="matricula" id="matricula" value="<?= escaparHome((string) ($dadosPedido['detalhes']['matricula'] ?? '')) ?>" placeholder="Matrícula do veículo" maxlength="30">
                        </div>
                    </div>
                    <div class="detalhe-servico" data-servico="autocarro" hidden>
                        <div class="campo-pedido">
                            <label for="passageiros">Número de passageiros</label>
                            <input type="number" name="passageiros" id="passageiros" value="<?= escaparHome((string) ($dadosPedido['detalhes']['passageiros'] ?? '')) ?>" min="1" max="100" placeholder="Ex.: 25">
                        </div>
                    </div>
                    <div class="detalhe-servico" data-servico="materiais" hidden>
                        <div class="campo-pedido">
                            <label for="carga">Descrição da carga</label>
                            <textarea name="carga" id="carga" rows="3" maxlength="1000" placeholder="O que precisa de transportar?"><?= escaparHome((string) ($dadosPedido['detalhes']['carga'] ?? '')) ?></textarea>
                        </div>
                        <div class="campo-pedido">
                            <label for="dimensoes">Dimensões ou peso <span>(opcional)</span></label>
                            <input type="text" name="dimensoes" id="dimensoes" value="<?= escaparHome((string) ($dadosPedido['detalhes']['dimensoes'] ?? '')) ?>" maxlength="120" placeholder="Ex.: 2 m × 1 m, 30 kg">
                        </div>
                    </div>
                    <?php if (isset($errosPedido['detalhes'])): ?>
                        <span class="erro-campo"><?= escaparHome($errosPedido['detalhes']) ?></span>
                    <?php endif; ?>
                </fieldset>

                <fieldset class="grupo-localizacao">
                    <legend>Localização atual <span>(opcional)</span></legend>
                    <label class="autorizacao-gps" for="autorizar-gps">
                        <input type="checkbox" id="autorizar-gps">
                        <span>Autorizo o envio da minha localização atual como origem deste pedido.</span>
                    </label>
                    <button class="botao-localizacao" id="localizar-me" type="button" disabled>
                        <span aria-hidden="true">◎</span> Usar localização atual
                    </button>
                    <p class="estado-gps" id="estado-localizacao" role="status" aria-live="polite">
                        Pode introduzir a origem manualmente. A posição só é recolhida após autorização.
                    </p>
                </fieldset>

                <fieldset class="grupo-opcoes">
                    <legend>4. Opção de transporte</legend>
                    <label class="opcao-orcamento" for="opcao-orcamento">
                        <input type="radio" id="opcao-orcamento" name="opcao_transporte" value="analise" checked>
                        <span class="opcao-orcamento-conteudo">
                            <strong>Pedido de orçamento</strong>
                            <span>Compatibilidade da viatura e preço pendentes de confirmação.</span>
                        </span>
                        <span class="preco-pendente">Por confirmar</span>
                    </label>
                    <p class="nota-opcoes">Ainda não existe uma tabela tarifária ou catálogo de viaturas configurado.</p>
                    <?php if (isset($errosPedido['opcao_transporte'])): ?>
                        <span class="erro-campo"><?= escaparHome($errosPedido['opcao_transporte']) ?></span>
                    <?php endif; ?>
                </fieldset>

                <?php if (!$clienteAutenticado): ?>
                    <p class="aviso-autenticacao">Para enviar o pedido, terá de iniciar sessão. Ainda não tem conta? <a href="./cadastrar-se.php">Criar conta</a>.</p>
                <?php endif; ?>
                <button class="botao-enviar" type="submit">
                    <?= $clienteAutenticado ? 'Enviar pedido' : 'Iniciar sessão para enviar' ?>
                    <span aria-hidden="true">↗</span>
                </button>
                <p class="nota-confirmacao">O pedido só será uma viagem confirmada depois de um motorista elegível o aceitar.</p>
            </form>

            <section class="secao-acompanhamento" aria-labelledby="titulo-acompanhamento">
                <div class="cabecalho-acompanhamento">
                    <div>
                        <p class="sobretitulo-pedido">Os seus pedidos</p>
                        <h2 id="titulo-acompanhamento">Acompanhe o estado</h2>
                    </div>
                </div>
                <?php if (!$clienteAutenticado): ?>
                    <p class="estado-vazio">Inicie sessão para consultar os seus pedidos.</p>
                <?php elseif ($erroPedidos !== ''): ?>
                    <p class="aviso-pedido aviso-erro" role="alert"><?= escaparHome($erroPedidos) ?></p>
                <?php elseif (!$pedidosCliente): ?>
                    <p class="estado-vazio">Ainda não tem pedidos. Os pedidos enviados aparecerão aqui.</p>
                <?php else: ?>
                    <ul class="lista-pedidos">
                        <?php foreach ($pedidosCliente as $pedido): ?>
                            <?php
                            $estadoPedido = $estadosPedido[$pedido['estado']] ?? 'Estado em atualização';
                            $servicoNome = $servicosPedido[$pedido['servico']] ?? 'Transporte';
                            $localizacaoPartilhada = estadoPedidoAceite($pedido['estado'])
                                && (int) $pedido['motorista_partilha_localizacao'] === 1
                                && $pedido['latitude_motorista'] !== null
                                && $pedido['longitude_motorista'] !== null;
                            ?>
                            <li class="cartao-pedido">
                                <div class="pedido-cartao-topo">
                                    <strong><?= escaparHome($servicoNome) ?></strong>
                                    <span class="estado-pedido"><?= escaparHome($estadoPedido) ?></span>
                                </div>
                                <p><?= escaparHome($pedido['origem']) ?> <span aria-hidden="true">→</span> <?= escaparHome($pedido['destino']) ?></p>
                                <span class="pedido-orcamento">Orçamento pendente de confirmação</span>
                                <?php if ($localizacaoPartilhada): ?>
                                    <span class="pedido-localizacao">Localização do motorista partilhada com autorização.</span>
                                <?php elseif (estadoPedidoAceite($pedido['estado'])): ?>
                                    <span class="pedido-localizacao">A localização do motorista ainda não está disponível ou não foi partilhada.</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </section>

        <section class="painel-mapa" aria-labelledby="titulo-mapa" data-localizacoes="<?= escaparHome(json_encode($dadosMapa, JSON_THROW_ON_ERROR)) ?>">
            <div class="cabecalho-mapa">
                <div>
                    <p class="sobretitulo-pedido">Acompanhe o percurso</p>
                    <h2 id="titulo-mapa">Mapa</h2>
                    <p id="estado-mapa" role="status" aria-live="polite">
                        Sem localização partilhada. Nenhuma posição é apresentada sem autorização.
                    </p>
                </div>
                <span class="selo-mapa"><span aria-hidden="true"></span> OpenStreetMap</span>
            </div>
            <div id="mapa" role="region" aria-label="Mapa para acompanhar as localizações partilhadas"></div>
            <p class="nota-mapa">A localização do motorista só aparece depois da aceitação do pedido e se for partilhada com autorização.</p>
        </section>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="./public/js/home.js?v=<?= filemtime(__DIR__ . '/public/js/home.js') ?>" defer></script>
</body>

</html>
