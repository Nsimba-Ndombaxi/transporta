<?php
require_once __DIR__ . '/model/cadastrar.php';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fffaf8">
    <meta name="description" content="Crie a sua conta Transporta para encontrar o transporte certo para si.">
     <link rel="icon" href="./public/img/transporta-favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="./public/css/index.css">
    <link rel="stylesheet" href="./public/css/cadastrar-se.css?v=<?= filemtime(__DIR__ . '/public/css/cadastrar-se.css') ?>">
    <link rel="stylesheet" href="./public/css/navegacao.css">
    <title>Cadastrar-se | Transporta</title>
</head>

<body>
    <a class="atalho-conteudo" href="#conteudo">Saltar para o conteúdo</a>
    <header class="cabecalho">
        <nav class="navegacao" aria-label="Navegação principal">
            <a class="marca" href="./index.php" aria-label="Transporta — página inicial">
                <img src="./public/img/transporta-2.png" alt="">
                <span>transporta<span class="marca-ponto">.</span></span>
            </a>
            <div class="cadastro-acesso">
                <span>Já tem conta?</span>
                <a class="link-entrar" href="./login.php">Entrar</a>
            </div>
        </nav>
    </header>

    <main class="cadastro-pagina" id="conteudo">
        <section class="cadastro-intro" aria-labelledby="titulo-cadastro">
            <p class="etiqueta"><span class="etiqueta-ponto" aria-hidden="true"></span> O próximo caminho começa aqui</p>
            <h1 id="titulo-cadastro">Crie a sua conta.<br><span>O resto é caminho.</span></h1>
            <p class="cadastro-descricao">Reboque, autocarro ou transporte de materiais: conte-nos quem é para começar.</p>
            <div class="cadastro-nota" aria-hidden="true">
                <span class="cadastro-nota-ponto"></span>
                <span>Uma conta para encontrar o transporte certo.</span>
            </div>
        </section>

        <section class="cadastro-formulario" aria-label="Dados da conta">
            <?php if ($mensagemSucesso !== ''): ?>
                <div class="cadastro-alerta cadastro-sucesso" role="status" aria-live="polite">
                    <p><?= htmlspecialchars($mensagemSucesso, ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="./login.php">Iniciar sessão <span aria-hidden="true">↗</span></a>
                </div>
            <?php else: ?>
                <div class="cadastro-form-cabecalho">
                    <p class="sobretitulo">Registo de cliente</p>
                    <h2>Os seus dados</h2>
                    <p>Preencha os campos para criar a sua conta.</p>
                </div>

                <?php if (!empty($errosCadastro['geral'])): ?>
                    <div class="cadastro-alerta cadastro-erro-geral" role="alert">
                        <?= htmlspecialchars($errosCadastro['geral'], ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form class="cadastro-form" action="" method="post" enctype="multipart/form-data" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_cadastro'], ENT_QUOTES, 'UTF-8') ?>">

                    <div class="cadastro-campo">
                        <label for="nome-completo">Nome completo</label>
                        <input
                            type="text"
                            name="nome_completo"
                            id="nome-completo"
                            value="<?= htmlspecialchars($dadosCadastro['nome_completo'], ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Ex.: Maria Silva"
                            autocomplete="name"
                            minlength="3"
                            maxlength="120"
                            aria-invalid="<?= isset($errosCadastro['nome_completo']) ? 'true' : 'false' ?>"
                            aria-describedby="erro-nome-completo"
                            required>
                        <span class="cadastro-mensagem-erro" id="erro-nome-completo" <?= isset($errosCadastro['nome_completo']) ? '' : 'hidden' ?>>
                            <?= htmlspecialchars($errosCadastro['nome_completo'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <div class="cadastro-grelha-campos">
                        <div class="cadastro-campo">
                            <label for="email">E-mail</label>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                value="<?= htmlspecialchars($dadosCadastro['email'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="nome@exemplo.com"
                                autocomplete="email"
                                maxlength="254"
                                aria-invalid="<?= isset($errosCadastro['email']) ? 'true' : 'false' ?>"
                                aria-describedby="erro-email"
                                required>
                            <span class="cadastro-mensagem-erro" id="erro-email" <?= isset($errosCadastro['email']) ? '' : 'hidden' ?>>
                                <?= htmlspecialchars($errosCadastro['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="cadastro-campo">
                            <label for="telefone">Número de telefone</label>
                            <input
                                type="tel"
                                name="telefone"
                                id="telefone"
                                value="<?= htmlspecialchars($dadosCadastro['telefone'], ENT_QUOTES, 'UTF-8') ?>"
                                placeholder="+244 900 000 000"
                                autocomplete="tel"
                                inputmode="tel"
                                maxlength="25"
                                aria-invalid="<?= isset($errosCadastro['telefone']) ? 'true' : 'false' ?>"
                                aria-describedby="ajuda-telefone erro-telefone"
                                required>
                            <span class="cadastro-ajuda" id="ajuda-telefone">Inclua o indicativo do país.</span>
                            <span class="cadastro-mensagem-erro" id="erro-telefone" <?= isset($errosCadastro['telefone']) ? '' : 'hidden' ?>>
                                <?= htmlspecialchars($errosCadastro['telefone'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                    </div>

                    <div class="cadastro-campo">
                        <label for="senha">Senha</label>
                        <div class="cadastro-senha-campo">
                            <input
                                type="password"
                                name="senha"
                                id="senha"
                                placeholder="Crie uma senha segura"
                                autocomplete="new-password"
                                minlength="8"
                                maxlength="72"
                                aria-invalid="<?= isset($errosCadastro['senha']) ? 'true' : 'false' ?>"
                                aria-describedby="ajuda-senha erro-senha"
                                required>
                        </div>
                        <span class="cadastro-ajuda" id="ajuda-senha">Use pelo menos 8 caracteres.</span>
                        <span class="cadastro-mensagem-erro" id="erro-senha" <?= isset($errosCadastro['senha']) ? '' : 'hidden' ?>>
                            <?= htmlspecialchars($errosCadastro['senha'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <div class="cadastro-campo">
                        <label for="confirmar-senha">Confirmar senha</label>
                        <input
                            type="password"
                            name="confirmar_senha"
                            id="confirmar-senha"
                            placeholder="Repita a sua senha"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="72"
                            aria-invalid="<?= isset($errosCadastro['confirmar_senha']) ? 'true' : 'false' ?>"
                            aria-describedby="erro-confirmar-senha"
                            required>
                        <span class="cadastro-mensagem-erro" id="erro-confirmar-senha" <?= isset($errosCadastro['confirmar_senha']) ? '' : 'hidden' ?>>
                            <?= htmlspecialchars($errosCadastro['confirmar_senha'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <div class="cadastro-visibilidade-senhas">
                        <label class="cadastro-mostrar-senha" for="ver-senha">
                            <input type="checkbox" id="ver-senha" aria-controls="senha confirmar-senha">
                            <span>Mostrar senha</span>
                        </label>
                    </div>

                    <button class="botao cadastro-botao" type="submit">Criar conta <span aria-hidden="true">↗</span></button>
                </form>
                <p class="cadastro-privacidade">Os seus dados são usados para criar e gerir a sua conta.</p>
            <?php endif; ?>
            </section>
    </main>
    <script src="./public/js/cadastrar-se.js?v=<?= filemtime(__DIR__ . '/public/js/cadastrar-se.js') ?>" defer></script>

</html>