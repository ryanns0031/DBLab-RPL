@extends('layout')
@section('title', 'Query Detective')
@section('content')
<nav class="leisure-breadcrumb" aria-label="Breadcrumb"><a href="/siswa/dashboard">Dashboard</a><span aria-hidden="true">›</span><a href="{{ route('siswa.leisure') }}">Fun Zone</a><span aria-hidden="true">›</span><span aria-current="page">Query Detective</span></nav>

@if(isset($summary))
    <section class="panel detective-summary">
        <span class="leisure-kicker">ALL CASES COMPLETED</span>
        <h1>Query Detective Results</h1>
        <p class="leisure-lead">You inspected the full set of cases. Game scores are separate from academic grades.</p>
        <div class="detective-final-score"><strong>{{ $summary->score }}</strong><span>out of 100 points</span></div>
        <div class="detective-summary-stats"><div><b>{{ $summary->solved_count }}</b><span>Cases solved</span></div><div><b>{{ $caseCount }}</b><span>Total cases</span></div><div><b>{{ $caseCount ? (int) round(100 * $summary->solved_count / $caseCount) : 0 }}%</b><span>Progress</span></div></div>
        <p class="detective-reward-note">This score applies only to this game session and does not affect academic grades.</p>
        <form method="post" action="{{ route('siswa.fun-zone.query-detective.new') }}">@csrf<button class="btn btn-primary">Play again</button> <a class="btn btn-outline-secondary" href="{{ route('siswa.leisure') }}">Back to Fun Zone</a></form>
    </section>
