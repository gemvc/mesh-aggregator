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
