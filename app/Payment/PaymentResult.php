<?php

namespace App\Payment;

class PaymentResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $status,
        public readonly ?string $errorMessage = null,
        public readonly ?array $providerResponse = null,
    ) {}

    public static function success(array $providerResponse = []): self
    {
        return new self(
            success: true,
            status: 'completed',
            providerResponse: $providerResponse,
        );
    }

    public static function failure(string $errorMessage, array $providerResponse = []): self
    {
        return new self(
            success: false,
            status: 'failed',
            errorMessage: $errorMessage,
            providerResponse: $providerResponse,
        );
    }

    public static function timeout(): self
    {
        return new self(
            success: false,
            status: 'timeout',
            errorMessage: 'Ödeme sağlayıcısı yanıt vermedi.',
        );
    }
}
