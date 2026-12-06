<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once dirname(__DIR__) . '/vendor/autoload.php';

final class EmailSender
{
    public function enviar(
        string $email,
        string $nome,
        string $titulo,
        string $conteudo
    ): bool {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->SMTPDebug = 0;
            $mail->Host       = $_ENV['SMTP_HOST'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $_ENV['SMTP_USERNAME'];
            $mail->Password   = $_ENV['SMTP_PASSWORD'];
            $mail->Port       = (int) ($_ENV['SMTP_PORT'] ?? 587);
            $mail->CharSet    = 'UTF-8';

            $encryption = strtolower($_ENV['SMTP_ENCRYPTION'] ?? 'tls');
            if ($encryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }

            $mail->setFrom(
                $_ENV['MAIL_FROM_ADDRESS'],
                $_ENV['MAIL_FROM_NAME'] ?? 'Minha aplicação'
            );
            $mail->addAddress($email, $nome);

            $mail->isHTML(true);
            $mail->Subject = $titulo;
            $mail->Body    = $conteudo;
            $mail->AltBody = trim(strip_tags($conteudo));

            return $mail->send();
        } catch (Exception $e) {
            error_log('Falha ao enviar e-mail: ' . $e->getMessage());
            return false;
        }
    }
}
