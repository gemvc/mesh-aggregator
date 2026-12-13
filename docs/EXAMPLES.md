# Integration examples

## Dedicated

```php
$kernel = new AggregatorHttpKernel($gateway);
$response = $kernel->handleRaw($_SERVER, $_GET, $headerPairs, (string) file_get_contents('php://input'));
http_response_code($response->status);
echo $response->payload->bytes;
```

## Co-hosted GEMVC

```php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (is_string($path) && !GemvcRouteBoundary::shouldUseNativeGemvc($path) && getenv('MESH_AGGREGATOR') === 'true') {
    // AggregatorHttpKernel …
    return;
}
// existing Bootstrap /api/{Service}/{method}
```

## Multiple Aggregators

Construct two `AggregatorGateway` instances with distinct allowlists, memberships, and grants. They do not share private keys.
