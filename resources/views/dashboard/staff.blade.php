@if($role === 'guru')
    <div class="staff-dashboard">
        <section class="staff-hero staff-hero-teacher">
            <img src="/assets/tebak-hasil-query.png" alt="SQL learning workspace illustration" aria-hidden="true">
            <div class="staff-hero-wash" aria-hidden="true"></div>
            <div class="staff-hero-copy">
                <div class="eyebrow">TEACHER WORKSPACE · {{ now()->locale('en')->translatedFormat('l, d F Y') }}</div>
                <h1>Hello, {{ auth()->user()->name }}</h1>
                <p>Manage learning materials, monitor class progress, and help students complete their next challenges.</p>
                <div class="staff-hero-actions">
                    <a class="staff-primary-action" href="/guru/materials#editor">＋ Manage Materials</a>
                    <a class="staff-secondary-action" href="/guru/tests#editor">Create Test <span aria-hidden="true">→</span></a>
                </div>
                @if($year)<small class="staff-year-note">Academic year {{ $year->name }} · Semester {{ $year->semester === 'Ganjil' ? 'Odd' : ($year->semester === 'Genap' ? 'Even' : $year->semester) }}</small>@endif
            </div>
        </section>

        <section class="staff-stat-grid" aria-label="Learning statistics">
            <article class="staff-stat-card tone-blue"><span class="staff-stat-icon">♙</span><div><small>Students</small><strong>{{ $students->count() }}</strong><span>in your assigned classes</span></div></article>
            <article class="staff-stat-card tone-violet"><span class="staff-stat-icon">▤</span><div><small>Active materials</small><strong>{{ $materials->count() }}</strong><span>ready for students</span></div></article>
            <article class="staff-stat-card tone-amber"><span class="staff-stat-icon">☑</span><div><small>Active tests</small><strong>{{ $evaluationTestsCount }}</strong><span>{{ $evaluationCount }} submissions recorded</span></div></article>
            <article class="staff-stat-card tone-green"><span class="staff-stat-icon">◷</span><div><small>Class progress</small><strong>{{ $classProgress }}%</strong><span>average student progress</span></div></article>
        </section>

        <section class="staff-quick-grid" aria-label="Quick access">
            <a href="/guru/students" class="tone-blue"><span>♙</span><b>Student List</b><small>View progress and learning outcomes</small><i>→</i></a>
            <a href="/guru/projects#editor" class="tone-green"><span>◇</span><b>Manage Projects</b><small>Set instructions and deadlines</small><i>→</i></a>
            <a href="/guru/analytics" class="tone-violet"><span>◷</span><b>Class Analytics</b><small>Review learning performance</small><i>→</i></a>
            <a href="/guru/challenges#editor" class="tone-amber"><span>ϟ</span><b>Manage Challenges</b><small>Add SQL practice tasks</small><i>→</i></a>
        </section>

        <section class="staff-dashboard-grid">
            <article class="staff-panel staff-classes-panel">
                <header class="staff-panel-heading"><div><small>ASSIGNED CLASSES</small><h2>Classrooms</h2></div><a href="/guru/students">View students <span aria-hidden="true">→</span></a></header>
                @forelse($classes as $class)
                    <a class="staff-class-row" href="/guru/students?class_id={{ $class->id }}"><span class="staff-class-mark">{{ mb_substr($class->name, 0, 1) }}</span><span><b>{{ $class->name }}</b><small>{{ $class->level }} · Academic year {{ $class->academicYear?->name ?? 'not set' }}</small></span><strong>{{ $class->students_count }}<small>students</small></strong></a>
                @empty
                    <div class="staff-empty"><b>No classes assigned yet</b><p>Contact the administrator to assign your classes.</p></div>
                @endforelse
            </article>

            <article class="staff-panel staff-progress-panel">
                <header class="staff-panel-heading"><div><small>ASSESSMENT RESULTS</small><h2>Class summary</h2></div><a href="/guru/analytics">Analytics <span aria-hidden="true">→</span></a></header>
                <div class="staff-average-score"><strong>{{ $evaluationAverage === null ? '—' : number_format($evaluationAverage, 1, '.', ',') }}</strong><span>average submitted test score</span></div>
                <div class="staff-progress-track" role="progressbar" aria-label="Class progress" aria-valuenow="{{ $classProgress }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ $classProgress }}%"></span></div>
                <div class="staff-progress-caption"><span>Class learning progress</span><b>{{ $classProgress }}%</b></div>
                <div class="staff-evaluation-count"><span>Pre-test completed</span><b>{{ $preDone }}</b><span>Post-test completed</span><b>{{ $postDone }}</b></div>
            </article>

            <article class="staff-panel">
                <header class="staff-panel-heading"><div><small>LATEST</small><h2>Learning materials</h2></div><a href="/guru/materials">All materials <span aria-hidden="true">→</span></a></header>
                @forelse($materials->take(4) as $material)
                    <a class="staff-material-row" href="/guru/materials?edit={{ $material->id }}#editor"><span>{{ str_pad($material->week, 2, '0', STR_PAD_LEFT) }}</span><div><b>{{ $material->title }}</b><small>{{ $classes->firstWhere('id', $material->class_id)?->name }} · {{ $material->status === 'aktif' ? 'active' : 'inactive' }}</small></div><i aria-hidden="true">→</i></a>
                @empty
                    <div class="staff-empty"><b>No materials yet</b><p>Add your first material for your class.</p></div>
                @endforelse
            </article>

            <article class="staff-panel">
                <header class="staff-panel-heading"><div><small>STUDENT ACTIVITY</small><h2>Latest</h2></div><a href="/guru/students">Monitor class <span aria-hidden="true">→</span></a></header>
                @forelse($logs->take(5) as $log)
                    <div class="staff-activity-row"><span class="staff-activity-dot"></span><div><b>{{ $log->description }}</b><small>{{ $log->user?->name ?? 'User' }} · {{ $log->created_at->locale('en')->diffForHumans() }}</small></div></div>
                @empty
                    <div class="staff-empty"><b>No activity yet</b><p>Student learning activity will be recorded here.</p></div>
                @endforelse
            </article>

            <article class="staff-panel staff-wide-panel">
                <header class="staff-panel-heading"><div><small>STUDENT SUBMISSIONS</small><h2>Recent projects</h2></div><a href="/guru/projects">Manage projects <span aria-hidden="true">→</span></a></header>
                @forelse($recentProjectSubmissions as $submission)
                    <a class="staff-submission-row" href="/guru/projects/{{ $submission->project_id }}/submissions"><span class="staff-submission-icon">◇</span><span><b>{{ $submission->student?->name ?? 'Student' }}</b><small>{{ $submission->project?->title }} · {{ $submission->updated_at->locale('en')->diffForHumans() }}</small></span><strong>{{ $submission->score === null ? 'Needs grading' : 'Score '.$submission->score }}</strong></a>
                @empty
                    <div class="staff-empty"><b>No project submissions yet</b><p>Student submissions will appear once turned in.</p></div>
                @endforelse
            </article>
        </section>
    </div>
