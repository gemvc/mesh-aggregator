# Known limitations (0.1.0 preview)

- Unpublished. Not a production capacity claim.
- HTTP only. No RabbitMQ, Kafka, streaming, or Fast Internal Trust.
- No documentation federation.
- No distributed replay store.
- No Aggregator-to-Aggregator protocol and no leader election (intentional).
- `UserAuthenticator` does not carry source expiry; GEMVC adapter supplies it.
- Apache multipart / `php://input` is not claimed.
- Co-hosted dispatch is explicit (`/api` vs Aggregator path), not a library dispatcher patch.
- Docker laboratory scenarios for dual Aggregator failover are lab-owned and use unpublished local source via path overlay until this package is published.
