<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; }
        h1 { font-size: 22px; margin-bottom: 4px; }
        h2 { font-size: 15px; margin-top: 24px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; }
        th { background: #f3f4f6; }
        .muted { color: #6b7280; }
        .stats { display: table; width: 100%; margin-top: 18px; }
        .stat { display: table-cell; border: 1px solid #d1d5db; padding: 10px; }
        .value { font-size: 20px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>{{ config('app.name') }}</h1>
    <div class="muted">Generated {{ $generatedAt->toDayDateTimeString() }} by {{ $generatedBy->name }}</div>

    <div class="stats">
        <div class="stat"><div class="muted">Startups</div><div class="value">{{ number_format($startupCount) }}</div></div>
        <div class="stat"><div class="muted">IPR Records</div><div class="value">{{ number_format($iprCount) }}</div></div>
        <div class="stat"><div class="muted">Innovation Items</div><div class="value">{{ number_format($innovationCount) }}</div></div>
    </div>

    <h2>Source Health</h2>
    <table>
        <thead>
            <tr>
                <th>Source</th>
                <th>Status</th>
                <th>Last Success</th>
                <th>Records</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sources as $source)
                <tr>
                    <td>{{ $source->name }}</td>
                    <td>{{ $source->status }}</td>
                    <td>{{ optional($source->last_successful_fetch_at)->toDateTimeString() ?? 'never' }}</td>
                    <td>{{ number_format($source->last_record_count ?? 0) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>Top Startup States</h2>
    <table>
        <thead><tr><th>State</th><th>Startups</th></tr></thead>
        <tbody>
            @forelse ($topStates as $state)
                <tr><td>{{ $state->state }}</td><td>{{ number_format($state->total) }}</td></tr>
            @empty
                <tr><td colspan="2">No startup state distribution available.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