@else
    <header class="detective-header">
        <div class="detective-heading"><span class="detective-emblem" aria-hidden="true">⌕</span><div><h1>Query Detective</h1><p>Spot the mistakes in the query and fix them so it returns the right data.</p></div></div>
        <div class="detective-top-stats"><div><span class="detective-stat-mark score" aria-hidden="true">♜</span><span><small>Score</small><b>{{ $session->score }}</b></span></div><div><span class="detective-stat-mark cases" aria-hidden="true">✓</span><span><small>Cases solved</small><b>{{ $session->solved_count }}</b></span></div><div><span class="detective-stat-mark level" aria-hidden="true">▥</span><span><small>Level</small><b>—</b><small>Unavailable</small></span></div></div>
    </header>

    <div class="detective-layout">
        <main class="detective-main-column">
            <section class="panel detective-case-progress"><div><b>Case {{ $caseNumber }} <span>of {{ $caseCount }}</span></b><span>{{ $progressPercent }}%</span></div><div class="detective-track" role="progressbar" aria-label="Query Detective Progress" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ $progressPercent }}%"></span></div><div class="detective-case-dots" aria-label="Case history">@foreach($history as $item)<span class="{{ $item['state'] }}" aria-label="Case {{ $item['number'] }}: {{ ['solved' => 'solved', 'current' => 'in progress', 'pending' => 'pending'][$item['state']] }}">{{ $item['number'] }}</span>@endforeach</div></section>

            <section class="panel detective-case-card">
                <div class="detective-case-title"><span class="detective-database-icon" aria-hidden="true">▤</span><div><span class="detective-case-topic">{{ $case['sqlTopic'] }} · {{ $case['difficulty'] }}</span><h2>{{ $case['title'] }}</h2></div></div>
                <p class="detective-description">{{ $case['description'] }}</p>
                <div class="detective-workspace">
                    @foreach($case['dataset'] as $tableName => $rows)
                        <section class="detective-data-card"><div class="detective-card-heading"><span class="detective-small-mark" aria-hidden="true">▤</span><h3>Table: {{ $tableName }}</h3></div><div class="table-responsive"><table class="table table-sm detective-table mb-0"><thead><tr>@foreach($case['columns'][$tableName] as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead><tbody>@foreach($rows as $row)<tr>@foreach($case['columns'][$tableName] as $column)<td>{{ $row[$column] ?? 'NULL' }}</td>@endforeach</tr>@endforeach</tbody></table></div></section>
                    @endforeach
                    <section class="detective-query-card"><div class="detective-card-heading"><span class="detective-small-mark code" aria-hidden="true">&lt;/&gt;</span><h3>Query to fix</h3><button class="detective-copy" type="button" data-copy-query="{{ $case['query'] }}">▢ Copy</button></div><pre class="detective-code"><code>@foreach($case['lines'] as $line)<span class="detective-line-number">{{ $loop->iteration }}</span>@foreach($line as $token)@if($token['id'])<button type="button" class="detective-token" data-token-id="{{ $token['id'] }}" aria-pressed="{{ in_array($token['id'], $caseState['selected'] ?? [], true) ? 'true' : 'false' }}">{{ $token['text'] }}</button>@else{{ $token['text'] }}@endif@endforeach
@endforeach @endforeach</code></pre><span class="detective-copy-status" aria-live="polite"></span></section>
                </div>
            </section>

            @if($solution)
                <section class="panel detective-solution" role="status">
                    <div class="detective-solution-title"><span aria-hidden="true">✓</span><h2>Explanation (after answer)</h2><small>Case solved</small></div>
                    <div class="detective-solution-grid">
                        <div><h3>Corrected query</h3><pre class="detective-code corrected"><code>{{ $solution['correctedQuery'] }}</code></pre></div>
                        <div class="detective-corrections"><h3>Mistakes in the query:</h3>@foreach($solution['corrections'] as $index => $correction)<p><span class="detective-error-number">{{ $index + 1 }}</span><span><code>{{ $correction['wrong'] }}</code><span aria-hidden="true"> → </span><code>{{ $correction['correct'] }}</code><small>{{ $solution['explanation'] }}</small></span></p>@endforeach</div>
                        <div class="detective-result"><h3>Final output</h3><div class="table-responsive"><table class="table table-sm detective-table mb-0"><thead><tr>@foreach(array_keys($solution['results'][0] ?? []) as $column)<th>{{ $column }}</th>@endforeach</tr></thead><tbody>@foreach($solution['results'] as $row)<tr>@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>@endforeach</tbody></table></div></div>
                    </div>
                    <div class="detective-result-summary"><span aria-hidden="true">💡</span><div><b>Correct query result:</b><p>{{ $solution['resultSummary'] }}</p></div></div>
                </section>
            @endif

            <div class="detective-navigation">
                @if($caseNumber > 1)<form method="post" action="{{ route('siswa.fun-zone.query-detective.previous') }}">@csrf<button class="btn btn-outline-secondary">← Previous Case</button></form>@else<a class="btn btn-outline-secondary" href="{{ route('siswa.leisure') }}">← Back to Fun Zone</a>@endif
                @if($caseState['solved'] ?? false)<form method="post" action="{{ route('siswa.fun-zone.query-detective.next') }}">@csrf<button class="btn btn-primary">Next Case →</button></form>@endif
                <form method="post" action="{{ route('siswa.fun-zone.query-detective.reset') }}" data-confirm="Reset game? Unfinished session progress will be cleared.">@csrf<button class="btn btn-sm btn-outline-secondary">Reset</button></form>
            </div>
        </main>

        <aside class="detective-sidebar">
            <details class="panel detective-side-card" open><summary><span class="detective-side-icon hint" aria-hidden="true">✦</span><b>Hints</b><span class="detective-chevron" aria-hidden="true">⌄</span></summary><div class="detective-hints">@foreach($case['hints'] as $index => $hint)<details><summary><span>{{ $index + 1 }}</span> Hint {{ $index + 1 }}</summary><p>{{ $hint }}</p></details>@endforeach</div></details>
            <section class="panel detective-side-card"><h2><span class="detective-side-icon inspect" aria-hidden="true">⌕</span>Inspect Buggy Parts</h2><p class="detective-instruction">Click the part(s) of the query you think are wrong. You can select more than one.</p>
                <form method="post" action="{{ route('siswa.fun-zone.query-detective.check') }}" class="detective-check-form" data-case-id="{{ $caseId }}">
                    @csrf<input type="hidden" name="case_id" value="{{ $caseId }}"><div class="detective-token-bank">@foreach($case['tokens'] as $token)<button type="button" class="detective-chip" data-token-id="{{ $token['id'] }}" aria-pressed="{{ in_array($token['id'], $caseState['selected'] ?? [], true) ? 'true' : 'false' }}">{{ $token['text'] }}</button>@endforeach</div><p class="detective-selection-status" aria-live="polite"></p>
                    @if(!($caseState['solved'] ?? false))<button type="submit" class="btn btn-primary detective-submit">Check Answer <span aria-hidden="true">➤</span></button>@endif
                </form>
            </section>
            <section class="panel detective-side-card"><h2><span class="detective-side-icon history" aria-hidden="true">◷</span>Case History</h2><div class="detective-history">@foreach($history as $item)<span class="{{ $item['state'] }}" aria-label="Case {{ $item['number'] }}: {{ ['solved' => 'solved', 'current' => 'in progress', 'pending' => 'pending'][$item['state']] }}">{{ $item['number'] }}</span>@endforeach</div><small class="detective-legend"><i class="solved"></i> Solved <i class="current"></i> Active <i class="pending"></i> Pending</small></section>
            <section class="panel detective-side-card"><h2><span class="detective-side-icon score" aria-hidden="true">◉</span>Score &amp; Progress</h2><dl class="detective-stats-list"><div><dt>Current score</dt><dd>{{ $session->score }}</dd></div><div><dt>Cases solved</dt><dd>{{ $session->solved_count }}/{{ $caseCount }}</dd></div><div><dt>Progress</dt><dd>{{ $progressPercent }}%</dd></div><div><dt>Attempts on this case</dt><dd>{{ $caseState['attempts'] ?? 0 }}</dd></div></dl></section>
            <section class="panel detective-side-card"><h2><span class="detective-side-icon reward" aria-hidden="true">◇</span>Score</h2><p class="detective-reward-note">Scores apply only to this game session.</p></section>
        </aside>
    </div>
    <a class="leisure-back" href="{{ route('siswa.leisure') }}">← Back to Fun Zone</a>
@endif
@endsection

@if(!isset($summary))
@push('scripts')
<script>
(() => {
    const form = document.querySelector('.detective-check-form');
    if (!form) return;
    const selected = new Set(@json($caseState['selected'] ?? []));
    const status = form.querySelector('.detective-selection-status');
    const sync = () => {
        document.querySelectorAll('.detective-token,.detective-chip').forEach((button) => {
            const active = selected.has(button.dataset.tokenId);
            button.classList.toggle('is-selected', active);
            button.setAttribute('aria-pressed', String(active));
        });
        status.textContent = selected.size ? `${selected.size} part(s) selected` : 'No parts selected yet';
    };
    document.querySelectorAll('.detective-token,.detective-chip').forEach((button) => button.addEventListener('click', () => {
        const id = button.dataset.tokenId;
        selected.has(id) ? selected.delete(id) : selected.add(id);
        sync();
    }));
    sync();
    form.addEventListener('submit', (event) => {
        if (!selected.size) {
            event.preventDefault();
            status.textContent = 'Select at least one query part to check.';
            return;
        }
        form.querySelectorAll('input[name="tokens[]"]').forEach((input) => input.remove());
        selected.forEach((id) => {
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = 'tokens[]'; input.value = id;
            form.append(input);
        });
    });
    document.querySelectorAll('[data-copy-query]').forEach((button) => button.addEventListener('click', async () => {
        const copyStatus = button.closest('.detective-query-card').querySelector('.detective-copy-status');
        try { await navigator.clipboard.writeText(button.dataset.copyQuery); copyStatus.textContent = 'Query copied.'; }
        catch (error) { copyStatus.textContent = 'Clipboard is unavailable in this browser.'; }
    }));
})();
</script>
@endpush
@endif
