<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Gateway;

enum GatewayErrorKind: string
{
    case InvalidAuthentication = 'invalid_authentication';
    case InsufficientPermissions = 'insufficient_permissions';
    case UnexposedOperation = 'unexposed_operation';
    case UnknownService = 'unknown_service';
    case NoEligibleDestination = 'no_eligible_destination';
    case RevokedOrUntrustedDestination = 'revoked_or_untrusted_destination';
    case StaleRegistryMetadata = 'stale_registry_metadata';
    case DownstreamTimeout = 'downstream_timeout';
    case TransportFailure = 'transport_failure';
    case InvalidAuthenticatedResponse = 'invalid_authenticated_response';
    case RoutingLoop = 'routing_loop';
    case OversizedRequest = 'oversized_request';
    case InvalidRequest = 'invalid_request';
}
