# gemvc/mesh-aggregator

Optional Mesh Aggregator technical preview **0.1.0**, published on Packagist as `gemvc/mesh-aggregator`.

It exposes an explicit internet allowlist onto existing Mesh HTTP and Profile D delegation. It is not a login service, user directory, second registry, or required hop for internal Mesh communication.

Canonical external path:

```text
/{microservice}/{service}/{method}
POST /inventory/Inventory/publicPing
POST /inventory/Inventory/userOnly
```

Native GEMVC `/api/{Service}/{method}` is never replaced.

Requires Packagist `gemvc/mesh-contracts` `^0.4.1`, `gemvc/mesh-identity` `^0.1.3`, `gemvc/mesh-http` `^0.2.1`. Optional: `gemvc/mesh-auth-gemvc`, `gemvc/mesh-registry`, `gemvc/mesh-sync`, `gemvc/library`.

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), [docs/INSTALL.md](docs/INSTALL.md), [docs/SECURITY.md](docs/SECURITY.md).
