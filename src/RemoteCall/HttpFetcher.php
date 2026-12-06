<?php

declare(strict_types=1);

namespace App\RemoteCall;

interface HttpFetcher
{
    public function get(string $url): string;
}
