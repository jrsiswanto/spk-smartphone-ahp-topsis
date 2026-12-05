<?php

function smtpReadResponse($socket, array $expected): string {
    $response='';
    do {
        $line=fgets($socket, 515);
        if ($line===false) throw new RuntimeException('Koneksi SMTP terputus.');
        $response.=$line;
    } while (isset($line[3]) && $line[3]==='-');
    $code=(int)substr($response,0,3);
    if (!in_array($code,$expected,true)) throw new RuntimeException('SMTP menolak perintah ('.$code.').');
    return $response;
}

function smtpCommand($socket, string $command, array $expected): string {
    if (fwrite($socket,$command."\r\n")===false) throw new RuntimeException('Gagal mengirim perintah SMTP.');
    return smtpReadResponse($socket,$expected);
}

function sendAppEmail(string $to, string $subject, string $body): bool {
    $from=getenv('SPK_MAIL_FROM') ?: 'no-reply@localhost';
    if (!filter_var($to,FILTER_VALIDATE_EMAIL) || !filter_var($from,FILTER_VALIDATE_EMAIL)) {
        error_log('SPK mail configuration contains an invalid email address.');
        return false;
    }
    $host=trim((string)getenv('SPK_SMTP_HOST'));
    if ($host==='') return function_exists('mail') && @mail($to,$subject,$body,"From: {$from}\r\nContent-Type: text/plain; charset=UTF-8");
    $port=(int)(getenv('SPK_SMTP_PORT') ?: 587);
    $secure=strtolower((string)(getenv('SPK_SMTP_SECURE') ?: 'tls'));
    $username=(string)getenv('SPK_SMTP_USER');
    $password=(string)getenv('SPK_SMTP_PASS');
    $target=($secure==='ssl'?'ssl://':'tcp://').$host.':'.$port;
    $socket=@stream_socket_client($target,$errno,$errstr,15,STREAM_CLIENT_CONNECT);
    if (!$socket) { error_log('SPK SMTP connection failed: '.$errstr.' ('.$errno.').'); return false; }
    stream_set_timeout($socket,15);
    try {
        smtpReadResponse($socket,[220]);
        $hello=gethostname() ?: 'localhost';
        smtpCommand($socket,'EHLO '.$hello,[250]);
        if ($secure==='tls') {
            smtpCommand($socket,'STARTTLS',[220]);
            if (!stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('Negosiasi TLS SMTP gagal.');
            smtpCommand($socket,'EHLO '.$hello,[250]);
        } elseif (!in_array($secure,['ssl','none'],true)) {
            throw new RuntimeException('SPK_SMTP_SECURE harus tls, ssl, atau none.');
        }
        if ($username!=='') {
            smtpCommand($socket,'AUTH LOGIN',[334]);
            smtpCommand($socket,base64_encode($username),[334]);
            smtpCommand($socket,base64_encode($password),[235]);
        }
        smtpCommand($socket,'MAIL FROM:<'.$from.'>',[250]);
        smtpCommand($socket,'RCPT TO:<'.$to.'>',[250,251]);
        smtpCommand($socket,'DATA',[354]);
        $encodedSubject='=?UTF-8?B?'.base64_encode($subject).'?=';
        $message="From: {$from}\r\nTo: {$to}\r\nSubject: {$encodedSubject}\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n".str_replace(["\r\n","\r","\n"],"\r\n",$body);
        $message=preg_replace('/(^|\r\n)\./','$1..',$message);
        if (fwrite($socket,$message."\r\n.\r\n")===false) throw new RuntimeException('Gagal mengirim isi email.');
        smtpReadResponse($socket,[250]);
        smtpCommand($socket,'QUIT',[221]);
        fclose($socket);
        return true;
    } catch (Throwable $e) {
        error_log('SPK SMTP delivery failed: '.$e->getMessage());
        fclose($socket);
        return false;
    }
}
