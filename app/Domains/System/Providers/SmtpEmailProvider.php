<?php

namespace App\Domains\System\Providers;

use App\Domains\System\Contracts\EmailProviderInterface;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Mailer as SymfonyMailer;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address as SymfonyAddress;
use Symfony\Component\Mime\Email as SymfonyEmail;

class SmtpEmailProvider implements EmailProviderInterface
{
    protected array $config;
    protected ?string $lastError = null;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function sendEmail(
        string $to,
        string $subject,
        string $body,
        ?string $attachmentPath = null,
        ?string $attachmentName = null
    ): bool {
        $this->lastError = null;

        try {
            $host = trim((string) ($this->config['host'] ?? config('mail.mailers.smtp.host')));
            $port = (int) ($this->config['port'] ?? config('mail.mailers.smtp.port', 587));
            $username = $this->config['username'] ?? config('mail.mailers.smtp.username');
            $password = $this->config['password'] ?? config('mail.mailers.smtp.password');
            $encryption = strtolower(trim((string) ($this->config['encryption'] ?? config('mail.mailers.smtp.encryption', ''))));
            $scheme = strtolower(trim((string) config('mail.mailers.smtp.scheme', '')));

            if (empty($host) || $port <= 0) {
                $this->lastError = 'SMTP host or port is not configured.';
                Log::error('SMTP Email delivery failed: ' . $this->lastError);
                return false;
            }

            // Port 465 / ssl / smtps requires implicit TLS in Symfony EsmtpTransport (Laravel 13 ignores legacy encryption key)
            $useImplicitTls = ($encryption === 'ssl' || $encryption === 'smtps' || $scheme === 'smtps' || $port === 465);

            $transport = new EsmtpTransport($host, $port, $useImplicitTls);
            if (!empty($username)) {
                $transport->setUsername((string) $username);
            }
            if (!empty($password)) {
                $transport->setPassword((string) $password);
            }

            $fromAddress = trim((string) ($this->config['from_address'] ?? config('mail.from.address')));
            if (empty($fromAddress) || str_ends_with(strtolower($fromAddress), '@example.com')) {
                $fromAddress = !empty($username) && filter_var($username, FILTER_VALIDATE_EMAIL)
                    ? (string) $username
                    : 'noreply@defineyoumore.com';
            }
            $fromName = trim((string) ($this->config['from_name'] ?? config('mail.from.name', 'MORE Hair Studio'))) ?: 'MORE Hair Studio';

            $plainText = trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</tr>'], "\n", $body))));

            $email = (new SymfonyEmail())
                ->from(new SymfonyAddress($fromAddress, $fromName))
                ->to(trim($to))
                ->subject($subject)
                ->html($body)
                ->text($plainText !== '' ? $plainText : $subject);

            if (!empty($attachmentPath) && is_file($attachmentPath) && is_readable($attachmentPath)) {
                $email->attachFromPath(
                    $attachmentPath,
                    $attachmentName ?: basename($attachmentPath),
                    str_ends_with(strtolower($attachmentName ?: $attachmentPath), '.pdf') ? 'application/pdf' : null
                );
            }

            $mailer = new SymfonyMailer($transport);
            $mailer->send($email);

            return true;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            Log::error("SMTP Email delivery failed to {$to}: " . $this->lastError);
            return false;
        }
    }

    public function validateConfiguration(array $config): bool
    {
        if (empty($config['host']) || empty($config['port']) || empty($config['username'])) {
            return false;
        }
        return true;
    }
}
