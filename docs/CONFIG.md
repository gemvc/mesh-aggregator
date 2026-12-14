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

- Static: `StaticServiceCatalog` + `StaticServiceResolver` from operator `MESH_PEER_*` (or equivalent) destination URLs.
- Dynamic: local `RegistryReader` (`LocalRegistry` / `CachedRegistryReader`) filled by mesh-sync. This is not a central per-request Registry lookup.
- Both modes are supported. They are independent authorizations.
- If both are configured, a static peer for the same service remains eligible even after a Registry removal. Registry removal does not revoke an independently authorized static route.
- If only dynamic routing is intended, omit static destination URLs and do not inject business `ServiceDefinition` entries from sync topology. Sync peer URLs are transport for mesh-sync, not Aggregator business destinations.
- A removed dynamic registration must not become reachable through an unintended static fallback. Keep static peers off when qualifying Registry routing.
- Destination membership revocation fail-closes in both modes. A revoked destination credential is not invoked.

## Timeouts and size

`IngressExposure::$timeoutSeconds` becomes `InvocationRequest::$deadlineSeconds` (max 120). Body over the exposure or gateway limit returns 413 without downstream invocation.
