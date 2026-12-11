<?php

namespace HardikSolanki\CallRail;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\LazyCollection;
use InvalidArgumentException;

/**
 * CallRail's v3 API for one account. Lists are lazy: pages are fetched only as you iterate,
 * so take(10) asks for one page and a full export streams page by page.
 *
 * Every method throws Illuminate\Http\Client\RequestException when CallRail refuses
 * (a bad key, a missing record, the 1,000-requests-an-hour limit).
 */
class CallRail
{
    /** @param array{api_key?: ?string, account_id?: ?string, base_url?: string, timeout?: int, per_page?: int} $config */
    public function __construct(private readonly Factory $http, private readonly array $config) {}

    /** @return LazyCollection<int, array<string, mixed>> */
    public function calls(array $query = []): LazyCollection
    {
        return $this->list('calls', $query);
    }

    /** @return array<string, mixed> */
    public function call(string $id, array $query = []): array
    {
        return $this->get("calls/$id", $query);
    }

    /** @return LazyCollection<int, array<string, mixed>> */
    public function companies(array $query = []): LazyCollection
    {
        return $this->list('companies', $query);
    }

    /** @return array<string, mixed> */
    public function company(string $id, array $query = []): array
    {
        return $this->get("companies/$id", $query);
    }

    /** @return LazyCollection<int, array<string, mixed>> */
    public function trackers(array $query = []): LazyCollection
    {
        return $this->list('trackers', $query);
    }

    /** @return array<string, mixed> */
    public function tracker(string $id, array $query = []): array
    {
        return $this->get("trackers/$id", $query);
    }

    /** @return LazyCollection<int, array<string, mixed>> */
    public function tags(array $query = []): LazyCollection
    {
        return $this->list('tags', $query);
    }

    /**
     * Any GET under the account, for endpoints without a method here ("users", "integrations"...).
     *
     * @return array<string, mixed>
     *
     * @throws RequestException
     */
    public function get(string $path, array $query = []): array
    {
        return $this->request()->get($this->url($path), $query)->throw()->json() ?? [];
    }

    /**
     * Every record of a list endpoint, one page at a time. The records sit under the key named
     * after the endpoint ("calls" for calls.json).
     *
     * @return LazyCollection<int, array<string, mixed>>
     */
    public function list(string $path, array $query = []): LazyCollection
    {
        $key = basename($path);

        return LazyCollection::make(function () use ($path, $query, $key) {
            $query += ['per_page' => $this->config['per_page'] ?? 250];
            for ($page = 1; ; $page++) {
                $body = $this->get($path, ['page' => $page] + $query);
                yield from $body[$key] ?? [];
                if ($page >= (int) ($body['total_pages'] ?? 1)) {
                    return;
                }
            }
        });
    }

    private function request(): PendingRequest
    {
        if (blank($this->config['api_key'] ?? null)) {
            throw new InvalidArgumentException('Set CALLRAIL_API_KEY (config callrail.api_key).');
        }

        return $this->http->acceptJson()
            ->timeout($this->config['timeout'] ?? 30)
            ->withHeaders(['Authorization' => 'Token token="'.$this->config['api_key'].'"']);
    }

    private function url(string $path): string
    {
        if (blank($this->config['account_id'] ?? null)) {
            throw new InvalidArgumentException('Set CALLRAIL_ACCOUNT_ID (config callrail.account_id).');
        }

        return rtrim($this->config['base_url'] ?? 'https://api.callrail.com/v3', '/')
            .'/a/'.$this->config['account_id'].'/'.trim($path, '/').'.json';
    }
}
