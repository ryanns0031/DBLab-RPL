@extends('layout')

@section('content')
<a href="/siswa/projects">← All projects</a>
<h1 class="mt-3">{{ $project->title }}</h1>
<p class="preserve">{{ $project->description }}</p>
<p class="muted">Submission status: {{ $submission ? ($submission->is_late ? 'Late' : 'Submitted') : 'Not submitted' }}</p>
<p class="muted">Week {{ $project->week }} · Deadline {{ $deadlineAt->timezone(config('app.timezone'))->format('d M Y, H:i') }} ({{ config('app.timezone') }})</p>

@if(now()->greaterThanOrEqualTo($deadlineAt))
    @if($project->allow_late_submissions)
        <div class="alert alert-warning">The deadline has passed. Late submissions are still accepted and will be marked late.</div>
    @else
        <div class="alert alert-danger">The deadline has passed. Submissions are closed.</div>
    @endif
@elseif(!$submission)
    <div class="learning-timer learning-deadline-timer" data-server-countdown data-countdown-mode="deadline" data-target-time="{{ $deadlineAt->timestamp }}" data-server-now="{{ now()->timestamp }}" role="timer" aria-live="polite">
        <span class="learning-timer-icon" aria-hidden="true">◷</span><span><b>Deadline <strong data-countdown-value>--</strong></b><small data-countdown-status>Time until deadline</small></span>
    </div>
    <script src="{{ asset('assets/timing.js') }}?v=20261027" defer></script>
@endif

<div class="dashboard-columns">
    <section class="panel">
        <h3>Step by step</h3>
        @foreach($project->steps as $step)
            <form action="/siswa/steps/{{ $step->id }}" method="post" class="project-step">@csrf
                <input type="hidden" name="complete" value="{{ in_array($step->id, $completed) ? 0 : 1 }}">
                <button class="step-check {{ in_array($step->id, $completed) ? 'done' : '' }}" aria-label="Toggle status {{ $step->title }}">{{ in_array($step->id, $completed) ? '✓' : '○' }}</button>
                <span>{{ $step->title }}</span><small>{{ in_array($step->id, $completed) ? 'Done' : 'Incomplete' }}</small>
            </form>
        @endforeach
        <small class="muted">The checklist tracks your self-paced progress. Your teacher grades your submitted work.</small>
    </section>
    <section class="panel">
        <h3>Submit your work</h3>
        @if($submission)
            <div class="alert alert-info">
                Status: {{ $submission->is_late ? 'Late' : 'Submitted' }}<br>
                Last submitted: {{ $submission->updated_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}
                @if($submission->is_late)<br><strong>Late submission</strong>@endif
                <br>Score: {{ $submission->score ?? 'Not graded yet' }}
                @if($submission->feedback)<br>{{ $submission->feedback }}@endif
                @if($submission->original_name)<br>Attachment: {{ $submission->original_name }}@endif
            </div>
        @endif
        @if($canSubmitProject)
            <form method="post" action="/siswa/projects/{{ $project->id }}" enctype="multipart/form-data">@csrf
                <label for="notes" class="form-label">Project notes / repository link</label>
                <textarea id="notes" name="notes" rows="5" class="form-control" required>{{ old('notes', $submission?->notes) }}</textarea>
                <label for="project-file" class="form-label mt-3">Attachment PDF / ZIP / TXT (max. 10 MB)</label>
                <input id="project-file" type="file" name="file" class="form-control" accept=".pdf,.zip,.txt">
                <button class="btn btn-primary mt-3">{{ $submission ? 'Update Submission' : 'Submit Project' }}</button>
            </form>
        @else
            <p>Submissions for this project are closed.</p>
        @endif
    </section>
</div>
@endsection
