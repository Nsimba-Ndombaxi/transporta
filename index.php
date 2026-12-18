<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fffaf8">
    <meta name="description" content="Reboque, aluguer de autocarro e transporte de materiais. Encontre o serviço de transporte certo para si na Transporta.">
    <link rel="icon" href="./public/img/transporta-favicon.ico" type="image/x-icon">
    <link rel="manifest" href="./public/manifest.webmanifest">
    <link rel="stylesheet" href="./public/css/index.css">
    <link rel="stylesheet" href="./public/css/navegacao.css">
    <title>Transporta — o transporte certo para cada necessidade</title>
</head>

<body>
    <a class="atalho-conteudo" href="#conteudo">Saltar para o conteúdo</a>
    
    <header class="cabecalho">
        <nav class="navegacao" aria-label="Navegação principal">
            <a class="marca" href="./index.php" aria-label="Transporta — página inicial">
                <img src="./public/img/transporta-2.png" alt="">
                <span>transporta<span class="marca-ponto">.</span></span>
            </a>

            <button class="navegacao-hamburguer" id="navegacao-hamburguer" type="button"
                aria-label="Abrir menu principal" aria-controls="navegacao-acoes" aria-expanded="false">
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
                <span aria-hidden="true"></span>
            </button>

            <div class="navegacao-acoes" id="navegacao-acoes">
                <a class="link-entrar" href="#conteudo">Inicio</a>
                <a class="link-entrar" href="#titulo-servicos">Serviços</a>
                <a class="link-entrar" href="#rodape">Contacto</a>
                <a class="link-entrar" href="./login.php">Login</a>
                <a class="botao botao-pequeno" href="./cadastrar-se.php">Criar conta <span aria-hidden="true">↗</span></a>
            </div>
        </nav>
    </header>
    <button class="navegacao-fundo" id="navegacao-fundo" type="button" aria-label="Fechar menu principal" tabindex="-1"></button>

    <main id="conteudo">
        <section class="destaque" aria-labelledby="titulo-principal">
            <div class="destaque-conteudo" data-revelar>
                <p class="etiqueta"><span class="etiqueta-ponto" aria-hidden="true"></span> A caminho do que precisa</p>
                <h1 id="titulo-principal">O transporte certo, <span>sem complicações.</span></h1>
                <p class="frase-destaque" data-frase-destaque>
                    <span class="frase-destaque-texto" data-frase-texto>Encontre o transporte certo para a sua viagem.</span>
                </p>
                <p class="destaque-descricao">
                    Do reboque a uma viagem de grupo, encontre uma solução de transporte adequada ao seu pedido.
                </p>
                <div class="destaque-acoes">
                    <a class="botao" href="./cadastrar-se.php">Começar agora <span aria-hidden="true">↗</span></a>
                    <a class="link-servicos" href="#" id="instalar" hidden> Instalar como App <span aria-hidden="true">-></span></a>
                    <a class="link-servicos" href="#servicos" id="link_servicos" > Nossos serviços <span aria-hidden="true">↓</span></a>
                </div>
                <p class="nota-destaque">Crie a sua conta e escolha o serviço de que precisa.</p>
            </div>

            <div class="fundo-percurso" aria-hidden="true"></div>
        </section>

        <section class="servicos secao" id="servicos" aria-labelledby="titulo-servicos">
            <div class="cabecalho-secao">
                <div data-revelar>
                    <p class="sobretitulo">Encontre a sua solução</p>
                    <h2 id="titulo-servicos">Um serviço para cada caminho.</h2>
                </div>
                <p class="descricao-secao" data-revelar>Escolha o que precisa. Nós ajudamos a encontrar o transporte adequado.</p>
            </div>

            <div class="grelha-servicos">
                <article class="cartao-servico" data-revelar>
                    <img src="./public/img/r.jpg" alt="Camião de reboque a transportar um automóvel" loading="lazy" decoding="async">
                    <span class="numero-servico">01</span>
                    <div class="cartao-servico-conteudo">
                        <h3>Reboque</h3>
                        <p>O seu veículo avariou? Peça o transporte adequado e partilhe a localização e os detalhes do veículo.</p>
                        <a href="./login.php" class="link-cartao">Pedir um reboque <span aria-hidden="true">↗</span></a>
                    </div>
                </article>

                <article class="cartao-servico" data-revelar>
                    <img src="./public/img/a.jpg" alt="Autocarro de passageiros estacionado" loading="lazy" decoding="async">
                    <span class="numero-servico">02</span>
                    <div class="cartao-servico-conteudo">
                        <h3>Aluguer de autocarro</h3>
                        <p>Organize excursões, viagens escolares e eventos com espaço para o seu grupo e o seu itinerário.</p>
                        <a href="./login.php" class="link-cartao">Planear uma viagem <span aria-hidden="true">↗</span></a>
                    </div>
                </article>

                <article class="cartao-servico" data-revelar>
                    <img src="./public/img/m.jpg" alt="Carrinha de carga carregada junto a um armazém" loading="lazy" decoding="async">
                    <span class="numero-servico">03</span>
                    <div class="cartao-servico-conteudo">
                        <h3>Transporte de materiais</h3>
                        <p>Leve compras, mobiliário ou materiais de construção. Descreva a carga para encontrar uma viatura adequada.</p>
                        <a href="./login.php" class="link-cartao">Transportar materiais <span aria-hidden="true">↗</span></a>
                    </div>
                </article>
            </div>
        </section>

        <section class="como-funciona" aria-labelledby="titulo-como-funciona">
            <div class="como-funciona-intro" data-revelar>
                <p class="sobretitulo">Simples desde o início</p>
                <h2 id="titulo-como-funciona">Do pedido ao destino, passo a passo.</h2>
                <p>Partilhe os detalhes do seu transporte e acompanhe o estado do pedido na plataforma.</p>
            </div>
            <ol class="passos">
                <li data-revelar>
                    <span class="passo-numero">01</span>
                    <div>
                        <h3>Escolha o serviço</h3>
                        <p>Selecione reboque, autocarro ou transporte de materiais.</p>
                    </div>
                </li>
                <li data-revelar>
                    <span class="passo-numero">02</span>
                    <div>
                        <h3>Conte-nos os detalhes</h3>
                        <p>Indique o percurso, a data e as informações importantes para o seu pedido.</p>
                    </div>
                </li>
                <li data-revelar>
                    <span class="passo-numero">03</span>
                    <div>
                        <h3>Acompanhe o pedido</h3>
                        <p>O serviço fica confirmado quando um motorista elegível o aceitar. A localização depende da disponibilidade.</p>
                    </div>
                </li>
            </ol>
        </section>

        <section class="chamada-final" aria-labelledby="titulo-chamada">
            <div data-revelar>
                <p class="sobretitulo">O próximo passo é seu</p>
                <h2 id="titulo-chamada">Pronto para seguir caminho?</h2>
                <p>Crie a sua conta e escolha o transporte de que precisa.</p>
            </div>
            <a class="botao botao-claro" href="./cadastrar-se.php">Começar agora <span aria-hidden="true">↗</span></a>
        </section>
    </main>

    <footer class="rodape" id="rodape">
        <a class="marca marca-rodape" href="./index.php" aria-label="Transporta — página inicial">
            <img src="./public/img/transporta-2.png" alt="">
            <span>transporta<span class="marca-ponto">.</span></span>
        </a>
        <div class="rodape-creditos">
            <p>&copy; <?= date('Y') ?> Criado por Nsimba Ndombaxi.</p>
            <div class="rodape-criador" aria-label="Dados do criador">
                <span>Telefone: 956807829  </span>
                <a href="https://github.com/Nsimba-Ndombaxi" target="_blank" rel="noopener noreferrer">GitHub <span aria-hidden="true">↗</span></a>
                <button class="botao-cookies" id="abrir-preferencias-cookies" type="button">Preferências de cookies</button>
            </div>
        </div>
    </footer>

    <aside class="aviso-cookies" id="aviso-cookies" role="dialog" aria-labelledby="titulo-cookies" aria-describedby="descricao-cookies" hidden>
        <div class="aviso-cookies-conteudo">
            <p class="aviso-cookies-etiqueta">A sua privacidade</p>
            <h2 id="titulo-cookies"> 🍪 Cookies no Transporta</h2>
            <p id="descricao-cookies">
                Usamos apenas cookies essenciais para manter a sessão e o funcionamento do site.
                Neste momento não existem cookies opcionais, ferramentas de análise ou publicidade.
            </p>
        </div>
        <div class="aviso-cookies-acoes">
            <button class="botao-cookies-acao botao-cookies-aceitar" id="aceitar-cookies" type="button">Aceitar todos</button>
            <button class="botao-cookies-acao" id="rejeitar-cookies" type="button">Rejeitar não essenciais</button>
            <button class="botao-cookies-acao botao-cookies-configurar" id="configurar-cookies" type="button">Configurar preferências</button>
        </div>
    </aside>

    <dialog class="dialogo-cookies" id="dialogo-cookies" aria-labelledby="titulo-preferencias-cookies">
        <form method="dialog" id="formulario-preferencias-cookies">
            <div class="dialogo-cookies-cabecalho">
                <div>
                    <p class="aviso-cookies-etiqueta">Definições</p>
                    <h2 id="titulo-preferencias-cookies">Preferências de cookies</h2>
                </div>
                <button class="dialogo-cookies-fechar" type="submit" value="fechar" aria-label="Fechar preferências">×</button>
            </div>

            <div class="preferencia-cookies">
                <div>
                    <h3>Essenciais</h3>
                    <p>Necessários para a sessão e para a autenticação. Não podem ser desativados.</p>
                </div>
                <span class="preferencia-cookies-estado">Sempre ativos</span>
            </div>

            <div class="preferencia-cookies">
                <div>
                    <h3>Não essenciais</h3>
                    <p>Não são usados neste momento. Não carregamos análise, publicidade ou rastreamento.</p>
                </div>
                <input type="checkbox" id="cookies-nao-essenciais" disabled aria-label="Cookies não essenciais, atualmente indisponíveis">
            </div>

            <div class="dialogo-cookies-acoes">
                <button class="botao-cookies-acao" id="repor-preferencias-cookies" type="button">Repor escolha</button>
                <button class="botao-cookies-acao botao-cookies-aceitar" type="submit" value="guardar">Guardar preferências</button>
            </div>
        </form>
    </dialog>

    <script src="./public/js/index.js?v=<?= filemtime(__DIR__ . '/public/js/index.js') ?>" defer></script>

    <script>
        let pedidoInstalacao;

        window.addEventListener("beforeinstallprompt", (evento) => {
            evento.preventDefault();
            pedidoInstalacao = evento;
            document.getElementById("instalar").hidden = false;
            document.getElementById("link_servicos").hidden = true;
        });

        document.getElementById("instalar").addEventListener("click", async () => {
            if (!pedidoInstalacao) return;

            pedidoInstalacao.prompt();
            await pedidoInstalacao.userChoice;
            pedidoInstalacao = null;
            document.getElementById("instalar").hidden = true;
            document.getElementById("link_servicos").hidden = false;

        });
    </script>
</body>

</html>