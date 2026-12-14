# Known limitations (0.1.0 preview)

- Unpublished. Not a production capacity claim.
- HTTP only. No RabbitMQ, Kafka, streaming, or Fast Internal Trust.
- No documentation federation.
- No distributed replay store.
- No Aggregator-to-Aggregator protocol and no leader election (intentional).
- `UserAuthenticator` does not carry source expiry; GEMVC adapter supplies it.
- Apache multipart / `php://input` is not claimed.
- Co-hosted dispatch is explicit (`/api` vs Aggregator path), not a library dispatcher patch.
- Dual Aggregator availability is independent processes, not client failover or a load balancer.
- Docker laboratory uses unpublished local source via path overlay until this package is published.
- Request size and timeout are per allowlist exposure (default lab 64 KiB / 8s). There is no streaming or multipart support.
- Consecutive Aggregator requests through Apache/mod_php are isolated per PHP request when `MeshRuntime::fromEnv()` is constructed per request. That is not a pin of the same worker/process. Container reuse is not same-worker proof.
- Apache may add hop-by-hop or server headers (`Connection`, `Date`, `Server`) after Aggregator sanitization. Those are not downstream Mesh artifacts. Optional hardening: `Header always unset X-Powered-By` (mod_headers). Do not treat `Connection` as a sanitizer failure.
- Performance numbers from the Docker laboratory are not a production capacity claim.
- Overwriting a local `FileRegistryStore` with an older JSON snapshot while the Sync replica already has a signed removal is operator state corruption. LocalRegistry verifies removal against the *current* registration digest, so remirror cannot apply that removal to mismatched bytes. Protocol replay of an obsolete lower revision is stale and does not restore the destination. Do not treat a hand-copied registry file as a sync snapshot.
