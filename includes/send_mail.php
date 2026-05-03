<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../PHPMailer/src/Exception.php';
require __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer/src/SMTP.php';

function sendMail($to, $subject, $bodyContent){

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'keyurpatel4577@gmail.com';
        $mail->Password   = 'xlfl fqpp xtat vdsr';
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        $mail->setFrom('keyurpatel4577@gmail.com', 'NB Secure Bank');
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = $subject;

        $mail->Body = "
        <div style='font-family:Arial;padding:20px;background:#f4f6f9'>
            <div style='max-width:600px;margin:auto;background:white;padding:20px;border-radius:10px'>
                <h2 style='color:#1e0033;text-align:center'>NB Secure Bank</h2>
                <hr>
                $bodyContent
                <hr>
                <p style='font-size:12px;color:gray;text-align:center'>
                    Automated email from NB Secure Bank.
                </p>
            </div>
        </div>
        ";

        $mail->send();
        return true;

    } catch (Exception $e) {
        return false;
    }
}
