@extends('layout')
@section('title', 'Start New Discussion · Discussion Forum')

@section('content')
<div class="discuss-container discuss-form-container">
    <nav class="leisure-breadcrumb" aria-label="Breadcrumb">
        <a href="/siswa/dashboard">Dashboard</a>
        <span aria-hidden="true">›</span>
        <a href="{{ route('siswa.leisure') }}">Fun Zone</a>
        <span aria-hidden="true">›</span>
        <a href="{{ route('siswa.fun-zone.discussions') }}">Discussion Forum</a>
        <span aria-hidden="true">›</span>
        <span aria-current="page">Start New Discussion</span>
    </nav>

    <div class="panel discuss-form-card">
        <header class="discuss-form-header">
            <span class="discuss-form-icon" aria-hidden="true">✎</span>
            <div>
                <h1>Start a New Discussion</h1>
                <p class="muted">Ask anything confusing or discuss database concepts with your classmates.</p>
            </div>
        </header>

        <form method="post" action="{{ route('siswa.fun-zone.discussions.store') }}" class="discuss-main-form">
            @csrf

            {{-- Title --}}
            <div class="mb-3">
                <label for="title" class="form-label">
                    Discussion Title <span class="text-danger">*</span>
                </label>
                <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}" placeholder="Example: Why does a LEFT JOIN query return NULL for certain columns?" required maxlength="200">
                @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <small class="form-text text-muted">Write a specific title so classmates can easily recognize your question.</small>
            </div>

            {{-- Category --}}
            <div class="mb-3">
                <label for="discussion_category_id" class="form-label">
                    Category <span class="text-danger">*</span>
                </label>
                <select name="discussion_category_id" id="discussion_category_id" class="form-select @error('discussion_category_id') is-invalid @enderror" required>
                    <option value="">-- Select a Category --</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('discussion_category_id') == $category->id)>
                            {{ $category->name }} &mdash; {{ $category->description }}
                        </option>
                    @endforeach
                </select>
                @error('discussion_category_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Content --}}
            <div class="mb-3">
                <label for="content" class="form-label">
                    Question / Discussion Details <span class="text-danger">*</span>
                </label>
                <textarea name="content" id="content" rows="6" class="form-control @error('content') is-invalid @enderror" placeholder="Explain your question, task context, or thoughts clearly..." required>{{ old('content') }}</textarea>
                @error('content')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Optional SQL Snippet --}}
            <div class="mb-4">
                <label for="sql_snippet" class="form-label">
                    SQL Code Snippet <small class="text-muted">(Optional)</small>
                </label>
                <textarea name="sql_snippet" id="sql_snippet" rows="4" class="form-control font-monospace discuss-sql-input @error('sql_snippet') is-invalid @enderror" placeholder="SELECT nama, kelas FROM siswa WHERE nilai >= 85;">{{ old('sql_snippet') }}</textarea>
                @error('sql_snippet')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <small class="form-text text-muted">Paste the query you are testing so classmates can inspect the issue directly.</small>
            </div>

            <div class="discuss-form-actions">
                <button type="submit" class="btn btn-primary">
                    <span>Publish Discussion</span>
                    <span aria-hidden="true">→</span>
                </button>
                <a href="{{ route('siswa.fun-zone.discussions') }}" class="btn btn-outline-secondary">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

