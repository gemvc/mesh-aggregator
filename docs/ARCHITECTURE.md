# mesh-aggregator 0.1.0 architecture

Published technical preview on Packagist as `gemvc/mesh-aggregator` 0.1.0. Aggregator is an optional capability, not a node type and not a leader.

## Package graph

```text
gemvc/mesh-aggregator
  require: mesh-contracts ^0.4.1, mesh-identity ^0.1.3, mesh-http ^0.2.1
  suggest: library, mesh-auth-gemvc, mesh-registry, mesh-sync
```

mesh-http is mandatory for this first HTTP implementation because Profile D and `HttpSynchronousInvoker` already exist there. Registry, Sync, and GEMVC JWT remain optional adapters.

There is no reverse dependency from published Mesh packages to Aggregator. `gemvc/library` does not depend on Aggregator.

## Reused contracts

| Concern | Contract / implementation |
|---|---|
| External path | `LogicalRoute` `/{serviceId}/{apiService}/{apiMethod}` |
| Route resolution | `RouteResolver` → `AggregatorRouteResolver` + `LogicalRouteResolver` |
| Destination | `ServiceResolver` / `StaticServiceResolver` / `RegistryBackedResolver` |
| User auth | `UserAuthenticator` via `IngressUserGate` + `GemvcJwtIngressGate` |
| Authorization | `AuthorizationPolicy`, `AuthRequirement`, `RolePermissionMap` |
| Invocation | `SynchronousInvoker` / `HttpSynchronousInvoker` + `UserDelegationCall` |
| Delegation | identity `Rs256UserDelegationIssuer`, http outbound Profile D |

## Ingress vs destination

Registry publication is not internet exposure. `IngressAllowlist` is default deny, no wildcards.

- Public ingress → destination `public` only → Mesh workload hop. Allowlisting a workload-only operation as public is rejected (confused-deputy).
- User ingress → destination `user` or `user_and_workload` → Profile D. Original Bearer is not forwarded.
- Workload-only destinations cannot be exposed as public or user ingress.
- User-only destinations cannot be exposed as public ingress.

## GEMVC boundary

`/api/...` stays on the native GEMVC router. Aggregator rejects `api` as a microservice id. Co-hosted apps call Aggregator only for non-`/api` three-segment paths.

## Known contract gap

`UserAuthenticator::authenticate()` returns `VerifiedUserContext` without source expiry. Profile D requires `sourceUserExpiresAt`. The GEMVC adapter maps its session into Aggregator-owned `IngressAuthenticatedUser`. Core does not import GEMVC JWT types. Expiry is never fabricated; values below 1 fail closed.
