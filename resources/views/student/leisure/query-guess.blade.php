@extends('layout')
@section('title', 'Guess Query Output')
@section('content')
<nav class="leisure-breadcrumb" aria-label="Breadcrumb"><a href="/siswa/dashboard">Dashboard</a><span aria-hidden="true">›</span><a href="{{ route('siswa.leisure') }}">Fun Zone</a><span aria-hidden="true">›</span><span aria-current="page">Guess Query Output</span></nav>

@if(isset($summary))
    <section class="panel guess-summary">
        <span class="leisure-kicker">GAME COMPLETED</span>
        <h1>Guess Query Output Results</h1>
        <p class="leisure-lead">This session is complete. Game scores are separate from academic grades.</p>
        <div class="guess-summary-score"><strong>{{ $summary->score }}</strong><span>out of 100 points</span></div>
        <div class="guess-score-grid"><div><b>{{ $summary->correct_count }}</b><span>Correct answers</span></div><div><b>{{ $summary->wrong_count }}</b><span>Wrong answers</span></div><div><b>{{ $questionCount }}</b><span>Questions completed</span></div><div><b>{{ $questionCount ? (int) round(100 * ($summary->correct_count + $summary->wrong_count) / $questionCount) : 0 }}%</b><span>Progress</span></div></div>
        <p class="guess-reward-note">This score applies only to this game session and does not affect academic grades.</p>
        <form method="post" action="{{ route('siswa.fun-zone.query-guess.new') }}">@csrf<button class="btn btn-primary">Play again</button> <a class="btn btn-outline-secondary" href="{{ route('siswa.leisure') }}">Back to Fun Zone</a></form>
    </section>
