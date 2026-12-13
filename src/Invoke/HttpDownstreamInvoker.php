<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Invoke;

use Gemvc\Mesh\Contracts\Transport\InvocationRequest;
use Gemvc\Mesh\Contracts\Transport\InvocationResponse;
use Gemvc\Mesh\Http\Delegation\UserDelegationCall;
use Gemvc\Mesh\Http\Invoke\HttpSynchronousInvoker;

final readonly class HttpDownstreamInvoker implements DownstreamInvoker
{
    public function __construct(private HttpSynchronousInvoker $inner)
    {
    }

    public function invoke(InvocationRequest $request): InvocationResponse
    {
        return $this->inner->invoke($request);
    }

    public function invokeDelegated(InvocationRequest $request, UserDelegationCall $user): InvocationResponse
    {
        return $this->inner->invokeDelegated($request, $user);
    }
}
