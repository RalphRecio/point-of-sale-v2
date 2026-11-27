<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * The host's nginx (HTTPS on :8443) reaches the backend container through the Docker network's
     * gateway, so its X-Forwarded-For is trusted and the audit trail records the real client address.
     * Only the host itself can connect from that address.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies = ['10.213.7.1'];

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;
}
