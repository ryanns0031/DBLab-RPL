@extends('layout')
@section('title', match($kind) {
    'materials' => 'Learning Materials',
    'challenges' => 'Challenge',
    'projects' => 'Project',
    'pretest' => 'Pre-test',
    default => 'Post-test',
})
@section('content')
@php($title = match($kind) {
    'materials' => 'Learning Materials',
    'challenges' => 'Challenge',
    'projects' => 'Project',
    'pretest' => 'Pre-test',
    default => 'Post-test',
})
<nav class="student-crumb" aria-label="Breadcrumb">
    <a href="/siswa/dashboard">Dashboard</a><span aria-hidden="true">/</span><span aria-current="page">{{ $title }}</span>
</nav>
<header class="student-list-heading">
    <div class="eyebrow">DATABASE EXPLORATION</div>
    <h1>{{ $title }}</h1>
    <p class="muted">Every step brings you closer to mastering Databases.</p>
</header>
<div class="content-grid student-content-grid">
    @forelse($rows as $row)
        <article class="panel content-card student-resource-card">
            <div class="section-title">
                <span class="quick-icon" aria-hidden="true">{{ $kind === 'materials' ? '▤' : ($kind === 'challenges' ? 'ϟ' : ($kind === 'projects' ? '◇' : '▣')) }}</span>
                @if(in_array($kind, ['pretest', 'posttest']))
                    <span class="badge text-bg-light">{{ $row->questions_count }} questions</span>
                @elseif($kind === 'challenges')
                    <span class="badge text-bg-light">{{ match($row->difficulty) { 'Mudah' => 'Easy', 'Menengah' => 'Medium', 'Sulit' => 'Hard', default => $row->difficulty } }}</span>
                @elseif($kind === 'materials')
                    <span class="badge text-bg-light">Week {{ $row->week }}</span>
                @else
                    <span class="badge text-bg-light">Active project</span>
                @endif
            </div>
            <h2>{{ $row->title }}</h2>
            <p>{{ $row->description ?: 'Measure your understanding by completing this test.' }}</p>
            @if($kind === 'projects' && $row->deadline)
                <small class="muted">Submission deadline: {{ \Illuminate\Support\Carbon::parse($row->deadline)->locale('en')->translatedFormat('d F Y') }}</small>
            @endif
            <a class="btn btn-outline-primary mt-3" href="/siswa/{{ in_array($kind, ['pretest', 'posttest']) ? 'tests' : $kind }}/{{ $row->id }}">
                {{ $kind === 'materials' ? 'Read Material' : (in_array($kind, ['pretest', 'posttest']) ? 'Start Test' : ($kind === 'challenges' ? 'Start Challenge' : 'View Project')) }} <span aria-hidden="true">→</span>
            </a>
            @if($kind === 'materials' && $row->file_path)
                <a class="student-download-link" href="/materials/{{ $row->id }}/download">↓ Download Material</a>
            @endif
        </article>
    @empty
        <div class="panel empty student-list-empty">
            <span class="student-empty-mark" aria-hidden="true">{{ $kind === 'materials' ? '▤' : '✦' }}</span>
            <h2>No active {{ strtolower($title) }} yet</h2>
            <p>Content from your teacher will appear here once it is available for your class.</p>
        </div>
    @endforelse
</div>
@endsection
