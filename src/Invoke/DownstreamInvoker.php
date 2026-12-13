<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Invoke;

use Gemvc\Mesh\Contracts\Transport\InvocationRequest;
use Gemvc\Mesh\Contracts\Transport\InvocationResponse;
use Gemvc\Mesh\Http\Delegation\UserDelegationCall;

/**
 * Thin port over mesh-http {@see \Gemvc\Mesh\Http\Invoke\HttpSynchronousInvoker}.
 * Profile D uses {@see invokeDelegated}; workload-only uses {@see invoke}.
 */
interface DownstreamInvoker
{
    public function invoke(InvocationRequest $request): InvocationResponse;

    public function invokeDelegated(InvocationRequest $request, UserDelegationCall $user): InvocationResponse;
}
