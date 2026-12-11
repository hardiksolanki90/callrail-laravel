<?php

namespace HardikSolanki\CallRail\Tests;

use HardikSolanki\CallRail\CallRailServiceProvider;
use HardikSolanki\CallRail\Facades\CallRail;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;

class CallRailTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [CallRailServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('callrail.api_key', 'test-key');
        $app['config']->set('callrail.account_id', 'ACC123');
    }

    public function test_it_sends_the_key_and_reads_one_call(): void
    {
        Http::fake(['api.callrail.com/v3/a/ACC123/calls/CAL1.json*' => Http::response(['id' => 'CAL1', 'answered' => true])]);

        $this->assertSame('CAL1', CallRail::call('CAL1')['id']);

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Token token="test-key"')
            && str_starts_with($r->url(), 'https://api.callrail.com/v3/a/ACC123/calls/CAL1.json'));
    }

    public function test_a_list_walks_every_page_lazily(): void
    {
        Http::fake(['api.callrail.com/v3/a/ACC123/companies.json*' => fn (Request $r) => Http::response($r['page'] === 1
            ? ['companies' => [['id' => 'COM1'], ['id' => 'COM2']], 'page' => 1, 'total_pages' => 2]
            : ['companies' => [['id' => 'COM3']], 'page' => 2, 'total_pages' => 2])]);

        $this->assertSame(['COM1'], CallRail::companies()->take(1)->pluck('id')->all());
        Http::assertSentCount(1);

        $this->assertSame(['COM1', 'COM2', 'COM3'], CallRail::companies(['status' => 'active'])->pluck('id')->all());
        Http::assertSent(fn (Request $r) => $r['page'] === 2 && $r['status'] === 'active' && $r['per_page'] === 250);
    }

    public function test_a_refusal_throws(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Unauthorized'], 401)]);

        $this->expectException(RequestException::class);
        CallRail::trackers()->all();
    }

    public function test_a_missing_key_is_named(): void
    {
        config(['callrail.api_key' => null]);
        $this->app->forgetInstance(\HardikSolanki\CallRail\CallRail::class);
        CallRail::clearResolvedInstances();

        $this->expectExceptionObject(new InvalidArgumentException('Set CALLRAIL_API_KEY (config callrail.api_key).'));
        CallRail::tags()->all();
    }
}
