<?php

namespace App\DTOs\Contact;

final readonly class SendContactMessageData
{
    public function __construct(
        public string $name,
        public string $email,
        public string $message,
    ) {}
}
