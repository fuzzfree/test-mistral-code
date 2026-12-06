<?php

declare(strict_types=1);

namespace App\Controller;

use App\Business\Weather\WeatherReader;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Throwable;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

final class WeatherController
{
    public function __construct(private readonly WeatherReader $reader)
    {
    }

    public function weather(Request $request, Response $response): Response
    {
        try {
            $weather = $this->reader->currentForVolos();
            $body = (string) json_encode($weather, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        } catch (Throwable $exception) {
            return $this->errorResponse($response);
        }

        $response->getBody()->write($body);

        return $response->withHeader('Content-Type', 'application/json');
    }

    private function errorResponse(Response $response): Response
    {
        $response->getBody()->write(
            (string) json_encode(['error' => 'Weather data is currently unavailable'])
        );

        return $response
            ->withStatus(502)
            ->withHeader('Content-Type', 'application/json');
    }
}
