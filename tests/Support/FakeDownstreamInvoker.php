<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Tests\Support;

use Gemvc\Mesh\Aggregator\Invoke\DownstreamInvoker;
use Gemvc\Mesh\Contracts\Payload\ApplicationPayload;
use Gemvc\Mesh\Contracts\Transport\HeaderMap;
use Gemvc\Mesh\Contracts\Transport\InvocationRequest;
use Gemvc\Mesh\Contracts\Transport\InvocationResponse;
use Gemvc\Mesh\Http\Delegation\UserDelegationCall;

final class FakeDownstreamInvoker implements DownstreamInvoker
{
    public ?InvocationRequest $lastRequest = null;

    public ?UserDelegationCall $lastDelegation = null;

    public bool $delegated = false;

    public int $invocations = 0;

    /** @var list<string> */
    public array $reachedOperations = [];

    public function __construct(
        private InvocationResponse $response = new InvocationResponse(
            200,
            new HeaderMap([]),
            new ApplicationPayload('{"ok":true}', 'application/json'),
        ),
        private ?\Throwable $throw = null,
    ) {
    }

    public function invoke(InvocationRequest $request): InvocationResponse
    {
        $this->invocations++;
        $this->delegated = false;
        $this->lastRequest = $request;
        $this->lastDelegation = null;
        $this->reachedOperations[] = $request->route->apiService . '/' . $request->route->apiMethod;
        if ($this->throw instanceof \Throwable) {
            throw $this->throw;
        }

        return $this->response;
    }

    public function invokeDelegated(InvocationRequest $request, UserDelegationCall $user): InvocationResponse
    {
        $this->invocations++;
        $this->delegated = true;
        $this->lastRequest = $request;
        $this->lastDelegation = $user;
        $this->reachedOperations[] = $request->route->apiService . '/' . $request->route->apiMethod;
        if ($this->throw instanceof \Throwable) {
            throw $this->throw;
        }

        return $this->response;
    }
}
