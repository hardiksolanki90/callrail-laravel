<?php

namespace HardikSolanki\CallRail\Http;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use HardikSolanki\CallRail\CallRail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * One page of charts: calls per day (answered and missed), calls by source, and the totals,
 * for a date range (the last 30 days by default) and optionally one company.
 */
class CallsPage
{
    public function __invoke(Request $request, CallRail $callrail): View
    {
        $input = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'company' => ['nullable', 'string', 'max:64'],
        ]);

        $to = CarbonImmutable::parse($input['to'] ?? 'today');
        $from = isset($input['from']) ? CarbonImmutable::parse($input['from']) : $to->subDays(29);
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $company = $input['company'] ?? null;
        $ttl = now()->addMinutes(config('callrail.page.cache_minutes', 15));

        $calls = $companies = [];
        $error = null;
        try {
            $companies = Cache::remember('callrail.page.companies', $ttl, fn () => $callrail->companies()->pluck('name', 'id')->all());
            $calls = Cache::remember('callrail.page.calls.'.md5("{$from->toDateString()}|{$to->toDateString()}|$company"), $ttl, fn () => $callrail
                ->calls(array_filter([
                    'start_date' => $from->toDateString(),
                    'end_date' => $to->toDateString(),
                    'company_id' => $company,
                    'fields' => 'source_name',
                ]))
                ->map(fn (array $call) => [
                    // ponytail: the day as CallRail writes it (the account's time zone); a time_zone setting if apps need another.
                    'day' => substr((string) ($call['start_time'] ?? ''), 0, 10),
                    'answered' => ! empty($call['answered']) && empty($call['voicemail']),
                    'source' => $call['source_name'] ?? null ?: 'Unknown',
                    'duration' => (int) ($call['duration'] ?? 0),
                ])
                ->all());
        } catch (RequestException $e) {
            $error = "CallRail refused the request ({$e->response->status()}). Check the API key and account id.";
        }

        $calls = collect($calls);
        $days = collect(CarbonPeriod::create($from, $to))->map->toDateString();
        $byDay = $calls->groupBy('day');
        $answered = $calls->where('answered', true);

        return view('callrail::calls', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'company' => $company,
            'companies' => $companies,
            'error' => $error,
            'total' => $calls->count(),
            'answered' => $answered->count(),
            'averageTalk' => (int) round($answered->avg('duration') ?? 0),
            'perDay' => [
                'labels' => $days->values(),
                'answered' => $days->map(fn ($d) => $byDay->get($d, collect())->where('answered', true)->count())->values(),
                'missed' => $days->map(fn ($d) => $byDay->get($d, collect())->where('answered', false)->count())->values(),
            ],
            'bySource' => $calls->countBy('source')->sortDesc()->take(10),
            'chartJs' => config('callrail.page.chart_js'),
        ]);
    }
}
