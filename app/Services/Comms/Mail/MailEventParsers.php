<?php

namespace App\Services\Comms\Mail;

/** Webhook adaptörü kayıt defteri: rota parametresindeki sağlayıcı adından adaptörü bulur. */
class MailEventParsers
{
    /** @var array<string, MailEventParser> */
    private array $parsers = [];

    public function __construct()
    {
        $this->register(new GenericMailEventParser);
        $this->register(new MailgunEventParser);
        $this->register(new PostmarkEventParser);
    }

    public function register(MailEventParser $parser): void
    {
        $this->parsers[$parser->name()] = $parser;
    }

    public function find(string $name): ?MailEventParser
    {
        return $this->parsers[$name] ?? null;
    }
}
