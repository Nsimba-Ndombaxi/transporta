<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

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
            $mail->SMTPDebug = 2;
            $mail->Debugoutput = 'html';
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
            echo 'Erro ao enviar: ' . $mail->ErrorInfo;
            return false;
        }
    }
}
