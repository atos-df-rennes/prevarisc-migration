<?php

namespace App\Service\Mail;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Configuration du Mailer Symfony basée sur les paramètres Prevarisc.
 *
 * Équivalent legacy : Service_Mail::__construct()
 * Construit dynamiquement la DSN Mailer selon la configuration Apache.
 */
class MailerConfiguration
{
    /**
     * @param string $transport  Type transport (smtp, sendmail, mail)
     * @param string $host       Hôte SMTP ou chemin sendmail
     * @param string $port       Port SMTP (optionnel)
     * @param string $username   Username SMTP (optionnel)
     * @param string $password   Password SMTP (optionnel)
     * @param string $sender     Email expéditeur
     * @param string $senderName Nom expéditeur (optionnel)
     * @param bool   $enabled    Mail activé
     */
    public function __construct(
        #[Autowire(param: 'app.mail_transport')]
        private readonly string $transport,
        #[Autowire(param: 'app.mail_host')]
        private readonly string $host,
        #[Autowire(param: 'app.mail_port')]
        private readonly string $port,
        #[Autowire(param: 'app.mail_username')]
        private readonly string $username,
        #[Autowire(param: 'app.mail_password')]
        private readonly string $password,
        #[Autowire(param: 'app.mail_sender')]
        private readonly string $sender,
        #[Autowire(param: 'app.mail_sender_name')]
        private readonly string $senderName,
        #[Autowire(param: 'app.mail_enabled')]
        private readonly bool $enabled,
    ) {
    }

    /**
     * Construit la DSN Symfony Mailer selon la configuration.
     *
     * Formats supportés :
     * - smtp://user:pass@host:port (avec authentification)
     * - smtp://host:port (sans authentification)
     * - sendmail://default (sendmail local)
     *
     * @return string DSN Symfony Mailer
     */
    public function getDsn(): string
    {
        if (!$this->enabled) {
            // Mailer désactivé : utilise transport null
            return 'null://null';
        }

        return match ($this->transport) {
            'smtp' => $this->buildSmtpDsn(),
            'sendmail', 'mail' => 'sendmail://default',
            // Fallback : utilise null transport
            default => 'null://null',
        };
    }

    /**
     * Construit la DSN SMTP avec authentification optionnelle.
     *
     * @return string DSN SMTP
     */
    private function buildSmtpDsn(): string
    {
        $dsn = 'smtp://';

        // Authentification si username ET password renseignés
        if ('' !== $this->username && '' !== $this->password) {
            $dsn .= rawurlencode($this->username).':'.rawurlencode($this->password).'@';
        }

        // Hôte (requis)
        $dsn .= $this->host;

        // Port (optionnel)
        if ('' !== $this->port) {
            $dsn .= ':'.$this->port;
        }

        return $dsn;
    }

    /**
     * Retourne l'email expéditeur.
     *
     * @return string Email expéditeur
     */
    public function getSender(): string
    {
        return $this->sender;
    }

    /**
     * Retourne le nom expéditeur (si configuré).
     *
     * @return string Nom expéditeur ou chaîne vide
     */
    public function getSenderName(): string
    {
        return $this->senderName;
    }

    /**
     * Vérifie si le mailer est activé.
     *
     * @return bool True si activé
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }
}
