<?php
declare(strict_types=1);

/*
 You may not change or alter any portion of this comment or credits
 of supporting developers from this source code or any supporting source code
 which is considered copyrighted (c) material of the original comment or credit authors.

 This program is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

namespace Xmf\Notification;

use Xmf\Mail\SendmailRunner;

/**
 * Delivers notifications via email.
 *
 * Uses PHP's built-in mail() function by default. When a SendmailRunner
 * is provided, delegates to it for safer delivery with path validation.
 *
 * The recipient email is resolved via the $emailResolver callable,
 * which maps user ID -> email address. In production, this is typically
 * wired to XoopsUser lookup; in tests, a simple closure.
 *
 * @tier     infrastructure
 */
final class EmailChannel implements ChannelInterface
{
    /**
     * @param \Closure(int): ?string  $emailResolver   Maps userId -> email address (null = skip)
     * @param string                  $fromAddress      Sender address for From header
     * @param ?SendmailRunner         $sendmailRunner   Optional sendmail binary runner
     * @param ?string                 $sendmailPath     Path to sendmail binary (when runner provided)
     */
    public function __construct(
        private readonly \Closure $emailResolver,
        private readonly string $fromAddress = 'noreply@localhost',
        private readonly ?SendmailRunner $sendmailRunner = null,
        private readonly ?string $sendmailPath = null,
    ) {
    }

    public function name(): string
    {
        return 'email';
    }

    public function send(int $userId, NotificationPayload $payload): void
    {
        $email = ($this->emailResolver)($userId);
        if ($email === null || $email === '') {
            return;
        }

        if ($this->sendmailRunner !== null && $this->sendmailPath !== null) {
            $this->deliverViaSendmail($email, $payload);
        } else {
            $this->deliverViaMail($email, $payload);
        }
    }

    private function deliverViaMail(string $to, NotificationPayload $payload): void
    {
        $headers = "From: {$this->fromAddress}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";

        if ($payload->htmlBody !== '') {
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body = $payload->htmlBody;
        } else {
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $body = $payload->body;
        }

        $result = @mail($to, $payload->subject, $body, $headers);
        if ($result === false) {
            throw new \RuntimeException("mail() failed for recipient: {$to}");
        }
    }

    private function deliverViaSendmail(string $to, NotificationPayload $payload): void
    {
        $headers  = "To: {$to}\r\n";
        $headers .= "From: {$this->fromAddress}\r\n";
        $headers .= "Subject: {$payload->subject}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";

        if ($payload->htmlBody !== '') {
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body = $payload->htmlBody;
        } else {
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $body = $payload->body;
        }

        $rfc822 = $headers . "\r\n" . $body;

        /** @var string $sendmailPath */
        $sendmailPath = $this->sendmailPath;
        /** @var \Xmf\Mail\SendmailRunner $runner */
        $runner = $this->sendmailRunner;
        $runner->deliver($sendmailPath, $rfc822, $this->fromAddress);
    }
}
