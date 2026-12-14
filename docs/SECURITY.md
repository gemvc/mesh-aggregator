# Security and trust model

- Default deny ingress allowlist. No wildcard exposure.
- Raw headers are never identity. Mesh security headers and `X-User-*` are rejected on external ingress.
- Caller URLs, hosts, and IPs are not destinations. Destinations come from trusted catalog/registry records.
- Public internet operations require an explicitly public destination. Workload-only operations stay internal even when the Aggregator holds a valid workload membership.
- User operations use Profile D. Bearer, refresh, and passwords are not forwarded.
- HTTPS remains required for delegated traffic (mesh-http default).
- Failed delegated invocation is not downgraded to workload-only.
- Destination authorization remains mandatory. Aggregator allowlist is not resource ownership.
- Self instance ids / base URLs are rejected (routing loops).
- Gateway errors do not include stack traces, keys, or internal addresses.
- Unsafe business operations are not retried by Aggregator.
- Do not log Bearer tokens, private keys, grants, or delegation statements.
- Aggregator strips downstream Mesh authentication headers (`X-Gemvc-*`, workload/delegation documents) before the external response. Hosting-server headers (`Date`, `Server`) are distinct from hop-by-hop headers (`Connection`) and from forwarded downstream headers.
