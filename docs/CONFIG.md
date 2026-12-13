# Configuration reference

Typed PHP objects. There is no YAML DSL.

## IngressAllowlist

`IngressExposure(LogicalRoute, IngressAuth::Public|User, permissions, maxBodyBytes, timeoutSeconds, requiredTenant?)`

## GatewayLimits

Default max body 1 MiB, timeout 10s. Per-exposure limits may be stricter.

## SelfDestinationGuard

`selfInstanceIds` and `selfBaseUrls` of this Aggregator process.

## Authentication

`GemvcJwtIngressGate(GemvcJwtUserAuthenticator)` with strict `TOKEN_AUDIENCE`.

## Resolution

- Static: `StaticServiceCatalog` + `StaticServiceResolver`
- Registry: `RegistryBackedResolver(RegistryReader)` using local/cached reader only

## Timeouts and size

`IngressExposure::$timeoutSeconds` becomes `InvocationRequest::$deadlineSeconds` (max 120). Body over the exposure or gateway limit returns 413 without downstream invocation.
