<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Connector;

use Danikp\LocationApis\DTO\Passthrough;
use Danikp\LocationApis\Exception\ConnectorError;
use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

abstract class BaseConnector
{
    protected ClientInterface $httpClient;
    protected RequestFactoryInterface $requestFactory;
    protected StreamFactoryInterface $streamFactory;

    public function __construct(
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
    ) {
        $this->httpClient = $httpClient ?? Psr18ClientDiscovery::find();
        $this->requestFactory = $requestFactory ?? Psr17FactoryDiscovery::findRequestFactory();
        $this->streamFactory = $streamFactory ?? Psr17FactoryDiscovery::findStreamFactory();
    }

    /**
     * @param array<string, string|int|float|bool> $queryParams
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    protected function sendGet(string $url, array $queryParams = [], array $headers = []): array
    {
        $queryString = http_build_query($queryParams);
        if ($queryString !== '') {
            $url .= (str_contains($url, '?') ? '&' : '?') . $queryString;
        }

        $request = $this->requestFactory->createRequest('GET', $url);
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        $response = $this->httpClient->sendRequest($request);

        return $this->decodeResponse($response);
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string|int|float|bool> $queryParams
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    protected function sendPostJson(string $url, array $body, array $queryParams = [], array $headers = []): array
    {
        $queryString = http_build_query($queryParams);
        if ($queryString !== '') {
            $url .= (str_contains($url, '?') ? '&' : '?') . $queryString;
        }

        $stream = $this->streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR));
        $request = $this->requestFactory->createRequest('POST', $url)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($stream);

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        $response = $this->httpClient->sendRequest($request);

        return $this->decodeResponse($response);
    }

    /**
     * @param array<string, string> $formData
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    protected function sendPostForm(string $url, array $formData, array $headers = []): array
    {
        $stream = $this->streamFactory->createStream(http_build_query($formData));
        $request = $this->requestFactory->createRequest('POST', $url)
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withBody($stream);

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        $response = $this->httpClient->sendRequest($request);

        return $this->decodeResponse($response);
    }

    /**
     * @param array<string, string|int|float|bool> $queryParams
     * @param array<string, string> $headers
     * @return array{queryParams: array<string, string|int|float|bool>, headers: array<string, string>}
     */
    protected function applyPassthrough(
        array $queryParams,
        array $headers,
        ?Passthrough $passthrough,
    ): array {
        if ($passthrough === null) {
            return ['queryParams' => $queryParams, 'headers' => $headers];
        }

        if ($passthrough->query !== null) {
            $queryParams = array_merge($queryParams, $passthrough->query);
        }

        if ($passthrough->headers !== null) {
            $headers = array_merge($headers, $passthrough->headers);
        }

        return ['queryParams' => $queryParams, 'headers' => $headers];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeResponse(\Psr\Http\Message\ResponseInterface $response): array
    {
        $statusCode = $response->getStatusCode();
        $body = (string) $response->getBody();

        if ($statusCode >= 400) {
            $data = json_decode($body, true);
            $message = 'HTTP error';
            $providerCode = null;
            $providerMessage = null;

            if (is_array($data)) {
                $message = $data['message'] ?? $data['error'] ?? $data['error_message'] ?? "HTTP {$statusCode}";
                if (!is_string($message)) {
                    $message = "HTTP {$statusCode}";
                }
                $providerCode = isset($data['code']) ? (string) $data['code'] : null;
                $providerMessage = $data['message'] ?? $data['error'] ?? null;
                if (!is_string($providerMessage)) {
                    $providerMessage = null;
                }
            }

            throw new ConnectorError(
                message: $message,
                statusCode: $statusCode,
                providerCode: $providerCode,
                providerMessage: $providerMessage,
            );
        }

        /** @var array<string, mixed> */
        return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }
}
