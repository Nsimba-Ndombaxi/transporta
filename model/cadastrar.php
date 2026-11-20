<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

$errosCadastro = [];
$dadosCadastro = [
	'nome_completo' => '',
	'email' => '',
	'telefone' => '',
];
$mensagemSucesso = $_SESSION['cadastro_sucesso'] ?? '';
unset($_SESSION['cadastro_sucesso']);

if (empty($_SESSION['csrf_cadastro'])) {
	$_SESSION['csrf_cadastro'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$dadosCadastro['nome_completo'] = preg_replace('/\s+/u', ' ', trim((string) ($_POST['nome_completo'] ?? '')));
	$dadosCadastro['email'] = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
	$telefoneOriginal = trim((string) ($_POST['telefone'] ?? ''));
	$dadosCadastro['telefone'] = preg_replace('/[^0-9+]/', '', $telefoneOriginal);
	$senha = (string) ($_POST['senha'] ?? '');
	$confirmacaoSenha = (string) ($_POST['confirmar_senha'] ?? '');

	if (!hash_equals($_SESSION['csrf_cadastro'], (string) ($_POST['csrf_token'] ?? ''))) {
		$errosCadastro['geral'] = 'A sessão expirou. Atualize a página e tente novamente.';
	}

	if (mb_strlen($dadosCadastro['nome_completo'], 'UTF-8') < 3 || mb_strlen($dadosCadastro['nome_completo'], 'UTF-8') > 120) {
		$errosCadastro['nome_completo'] = 'Informe um nome com 3 a 120 caracteres.';
	}

	if (strlen($dadosCadastro['email']) > 254 || !filter_var($dadosCadastro['email'], FILTER_VALIDATE_EMAIL)) {
		$errosCadastro['email'] = 'Informe um endereço de e-mail válido.';
	}

	if (!preg_match('/^\+?[0-9]{7,15}$/D', $dadosCadastro['telefone'])) {
		$errosCadastro['telefone'] = 'Informe um telefone com código do país e 7 a 15 dígitos.';
	}

	if (mb_strlen($senha, 'UTF-8') < 8 || strlen($senha) > 72) {
		$errosCadastro['senha'] = 'A senha deve ter pelo menos 8 caracteres e no máximo 72 bytes.';
	}

	if (!hash_equals($senha, $confirmacaoSenha)) {
		$errosCadastro['confirmar_senha'] = 'As senhas não coincidem.';
	}

	if (!$errosCadastro) {
		try {
			require_once __DIR__ . '/conexao.php';
			$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
			$pdo->exec(
				'CREATE TABLE IF NOT EXISTS clientes (
					id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
					nome_completo VARCHAR(120) NOT NULL,
					email VARCHAR(254) NOT NULL,
					telefone VARCHAR(16) NOT NULL,
					senha_hash VARCHAR(255) NOT NULL,
					criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
					UNIQUE KEY uq_clientes_email (email)
				) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
			);

			$consultaEmail = $pdo->prepare('SELECT id FROM clientes WHERE email = :email LIMIT 1');
			$consultaEmail->execute(['email' => $dadosCadastro['email']]);

			if ($consultaEmail->fetch()) {
				$errosCadastro['email'] = 'Este e-mail já está associado a uma conta.';
			} else {
				$inserirCliente = $pdo->prepare(
					'INSERT INTO clientes (nome_completo, email, telefone, senha_hash)
					VALUES (:nome_completo, :email, :telefone, :senha_hash)'
				);
				$inserirCliente->execute([
					'nome_completo' => $dadosCadastro['nome_completo'],
					'email' => $dadosCadastro['email'],
					'telefone' => $dadosCadastro['telefone'],
					'senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
				]);

				if ($inserirCliente->rowCount() !== 1) {
					throw new RuntimeException('Não foi possível confirmar a criação da conta.');
				}

				require_once __DIR__ . '/../vendor/autoload.php';

				$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
				$dotenv->load();

				require_once __DIR__ . '/../service/EmailSender.php';

				$emails = new EmailSender();

				$enviado = $emails->enviar(
					$dadosCadastro['email'],
					$dadosCadastro['nome_completo'],
					'Confirmação do cadastro',
					'<h1>Ola,' . $dadosCadastro['nome_completo'] . '!</h1><p>Seu cadastro foi feito com sucesso, pode acessar a plataforma atraves do link https://transporta.site.je/.</p>'
				);


				$_SESSION['cadastro_sucesso'] = 'Conta criada com sucesso. Já pode iniciar sessão.';
				unset($_SESSION['csrf_cadastro']);
				header('Location: ./cadastrar-se.php');
				exit;
			}
		} catch (PDOException $erro) {
			if ($erro->getCode() === '23000') {
				$errosCadastro['email'] = 'Este e-mail já está associado a uma conta.';
			} else {
				error_log($erro->getMessage());
				$errosCadastro['geral'] = 'Não foi possível concluir o cadastro agora. Tente novamente.';
			}
		} catch (Throwable $erro) {
			error_log($erro->getMessage());
			$errosCadastro['geral'] = 'Não foi possível concluir o cadastro agora. Tente novamente.';
		}
	}
}
