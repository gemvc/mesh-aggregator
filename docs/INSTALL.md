# Installation

Unpublished. After owner publication:

```bash
composer require gemvc/mesh-aggregator:0.1.0
```

Optional:

```bash
composer require gemvc/mesh-auth-gemvc:0.1.0
composer require gemvc/mesh-registry:0.1.0
```

## Dedicated Aggregator

1. Enroll a Mesh member (independent key and membership).
2. Provision an authority-signed Delegator Grant for that member (private key stays off the container).
3. Configure `IngressAllowlist` with explicit operations.
4. Point `StaticServiceResolver` or `RegistryBackedResolver` at trusted local metadata.
5. Serve `AggregatorHttpKernel` from a vhost that is not `/api/{Service}/{method}`.

## Auth application hosting Aggregator

Install `mesh-auth-gemvc`, set `TOKEN_AUDIENCE`, use `GemvcJwtIngressGate` for user-exposed operations. Local `/api` login routes remain GEMVC-native.

## Business service hosting Aggregator

Keep GEMVC `index.php` Bootstrap for `/api/...`. Dispatch other three-segment paths to `AggregatorHttpKernel` only when `MESH_AGGREGATOR=true`.

## Two independent Aggregators

Two processes, two memberships, two grants, two allowlists, two local Registry caches. No Aggregator-to-Aggregator protocol. Stopping one does not fail over clients automatically; callers must target a remaining Aggregator. Stopping every Aggregator process (and disabling the co-hosted capability) must leave direct Mesh HTTP between business services intact.

## Explicit external exposure

Only destinations with `AuthRequirement::Public` may be allowlisted as public ingress. Workload-only operations remain internal.

## Native GEMVC routing

`/api/{Service}/{method}` is never an Aggregator path. Co-hosted processes dispatch three-segment `/{microservice}/{service}/{method}` only when `MESH_AGGREGATOR=true`.

## Operational requirements

Independent member keys, independent Delegator Grants, issuer public material, local Registry/sync metadata, TLS server certificates, and `TOKEN_AUDIENCE` for strict JWT. The authority private key stays off application containers.

Request size and timeout are per allowlist exposure (lab default 64 KiB / 8 s). Gateway default max body is 1 MiB.
