<?php

namespace App\Client;


use Psr\Log\LoggerInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Class AbstractClient
 */
class AbstractClient
{
    public function __construct(
        protected HttpClientInterface $dominusClient,
        private readonly SerializerInterface $serializer,
        private readonly LoggerInterface $logger
    ) {

    }

    public function request(string $method, string $uri, ?string $type, array $options = []): mixed
    {
        try {
            $response = $this->dominusClient->request($method, $uri, $options);
        } catch (HttpException $exception) {
            $this->logger->error('Unable to join the API');
            throw $exception;
        }
        if ($response->getStatusCode() >= 400) {
            $this->logger->error(
                'Unable to complete the request',
                [
                    'status_code' => $response->getStatusCode(),
                ]
            );

            throw new HttpException($response->getStatusCode(), 'Unable to complete the request');
        }

        if ($response->getStatusCode() === 204 || $type === null) {
            return null;
        }

        $content = $response->getContent();
        if ($content === '') {
            return null;
        }

        $data = json_decode($content, true);
        if (isset($data['member'])) {
            return $this->serializer->deserialize(
                json_encode($data['member']),
                $type ?? 'array',
                'json'
            );
        }

        return $this->serializer->deserialize($content, $type ?? 'array', 'json');
    }

    public function requestPaginated(string $method, string $uri, string $itemClass, array $options = []): array
    {
        try {
            $response = $this->dominusClient->request($method, $uri, $options);
        } catch (HttpException $exception) {
            $this->logger->error('Unable to join the API');
            throw $exception;
        }

        if ($response->getStatusCode() >= 400) {
            $this->logger->error(
                'Unable to complete the request',
                [
                    'status_code' => $response->getStatusCode(),
                ]
            );

            throw new HttpException($response->getStatusCode(), 'Unable to complete the request');
        }

        $content = $response->getContent();
        $data = json_decode($content, true) ?? [];
        $members = $data['member'] ?? [];
        $totalItems = (int) ($data['totalItems'] ?? $data['hydra:totalItems'] ?? count($members));

        $items = $this->serializer->deserialize(
            json_encode($members),
            $itemClass . '[]',
            'json'
        );

        return [
            'items' => $items,
            'totalItems' => $totalItems,
            'raw' => $data,
        ];
    }

    /**
     * Fetches a paginated collection and falls back to client-side slicing when
     * the API endpoint ignores the requested `itemsPerPage` parameter.
     *
     * @param array<string, mixed> $filters
     *
     * @return array{items: list<mixed>, totalItems: int, raw: array<string, mixed>}
     */
    protected function requestPaginatedSlice(
        string $uri,
        string $itemClass,
        array $filters,
        int $page,
        int $itemsPerPage
    ): array {
        $page = max(1, $page);
        $itemsPerPage = max(1, $itemsPerPage);

        $result = $this->requestPaginated('GET', $uri, $itemClass, [
            'query' => $filters,
        ]);

        $items = $result['items'];
        $totalItems = $result['totalItems'];
        $raw = $result['raw'];

        if ($totalItems === 0) {
            return $result;
        }

        $offset = ($page - 1) * $itemsPerPage;
        $expectedTotalPages = max(1, (int) ceil($totalItems / $itemsPerPage));

        if (!$this->didApiIgnoreItemsPerPage($items, $totalItems, $raw, $offset, $itemsPerPage, $expectedTotalPages)) {
            return $result;
        }

        $allItems = $page === 1 ? $items : [];
        $apiPage = $page === 1 ? 2 : 1;
        $needed = min($offset + $itemsPerPage, $totalItems);

        while (count($allItems) < $needed) {
            $pageFilters = $filters;
            $pageFilters['page'] = $apiPage;

            $pageResult = $this->requestPaginated('GET', $uri, $itemClass, [
                'query' => $pageFilters,
            ]);

            $batch = $pageResult['items'];
            if ($batch === []) {
                break;
            }

            $allItems = array_merge($allItems, $batch);
            ++$apiPage;
        }

        $result['items'] = array_values(array_slice($allItems, $offset, $itemsPerPage));

        return $result;
    }

    /**
     * @param list<mixed> $items
     * @param array<string, mixed> $raw
     */
    private function didApiIgnoreItemsPerPage(
        array $items,
        int $totalItems,
        array $raw,
        int $offset,
        int $itemsPerPage,
        int $expectedTotalPages
    ): bool {
        if (count($items) > $itemsPerPage) {
            return true;
        }

        if ($offset < $totalItems && $items === []) {
            return true;
        }

        $view = $raw['view'] ?? $raw['hydra:view'] ?? null;
        if (is_array($view)) {
            $lastUrl = $view['last'] ?? $view['hydra:last'] ?? null;
            $apiLastPage = 1;
            if (is_string($lastUrl)) {
                $queryString = parse_url($lastUrl, \PHP_URL_QUERY);
                parse_str((string) $queryString, $queryParams);
                $apiLastPage = isset($queryParams['page']) ? max(1, (int) $queryParams['page']) : 1;
            }

            if ($apiLastPage !== $expectedTotalPages) {
                return true;
            }
        }

        return false;
    }
}
