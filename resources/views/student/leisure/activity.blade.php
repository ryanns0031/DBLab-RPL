@extends('layout')
@section('title', $activity['title'])
@section('content')
<nav class="leisure-breadcrumb" aria-label="Breadcrumb"><a href="/siswa/dashboard">Dashboard</a><span aria-hidden="true">›</span><a href="{{ route('siswa.leisure') }}">Fun Zone</a><span aria-hidden="true">›</span><span aria-current="page">{{ $activity['title'] }}</span></nav>
<div class="leisure-activity-head"><span class="leisure-kicker">FUN ZONE</span><h1>{{ $activity['title'] }}</h1><p class="leisure-lead">{{ $activity['description'] }}</p></div>

@if($slug === 'tebak-query' || $slug === 'query-detective')
    <section class="panel leisure-workspace">
        <div class="leisure-prompt"><span class="leisure-kicker">{{ $slug === 'tebak-query' ? 'READ THE QUERY' : 'FIND THE FIX' }}</span><h2>{{ $details['question'] }}</h2></div>
        <pre class="leisure-code"><code>{{ $details['query'] }}</code></pre>
        @if($slug === 'tebak-query')<p class="muted">Sample data: XI RPL 1 has Andi (85), Rina (90), and Budi (78). Dewi (88) is in XI RPL 2.</p>@else<p class="muted">Remember, text values in SQL must be enclosed in quotes.</p>@endif
        <form method="post" action="{{ route('siswa.leisure.submit', ['activity' => $slug]) }}" class="leisure-answers">
            @csrf
            @foreach($details['options'] as $key => $option)
                <label class="leisure-answer"><input type="radio" name="answer" value="{{ $key }}" @checked(old('answer') === $key) required><span class="answer-key">{{ strtoupper($key) }}</span><span>{{ $option }}</span></label>
            @endforeach
            <button class="btn btn-primary">Check answer</button>
        </form>
    </section>
@elseif($slug === 'database-escape-room')
    <section class="panel leisure-workspace">
        <div class="leisure-mission"><span class="leisure-kicker">MISSION 1 · SERVER ROOM TERMINAL</span><h2>{{ $details['mission'] }}</h2><p class="muted">Hint: {{ $details['hint'] }}</p></div>
        @include('partials.schema')
        <form method="post" action="{{ route('siswa.leisure.submit', ['activity' => $slug]) }}" class="leisure-sql-form">
            @csrf
            <label for="escape-query" class="form-label">Write your SQL query</label>
            <textarea id="escape-query" name="query" class="form-control leisure-query" maxlength="4000" required>{{ old('query', 'SELECT nama FROM pelanggan WHERE kota = \'Surabaya\';') }}</textarea>
            <button class="btn btn-primary mt-3">Run query</button>
        </form>
        <p class="leisure-safety">Queries run in an isolated SQLite sandbox. Only a single SELECT is permitted; the application database is never touched.</p>
    </section>
@elseif($slug === 'database-fun-facts')
    <div class="leisure-facts">
        @foreach($details['facts'] as $fact)
            <article class="panel leisure-fact"><span class="leisure-fact-mark" aria-hidden="true">▦</span><div><h2>{{ $fact['title'] }}</h2><p>{{ $fact['body'] }}</p></div></article>
        @endforeach
    </div>
@elseif($slug === 'mini-games-sql')
    <section class="leisure-catalog">
        @foreach($details['games'] as $game)
            @if($game === 'sql-shopkeeper')
                <a class="panel leisure-catalog-item shopkeeper-catalog-card" href="{{ route('siswa.fun-zone.sql-shopkeeper') }}"><span class="leisure-catalog-icon" aria-hidden="true">🏪</span><span><b>SQL Shopkeeper 3D</b><small>Manage a store, serve customers, and use SQL to make business decisions. · 3D Simulation · Beginner</small>@if($shopkeeperProgress)<small class="shopkeeper-progress">Progress: Level {{ min(5, $shopkeeperProgress->highest_level) }}/5</small>@else<small class="shopkeeper-progress">Not played yet · progress saved per account</small>@endif</span><span aria-hidden="true">Play →</span></a>
            @else
                <a class="panel leisure-catalog-item" href="{{ $game === 'tebak-query' ? route('siswa.fun-zone.query-guess') : ($game === 'query-detective' ? route('siswa.fun-zone.query-detective') : route('siswa.leisure.activity', ['activity' => $game])) }}"><span class="leisure-catalog-icon" aria-hidden="true">⌘</span><span><b>{{ ['tebak-query' => 'Guess Query Output', 'query-detective' => 'Query Detective', 'database-escape-room' => 'Database Escape Room'][$game] }}</b><small>{{ ['tebak-query' => 'Guess which rows match the SQL condition.', 'query-detective' => 'Fix broken SQL queries.', 'database-escape-room' => 'Complete the mission in the SQL sandbox.'][$game] }}</small></span><span aria-hidden="true">→</span></a>
            @endif
        @endforeach
    </section>
@else
    <section class="panel leisure-empty-state"><span class="leisure-empty-icon" aria-hidden="true">▧</span><h2>No public projects yet</h2><p>No projects have been shared to the Showcase yet. Academic projects and submissions remain private.</p><a class="btn btn-outline-primary" href="{{ route('siswa.leisure') }}">Back to Fun Zone</a></section>
@endif

<a class="leisure-back" href="{{ route('siswa.leisure') }}">← Back to Fun Zone</a>
@endsection