@else
    @php($percent = (int) round(100 * ($session->correct_count + $session->wrong_count) / $questionCount))
    <header class="guess-header">
        <div class="guess-title-wrap"><span class="guess-title-icon" aria-hidden="true">?</span><div><h1>Guess Query Output</h1><p>Test your SQL logic by predicting the output of each query. Choose the best answer!</p></div></div>
        <div class="guess-top-stats"><div><span class="guess-stat-icon score" aria-hidden="true">♜</span><span><small>Score</small><b>{{ $session->score }}</b></span></div><div><span class="guess-stat-icon streak" aria-hidden="true">♨</span><span><small>Streak</small><b>{{ $streak }} correct</b></span></div><div><span class="guess-stat-icon level" aria-hidden="true">▥</span><span><small>Level</small><b>—</b><small>Unavailable</small></span></div></div>
    </header>

    <div class="guess-layout">
        <section class="guess-main panel">
            <div class="guess-question-progress"><b>Question {{ $questionNumber }} <span>of {{ $questionCount }}</span></b><span>{{ $percent }}%</span></div>
            <div class="progress guess-progress" role="progressbar" aria-label="Game progress" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:{{ $percent }}%"></div></div>

            <div class="guess-source-grid">
                @foreach($datasetTables as $table)
                    <section class="guess-data-card"><div class="guess-card-title"><span class="guess-mini-icon" aria-hidden="true">▤</span><h2>Table: {{ $table['name'] }}</h2></div><div class="table-responsive guess-table-wrap"><table class="table table-sm guess-table mb-0"><thead><tr>@foreach($table['columns'] as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead><tbody>@foreach($table['rows'] as $row)<tr>@foreach($table['columns'] as $column)<td>{{ $row[$column] ?? 'NULL' }}</td>@endforeach</tr>@endforeach</tbody></table></div></section>
                @endforeach
                <section class="guess-query-card {{ count($datasetTables) > 1 ? 'span-two' : '' }}"><div class="guess-card-title"><span class="guess-mini-icon code" aria-hidden="true">&lt;/&gt;</span><h2>SQL Query</h2><button type="button" class="guess-copy" data-copy-query="{{ $question['query'] }}">▢ Copy</button></div><pre class="guess-code"><code>{!! $question['highlighted_query'] !!}</code></pre><span class="guess-copy-status" aria-live="polite"></span></section>
            </div>

            <h2 class="guess-prompt"><span aria-hidden="true">?</span>{{ $question['prompt'] }}</h2>
            @if($answer)
                <div class="guess-feedback {{ $answer['correct'] ? 'is-correct' : 'is-wrong' }}" role="status">
                    <b>{{ $answer['correct'] ? 'Correct answer!' : 'Not quite right.' }}</b>
                    <p>{{ $question['explanation'] }}</p>
                    @if(!$answer['correct'])<p class="mb-0">The correct answer is <strong>{{ $answer['correctOption'] }}</strong>.</p>@endif
                </div>
            @endif

            <form method="post" action="{{ route('siswa.fun-zone.query-guess.answer') }}" class="guess-answers">
                @csrf
                <input type="hidden" name="question_id" value="{{ $session->question_order[$session->current_index] }}">
                @foreach($question['options'] as $label => $rows)
                    <label class="guess-option {{ $answer && $answer['choice'] === $label ? 'is-chosen' : '' }} {{ $answer && $answer['correctOption'] === $label ? 'is-answer' : '' }}">
                        <input type="radio" name="choice" value="{{ $label }}" @checked(old('choice') === $label || ($answer && $answer['choice'] === $label)) @disabled($answer) required>
                        <span class="guess-option-letter">{{ $label }}</span>
                        <span class="guess-option-table"><table class="table table-sm mb-0"><thead><tr>@foreach(array_keys($rows[0] ?? array_fill_keys($question['columns'], null)) as $column)<th>{{ $column }}</th>@endforeach</tr></thead><tbody>@forelse($rows as $row)<tr>@foreach(array_keys($rows[0]) as $column)<td>{{ $row[$column] ?? 'NULL' }}</td>@endforeach</tr>@empty<tr><td class="guess-empty-result" colspan="{{ count($question['columns']) }}">No rows</td></tr>@endforelse</tbody></table></span>
                        @if($answer && $answer['correctOption'] === $label)<span class="guess-choice-indicator" aria-label="Correct answer">✓</span>@endif
                    </label>
                @endforeach
                @if(!$answer)<button type="submit" class="btn btn-primary guess-submit">Submit Answer <span aria-hidden="true">➤</span></button>@endif
            </form>

            <div class="guess-controls">
                <form method="post" action="{{ route('siswa.fun-zone.query-guess.reset') }}" data-confirm="Reset this game? Unfinished session history will be cleared.">@csrf<button class="btn btn-outline-secondary">↻ Reset</button></form>
                @if($answer && $questionNumber < $questionCount)<form method="post" action="{{ route('siswa.fun-zone.query-guess.next') }}">@csrf<button class="btn btn-primary">Next Question →</button></form>@endif
            </div>
        </section>

        <aside class="guess-sidebar">
            <details class="panel guess-side-card" open><summary><span class="guess-side-icon hint" aria-hidden="true">✦</span><b>Hints</b><span class="guess-chevron" aria-hidden="true">⌄</span></summary><div class="guess-hints">@foreach($question['hints'] as $index => $hint)<details><summary>Hint {{ $index + 1 }}</summary><p>{{ $hint }}</p></details>@endforeach</div></details>
            <section class="panel guess-side-card"><h2><span class="guess-side-icon history" aria-hidden="true">◷</span>Answer History</h2><div class="guess-history" aria-label="Question statuses">@foreach($history as $item)<span class="{{ $item['state'] }}" aria-label="Question {{ $item['number'] }}: {{ ['correct' => 'correct', 'wrong' => 'wrong', 'current' => 'active', 'pending' => 'unanswered'][$item['state']] }}">{{ $item['number'] }}</span>@endforeach</div><small class="guess-history-legend"><i class="correct"></i> Correct <i class="wrong"></i> Wrong <i class="pending"></i> Unanswered</small></section>
            <section class="panel guess-side-card"><h2><span class="guess-side-icon progress" aria-hidden="true">◉</span>Score &amp; Progress</h2><dl class="guess-score-list"><div><dt>Current score</dt><dd>{{ $session->score }}</dd></div><div><dt><i class="score-dot correct">✓</i>Correct answers</dt><dd>{{ $session->correct_count }}</dd></div><div><dt><i class="score-dot wrong">×</i>Wrong answers</dt><dd>{{ $session->wrong_count }}</dd></div><div><dt>Answered</dt><dd>{{ $session->correct_count + $session->wrong_count }}/{{ $questionCount }}</dd></div><div><dt>Progress</dt><dd>{{ $percent }}%</dd></div></dl></section>
            <section class="panel guess-side-card"><h2><span class="guess-side-icon reward" aria-hidden="true">◇</span>Score</h2><p class="guess-reward-note">Scores apply only to this game session.</p></section>
        </aside>
    </div>
    <a class="leisure-back" href="{{ route('siswa.leisure') }}">← Back to Fun Zone</a>
@endif
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-copy-query]').forEach((button) => {
    button.addEventListener('click', async () => {
        const status = button.closest('.guess-query-card').querySelector('.guess-copy-status');
        try {
            await navigator.clipboard.writeText(button.dataset.copyQuery);
            status.textContent = 'Query copied.';
        } catch (error) {
            status.textContent = 'Clipboard is unavailable in this browser.';
        }
    });
});
</script>
@endpush
