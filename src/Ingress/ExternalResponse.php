<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Ingress;

use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;
use Gemvc\Mesh\Contracts\Transport\HeaderMap;
use Gemvc\Mesh\Aggregator\Gateway\GatewayErrorKind;

final readonly class ExternalResponse
{
    public function __construct(
        public int $status,
        public HeaderMap $headers,
        public ApplicationPayload $payload,
        public ?GatewayErrorKind $gatewayError = null,
    ) {
    }

    public function isGatewayError(): bool
    {
        return $this->gatewayError instanceof GatewayErrorKind;
    }
}
