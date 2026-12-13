<?php

declare(strict_types=1);

namespace Gemvc\Mesh\Aggregator\Ingress;

enum IngressAuth: string
{
    case Public = 'public';
    case User = 'user';
}
