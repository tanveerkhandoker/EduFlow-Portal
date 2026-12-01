<?php
function sendSmtpOtp($toEmail, $toName, $otpCode) {
    $smtpHost = "smtp.gmail.com";
    $smtpPort = 587;
    $smtpUser = "tanveerkhandoker11@gmail.com";   // <-- Put YOUR Gmail here
    $smtpPass = "ylfr yvnw srmp gjjn";           // <-- Put YOUR 16-letter App Password here (no spaces)

    $subject = "EduFlow University - Email Verification OTP";
    $body = "Hello $toName,\r\n\r\n"
          . "Your EduFlow University verification code is: $otpCode\r\n\r\n"
          . "Enter this 6-digit code on the verification page to activate your account.\r\n\r\n"
          . "Regards,\r\nEduFlow University Administration";

    try {
        $socket = fsockopen($smtpHost, $smtpPort, $errno, $errstr, 15);
        if (!$socket) {
            return ['sent' => false, 'message' => "SMTP Connection failed: $errstr"];
        }

        $read = fn() => fgets($socket, 515);
        $send = fn($cmd) => fwrite($socket, $cmd . "\r\n");

        $read();
        $send("EHLO localhost");
        while ($line = $read()) { if (substr($line, 3, 1) === ' ') break; }

        $send("STARTTLS");
        $read();
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            return ['sent' => false, 'message' => "TLS encryption failed."];
        }

        $send("EHLO localhost");
        while ($line = $read()) { if (substr($line, 3, 1) === ' ') break; }

        $send("AUTH LOGIN");
        $read();
        $send(base64_encode($smtpUser));
        $read();
        $send(base64_encode($smtpPass));
        $authResp = $read();

        if (strpos($authResp, '235') === false) {
            fclose($socket);
            return ['sent' => false, 'message' => "Gmail Login failed. Check your App Password."];
        }

        $send("MAIL FROM:<$smtpUser>");
        $read();
        $send("RCPT TO:<$toEmail>");
        $read();
        $send("DATA");
        $read();

        $headers = "From: EduFlow University <$smtpUser>\r\n"
                 . "To: $toName <$toEmail>\r\n"
                 . "Subject: $subject\r\n"
                 . "MIME-Version: 1.0\r\n"
                 . "Content-Type: text/plain; charset=UTF-8\r\n\r\n";

        $send($headers . $body . "\r\n.");
        $sendResp = $read();
        $send("QUIT");
        fclose($socket);

        if (strpos($sendResp, '250') !== false) {
            return ['sent' => true, 'message' => "A 6-digit OTP has been sent to $toEmail."];
        }
        return ['sent' => false, 'message' => "SMTP server rejected the email."];
    } catch (Exception $e) {
        return ['sent' => false, 'message' => "SMTP Error: " . $e->getMessage()];
    }
}
?>