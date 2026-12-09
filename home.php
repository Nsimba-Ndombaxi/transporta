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
                <input type="hidden" name="origem_latitude" id="origem-latitude" value="">
                <input type="hidden" name="origem_longitude" id="origem-longitude" value="">
                <input type="hidden" name="destino_latitude" id="destino-latitude" value="">
                <input type="hidden" name="destino_longitude" id="destino-longitude" value="">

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
                            placeholder="Ex.: Kikolo, Luanda" maxlength="255" autocomplete="off" required>
                        <?php if (isset($errosPedido['origem'])): ?>
                            <span class="erro-campo"><?= escaparHome($errosPedido['origem']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="campo-pedido">
                        <label for="destino">Destino</label>
                        <input type="text" name="destino" id="destino" value="<?= escaparHome($dadosPedido['destino']) ?>"
                            placeholder="Ex.: Cacuaco, Luanda" maxlength="255" autocomplete="off" required>
                        <?php if (isset($errosPedido['destino'])): ?>
                            <span class="erro-campo"><?= escaparHome($errosPedido['destino']) ?></span>
                        <?php endif; ?>
                    </div>
                    <button class="botao-calcular-rota" id="encontrar-rota" type="button">
                        Encontrar caminho
                    </button>
                    <p class="estado-rota" id="estado-rota" role="status" aria-live="polite">
                        Introduza a origem e o destino e calcule o percurso.
                    </p>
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
                    <p id="estado-mapa">O trajeto calculado será apresentado neste mapa.</p>
                </div>
                <span class="selo-mapa"><span aria-hidden="true"></span> OpenStreetMap</span>
            </div>
            <div id="mapa" role="region" aria-label="Mapa da rota entre a origem e o destino"></div>
            <ul class="legenda-mapa" aria-label="Legenda do mapa">
                <li><span class="legenda-ponto legenda-origem" aria-hidden="true"></span>Origem</li>
                <li><span class="legenda-ponto legenda-destino" aria-hidden="true"></span>Destino</li>
                <li><span class="legenda-linha" aria-hidden="true"></span>Rota</li>
            </ul>
            <section class="resumo-rota" id="resumo-rota" aria-labelledby="titulo-resumo-rota" aria-live="polite" hidden>
                <h3 id="titulo-resumo-rota">
                    <span class="icone-resumo-rota" aria-hidden="true">
                        <svg viewBox="0 0 24 24" focusable="false">
                            <path d="M5 19V5m0 14h14M5 5l5 5 4-4 5 5"></path>
                            <circle cx="5" cy="5" r="2"></circle>
                            <circle cx="18" cy="11" r="2"></circle>
                        </svg>
                    </span>
                    Resumo da viagem
                </h3>
                <dl>
                    <div class="resumo-etapa resumo-etapa-origem"><dt>Origem</dt><dd id="resumo-origem"></dd></div>
                    <div class="resumo-etapa resumo-etapa-destino"><dt>Destino</dt><dd id="resumo-destino"></dd></div>
                    <div class="resumo-metrica resumo-metrica-distancia"><dt>Distância</dt><dd id="resumo-distancia"></dd></div>
                    <div class="resumo-metrica resumo-metrica-duracao"><dt>Tempo estimado</dt><dd id="resumo-duracao"></dd></div>
                </dl>
            </section>
            <p class="nota-mapa">As localidades são pesquisadas pelo Nominatim e OpenStreetMap. A rota e as estimativas são fornecidas pelo OSRM.</p>
        </section>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="./public/js/home.js?v=<?= filemtime(__DIR__ . '/public/js/home.js') ?>" defer></script>
</body>

</html>
