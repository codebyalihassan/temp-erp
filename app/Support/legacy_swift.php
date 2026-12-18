<?php

/**
 * Minimal SwiftMailer-compatible shims on top of Symfony Mailer.
 */

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

if (!class_exists('Swift_SmtpTransport', false)) {
    class Swift_SmtpTransport
    {
        protected string $host;
        protected int $port;
        protected ?string $encryption;
        protected ?string $username = null;
        protected ?string $password = null;

        public function __construct(string $host, int $port = 25, ?string $encryption = null)
        {
            $this->host = $host;
            $this->port = $port;
            $this->encryption = $encryption;
        }

        public function setUsername(string $username): self
        {
            $this->username = $username;

            return $this;
        }

        public function setPassword(string $password): self
        {
            $this->password = $password;

            return $this;
        }

        public function getDsn(): string
        {
            $scheme = ($this->encryption === 'ssl') ? 'smtps' : 'smtp';
            $user = $this->username !== null ? rawurlencode($this->username) : '';
            $pass = $this->password !== null ? rawurlencode($this->password) : '';
            $auth = ($user !== '' || $pass !== '') ? "{$user}:{$pass}@" : '';

            return sprintf('%s://%s%s:%d', $scheme, $auth, $this->host, $this->port);
        }
    }
}

if (!class_exists('Swift_Message', false)) {
    class Swift_Message
    {
        protected string $subject;
        protected array $from = [];
        protected array $to = [];
        protected string $body = '';
        protected string $contentType = 'text/plain';

        public function __construct(string $subject = '')
        {
            $this->subject = $subject;
        }

        public function setSubject(string $subject): self
        {
            $this->subject = $subject;

            return $this;
        }

        public function setFrom($addresses, ?string $name = null): self
        {
            $this->from = $this->normalizeAddresses($addresses, $name);

            return $this;
        }

        public function setTo($addresses, ?string $name = null): self
        {
            $this->to = $this->normalizeAddresses($addresses, $name);

            return $this;
        }

        public function setBody($body, string $contentType = 'text/plain'): self
        {
            $this->body = is_string($body) ? $body : (string) $body;
            $this->contentType = $contentType;

            return $this;
        }

        public function toEmail(): Email
        {
            $email = (new Email())->subject($this->subject);

            foreach ($this->from as $address => $name) {
                $email->from(new Address($address, $name ?: ''));
            }

            foreach ($this->to as $address => $name) {
                $email->addTo(new Address($address, $name ?: ''));
            }

            if (stripos($this->contentType, 'html') !== false) {
                $email->html($this->body);
            } else {
                $email->text($this->body);
            }

            return $email;
        }

        protected function normalizeAddresses($addresses, ?string $name = null): array
        {
            if (is_string($addresses)) {
                return [$addresses => $name];
            }

            $normalized = [];
            foreach ((array) $addresses as $key => $value) {
                if (is_int($key)) {
                    $normalized[$value] = null;
                } else {
                    $normalized[$key] = $value;
                }
            }

            return $normalized;
        }
    }
}

if (!class_exists('Swift_Mailer', false)) {
    class Swift_Mailer
    {
        protected Swift_SmtpTransport $transport;

        public function __construct(Swift_SmtpTransport $transport)
        {
            $this->transport = $transport;
        }

        public function send(Swift_Message $message): int
        {
            $mailer = new Mailer(Transport::fromDsn($this->transport->getDsn()));
            $mailer->send($message->toEmail());

            return 1;
        }
    }
}
