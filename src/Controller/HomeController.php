<?php

declare(strict_types=1);

namespace App\Controller;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

final class HomeController
{
    public function __invoke(Request $request, Response $response): Response
    {
        $response->getBody()->write(
            (string) json_encode(['ok' => true, 'endpoints' => ['/weather']])
        );

        return $response->withHeader('Content-Type', 'application/json');
    }
}
