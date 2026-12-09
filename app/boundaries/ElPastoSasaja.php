<?php
use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

// «boundary» El. pašto sąsaja – ryšys su išoriniu aktoriumi „El. pašto serveris“ (SMTP).
class ElPastoSasaja {
    public function __construct() {
        if (!in_array(strtolower(MAIL_HOST), ['localhost', '127.0.0.1', '::1'], true)) {
            throw new RuntimeException('Bandomieji laiškai leidžiami tik per vietinį SMTP, pvz., Mailpit (127.0.0.1).');
        }
        $autoload = __DIR__ . '/../../vendor/autoload.php';
        if (!is_file($autoload)) {
            throw new RuntimeException('PHPMailer nerastas. Projekto kataloge paleiskite „composer install“.');
        }
        require_once $autoload;
    }

    public function siusti(string $gavejas, string $tema, string $html): void {
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = MAIL_HOST;
            $mail->Port = (int)MAIL_PORT;
            $mail->Timeout = 5;
            $mail->SMTPAuth = MAIL_USERNAME !== '';
            if ($mail->SMTPAuth) {
                $mail->Username = MAIL_USERNAME;
                $mail->Password = MAIL_PASSWORD;
            }
            if (MAIL_ENCRYPTION === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif (MAIL_ENCRYPTION === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
            $mail->addAddress($gavejas);
            $mail->isHTML(true);
            $mail->Subject = $tema;
            $mail->Body = $html;
            $mail->AltBody = trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $mail->send();
        } catch (MailerException $ex) {
            throw new RuntimeException('Nepavyko išsiųsti laiško adresu ' . $gavejas . ': ' . $ex->getMessage(), 0, $ex);
        }
    }
}
