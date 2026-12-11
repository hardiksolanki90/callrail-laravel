<?php

namespace HardikSolanki\CallRail\Tests;

use HardikSolanki\CallRail\CallRailServiceProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase;

class CallsPageTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [CallRailServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        // The web middleware encrypts cookies; a throwaway key for the test app only.
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('callrail.api_key', 'test-key');
        $app['config']->set('callrail.account_id', 'ACC123');
        $app['config']->set('callrail.page.middleware', ['web']);
        $app['config']->set('callrail.page.enabled', ! str_contains($this->name(), 'off_by_default'));
    }

    private function fakeCallRail(array $calls): void
    {
        Http::fake([
            '*/companies.json*' => Http::response(['companies' => [['id' => 'COM1', 'name' => 'North'], ['id' => 'COM2', 'name' => 'South']], 'total_pages' => 1]),
            '*/calls.json*' => Http::response(['calls' => $calls, 'total_pages' => 1]),
        ]);
    }

    public function test_the_page_is_off_by_default(): void
    {
        $this->get('/callrail')->assertNotFound();
    }

    public function test_it_charts_the_calls_in_the_range(): void
    {
        $this->fakeCallRail([
            ['start_time' => '2026-03-02T09:00:00-07:00', 'answered' => true, 'duration' => 90, 'source_name' => 'Google Ads'],
            ['start_time' => '2026-03-02T10:00:00-07:00', 'answered' => true, 'voicemail' => true, 'duration' => 30, 'source_name' => 'Google Ads'],
            ['start_time' => '2026-03-03T11:00:00-07:00', 'answered' => false, 'duration' => 0],
        ]);

        $this->get('/callrail?from=2026-03-01&to=2026-03-03&company=COM1')
            ->assertOk()
            ->assertViewHas('total', 3)
            ->assertViewHas('answered', 1)
            ->assertViewHas('averageTalk', 90)
            ->assertViewHas('perDay', fn ($d) => $d['labels']->all() === ['2026-03-01', '2026-03-02', '2026-03-03']
                && $d['answered']->all() === [0, 1, 0] && $d['missed']->all() === [0, 1, 1])
            ->assertViewHas('bySource', fn ($s) => $s->all() === ['Google Ads' => 2, 'Unknown' => 1])
            ->assertSee('chart.umd.min.js', false)
            ->assertSee('<option value="COM1" selected>North</option>', false);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'calls.json')
            && $r['start_date'] === '2026-03-01' && $r['end_date'] === '2026-03-03' && $r['company_id'] === 'COM1');
    }

    public function test_an_empty_range_says_so(): void
    {
        $this->fakeCallRail([]);

        $this->get('/callrail?from=2026-03-01&to=2026-03-03')->assertOk()->assertSee('No calls between')->assertDontSee('chart.umd.min.js', false);
    }

    public function test_a_refusal_shows_an_error_not_a_crash(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Unauthorized'], 401)]);

        $this->get('/callrail')->assertOk()->assertSee('CallRail refused the request (401)');
    }

    public function test_a_bad_date_is_rejected(): void
    {
        $this->get('/callrail?from=yesterday')->assertSessionHasErrors('from');
    }
}
