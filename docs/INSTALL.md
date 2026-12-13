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

Two processes, two memberships, two grants, two allowlists. No Aggregator-to-Aggregator protocol. External load balancers may sit in front. Stopping one does not stop internal Mesh calls.
