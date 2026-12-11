<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CallRail Calls</title>
    <style>
        :root { --bg: #f6f7f9; --panel: #fff; --ink: #1f2933; --muted: #616e7c; --line: #e4e7eb; --answered: #2f6fde; --missed: #d64545; }
        @media (prefers-color-scheme: dark) {
            :root { --bg: #14171a; --panel: #1d2125; --ink: #e8eaed; --muted: #9aa5b1; --line: #2e343a; --answered: #6d9cf2; --missed: #f07474; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px 16px; background: var(--bg); color: var(--ink); font: 15px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; }
        main { max-width: 1100px; margin: 0 auto; display: grid; gap: 16px; }
        h1 { margin: 0; font-size: 22px; }
        h2 { margin: 0 0 12px; font-size: 16px; }
        form { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; }
        label { display: grid; gap: 4px; font-size: 13px; color: var(--muted); }
        input, select, button { font: inherit; padding: 6px 10px; border: 1px solid var(--line); border-radius: 6px; background: var(--panel); color: var(--ink); }
        button { background: var(--answered); border-color: var(--answered); color: #fff; cursor: pointer; }
        :focus-visible { outline: 2px solid var(--answered); outline-offset: 2px; }
        .panel { background: var(--panel); border: 1px solid var(--line); border-radius: 10px; padding: 16px; }
        .totals { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; }
        .totals strong { display: block; font-size: 26px; }
        .totals span { color: var(--muted); font-size: 13px; }
        .charts { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; }
        @media (max-width: 800px) { .charts { grid-template-columns: 1fr; } }
        .chart { position: relative; height: 320px; }
        .notice { margin: 0; color: var(--muted); }
        .error { color: var(--missed); }
    </style>
</head>
<body>
<main>
    <h1>Calls</h1>

    <form method="get" class="panel">
        <label>From <input type="date" name="from" value="{{ $from }}"></label>
        <label>To <input type="date" name="to" value="{{ $to }}"></label>
        @if (count($companies) > 1)
            <label>Company
                <select name="company">
                    <option value="">All companies</option>
                    @foreach ($companies as $id => $name)
                        <option value="{{ $id }}" @selected($company === $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <button type="submit">Show calls</button>
    </form>

    @if ($error)
        <p class="panel error" role="alert">{{ $error }}</p>
    @elseif ($total === 0)
        <p class="panel notice">No calls between {{ $from }} and {{ $to }}. Try a wider date range.</p>
    @else
        <section class="totals" aria-label="Totals">
            <div class="panel"><strong>{{ number_format($total) }}</strong><span>Calls</span></div>
            <div class="panel"><strong>{{ number_format($answered) }}</strong><span>Answered ({{ round($answered / $total * 100) }}%)</span></div>
            <div class="panel"><strong>{{ number_format($total - $answered) }}</strong><span>Missed or voicemail</span></div>
            <div class="panel"><strong>{{ intdiv($averageTalk, 60) }}m {{ $averageTalk % 60 }}s</strong><span>Average answered call</span></div>
        </section>

        <div class="charts">
            <section class="panel">
                <h2>Calls per day</h2>
                <div class="chart"><canvas id="perDay" role="img" aria-label="Answered and missed calls per day"></canvas></div>
            </section>
            <section class="panel">
                <h2>Calls by source</h2>
                <div class="chart"><canvas id="bySource" role="img" aria-label="Calls by source, top 10"></canvas></div>
            </section>
        </div>

        <script src="{{ $chartJs }}"></script>
        <script>
            (() => {
                const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();
                Chart.defaults.color = css('--muted');
                Chart.defaults.borderColor = css('--line');
                Chart.defaults.maintainAspectRatio = false;

                const perDay = @json($perDay);
                new Chart(document.getElementById('perDay'), {
                    type: 'bar',
                    data: {
                        labels: perDay.labels,
                        datasets: [
                            { label: 'Answered', data: perDay.answered, backgroundColor: css('--answered') },
                            { label: 'Missed', data: perDay.missed, backgroundColor: css('--missed') },
                        ],
                    },
                    options: {
                        interaction: { mode: 'index', intersect: false },
                        scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } },
                    },
                });

                const bySource = @json($bySource);
                new Chart(document.getElementById('bySource'), {
                    type: 'bar',
                    data: {
                        labels: Object.keys(bySource),
                        datasets: [{ label: 'Calls', data: Object.values(bySource), backgroundColor: css('--answered') }],
                    },
                    options: {
                        indexAxis: 'y',
                        plugins: { legend: { display: false } },
                        scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
                    },
                });
            })();
        </script>
    @endif
</main>
</body>
</html>