@else
    <div class="staff-dashboard">
        <section class="staff-hero staff-hero-admin">
            <img src="/assets/tebak-hasil-query.png" alt="Database and learning space illustration" aria-hidden="true">
            <div class="staff-hero-wash" aria-hidden="true"></div>
            <div class="staff-hero-copy">
                <div class="eyebrow">ADMINISTRATION CENTER · {{ now()->locale('en')->translatedFormat('l, d F Y') }}</div>
                <h1>Welcome, {{ auth()->user()->name }}</h1>
                <p>Manage accounts, classes, and DBLab-RPL platform activity from one place.</p>
                <div class="staff-hero-actions"><a class="staff-primary-action" href="/admin/users?role=siswa#editor">＋ Add Student</a><a class="staff-secondary-action" href="/admin/import">Import Data <span aria-hidden="true">→</span></a></div>
                @if($year)<small class="staff-year-note">Active academic year: {{ $year->name }} · Semester {{ $year->semester === 'Ganjil' ? 'Odd' : ($year->semester === 'Genap' ? 'Even' : $year->semester) }}</small>@endif
            </div>
        </section>

        <section class="staff-stat-grid staff-admin-stats" aria-label="Platform statistics">
            @foreach([['Users', $counts['Pengguna'], 'All registered accounts', 'tone-blue', '♙'], ['Students', $counts['Siswa'], 'Student accounts', 'tone-violet', '♧'], ['Teachers', $counts['Guru'], 'Teacher accounts', 'tone-amber', '♙'], ['Active materials', $counts['Materi aktif'], 'Learning content', 'tone-green', '▤']] as [$label, $value, $hint, $tone, $icon])
                <article class="staff-stat-card {{ $tone }}"><span class="staff-stat-icon">{{ $icon }}</span><div><small>{{ $label }}</small><strong>{{ number_format($value) }}</strong><span>{{ $hint }}</span></div></article>
            @endforeach
        </section>

        <section class="staff-quick-grid staff-admin-quick" aria-label="Admin quick access">
            <a href="/admin/users?role=guru#editor" class="tone-blue"><span>♙</span><b>Add Teacher</b><small>Register teacher accounts</small><i>→</i></a>
            <a href="/admin/classes#editor" class="tone-green"><span>▦</span><b>Manage Classes</b><small>Configure classes and academic years</small><i>→</i></a>
            <a href="/admin/assignments" class="tone-violet"><span>♧</span><b>Teacher Assignments</b><small>Assign teachers to classes</small><i>→</i></a>
            <a href="/review/pameran-karya" class="tone-amber"><span>▧</span><b>Review Showcase</b><small>Moderate student projects</small><i>→</i></a>
        </section>

        <section class="staff-dashboard-grid staff-admin-grid">
            <article class="staff-panel staff-wide-panel">
                <header class="staff-panel-heading"><div><small>PLATFORM USAGE</small><h2>Activity in the last 7 days</h2></div><a href="/admin/logs">System logs <span aria-hidden="true">→</span></a></header>
                <div class="staff-chart-wrap"><canvas id="admin-activity-chart" aria-label="Daily activity count chart"></canvas></div>
            </article>
            <article class="staff-panel">
                <header class="staff-panel-heading"><div><small>RECENT ACCOUNTS</small><h2>New users</h2></div><a href="/admin/users">Manage users <span aria-hidden="true">→</span></a></header>
                @forelse($recentUsers as $user)
                    <a class="staff-user-row" href="/admin/users?role={{ $user->role }}"><span class="staff-avatar-mark">{{ mb_substr($user->name, 0, 1) }}</span><span><b>{{ $user->name }}</b><small>{{ $user->email }}</small></span><i class="staff-role-badge role-{{ $user->role }}">{{ match($user->role) { 'guru' => 'Teacher', 'siswa' => 'Student', default => 'Admin' } }}</i></a>
                @empty
                    <div class="staff-empty"><b>No users yet</b><p>Newest users will appear here.</p></div>
                @endforelse
            </article>
            <article class="staff-panel">
                <header class="staff-panel-heading"><div><small>LATEST CONTENT</small><h2>Learning materials</h2></div><a href="/admin/classes">Class list <span aria-hidden="true">→</span></a></header>
                @forelse($recentContent as $material)
                    <div class="staff-material-row"><span>{{ str_pad($material->week, 2, '0', STR_PAD_LEFT) }}</span><div><b>{{ $material->title }}</b><small>{{ $material->schoolClass?->name ?? 'Class unavailable' }} · {{ $material->status === 'aktif' ? 'active' : 'inactive' }}</small></div></div>
                @empty
                    <div class="staff-empty"><b>No materials yet</b><p>Teacher-created materials will appear here.</p></div>
                @endforelse
            </article>
            <article class="staff-panel">
                <header class="staff-panel-heading"><div><small>ADMINISTRATION ACTIVITY</small><h2>Latest logs</h2></div><a href="/admin/logs">All activity <span aria-hidden="true">→</span></a></header>
                @forelse($logs->take(5) as $log)
                    <div class="staff-activity-row"><span class="staff-activity-dot"></span><div><b>{{ $log->description }}</b><small>{{ $log->user?->name ?? 'System' }} · {{ $log->created_at->locale('en')->diffForHumans() }}</small></div></div>
                @empty
                    <div class="staff-empty"><b>No activity yet</b><p>System logs will appear once activity occurs.</p></div>
                @endforelse
            </article>
        </section>
    </div>
    @push('scripts')
        <script src="/assets/chart.umd.js"></script>
        <script>
            const activityCanvas = document.getElementById('admin-activity-chart');
            if (activityCanvas && window.Chart) {
                new Chart(activityCanvas, {
                    type: 'bar',
                    data: { labels: @json(collect($activityChart)->pluck('label')), datasets: [{ label: 'Activity', data: @json(collect($activityChart)->pluck('count')), backgroundColor: '#8dbcf5', hoverBackgroundColor: '#2166d5', borderRadius: 8, maxBarThickness: 42 }] },
                    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } } }
                });
            }
        </script>
    @endpush
@endif
