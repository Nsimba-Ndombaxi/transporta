<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}


if (empty($_SESSION['csrf_home'])) {
    $_SESSION['csrf_home'] = bin2hex(random_bytes(32));
}

$erroLogin = $_SESSION['erro_login'] ?? '';
unset($_SESSION['erro_login']);
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fffaf8">
    <meta name="description" content="Inicie sessão na plataforma Transporta.">
    <link rel="icon" href="./public/img/transporta-favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="./public/css/style.css">
    <link rel="stylesheet" href="./public/css/login.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <title>Iniciar sessão | Transporta</title>
</head>

<body>
    <a class="atalho-conteudo" href="#conteudo">Saltar para o conteúdo</a>
    <header class="cabecalho">
        <nav class="navegacao" aria-label="Navegação principal">
            <a class="marca" href="./index.php" aria-label="Transporta — página inicial">
                <img src="./public/img/transporta-2.png" alt="">
                <span>transporta<span class="marca-ponto">.</span></span>
            </a>
            <a class="link-conta" href="./cadastrar-se.php">Criar conta <span aria-hidden="true">↗</span></a>
        </nav>
    </header>

    <main class="login-layout" id="conteudo">
        <section class="login-formulario" aria-labelledby="titulo-login">
            <div class="login-conteudo">
                <p class="login-etiqueta">A sua viagem começa aqui</p>
                <h1 id="titulo-login">Que bom ter<br>de volta.</h1>
                <p class="login-introducao">Entre na sua conta para continuar.</p>

                <form class="login-form" action="./home.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_home'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php if ($erroLogin !== ''): ?>
                        <div class="login-alerta" role="alert"><?= htmlspecialchars($erroLogin, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endif; ?>
                    <div class="login-campo">
                        <label for="email">E-mail</label>
                        <input type="email" name="email" id="email" placeholder="nome@exemplo.com" autocomplete="email" required>
                    </div>
                    <div class="login-campo">
                        <div class="login-rotulo-senha">
                            <label for="senha">Senha</label>
                            <a href="./esqueci-senha.php">Esqueceu a senha?</a>
                        </div>
                        <input type="password" name="senha" id="senha" placeholder="A sua senha" autocomplete="current-password" required>
                    </div>
                    <div class="login-opcoes">
                        <label for="ver-senha"><input type="checkbox" id="ver-senha"> Mostrar senha</label>
                    </div>
                    <button class="login-botao" type="submit">Entrar <span aria-hidden="true">↗</span></button>
                </form>

                <p class="login-registo">Ainda não tem uma conta? <a href="./cadastrar-se.php">Criar conta</a></p>
                <p class="login-registo"><a href="./administrador.php">Acesso administrativo</a></p>
            </div>
        </section>
        <section class="login-mapa" aria-labelledby="titulo-mapa">
            <div class="mapa-cabecalho">
                <div class="mapa-introducao">
                    <p class="login-etiqueta">Encontre o seu caminho</p>
                    <h2 id="titulo-mapa">Explore a região</h2>
                    <p id="estado-localizacao" role="status" aria-live="polite">
                        Veja a sua localização e planeie o próximo passo.
                    </p>
                </div>
                <button id="localizar-me" type="button"><span aria-hidden="true">◎</span> Localizar-me</button>
            </div>
            <div id="mapa" role="region" aria-label="Mapa da sua localização"></div>
        </section>
    </main>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script src="./public/js/script.js"></script>
</body>

</html>