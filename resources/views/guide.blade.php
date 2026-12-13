@extends('layout')

@section('title', 'User Guide')

@section('content')
<div class="reading panel guide-page">
    <div class="eyebrow">HELP CENTER</div>
    <h1>DBLab RPL User Guide</h1>
    <p class="guide-intro">Guide to using DBLab RPL for Admins, Teachers, and Students.</p>

    <nav class="guide-index" aria-label="Guide table of contents">
        <a href="#tentang">About DBLab</a>
        <a href="#masuk">Sign in and navigation</a>
        <a href="#admin">Admin Guide</a>
        <a href="#guru">Teacher Guide</a>
        <a href="#siswa">Student Guide</a>
        <a href="#zona-santai">Fun Zone</a>
        <a href="#bantuan">Troubleshooting</a>
    </nav>

    <section id="tentang" class="guide-section">
        <h2>1. About DBLab RPL</h2>
        <p>DBLab RPL is a Database learning platform featuring materials, SQL practice, tests, challenges, and projects. The application has three roles:</p>
        <ul>
            <li><strong>Admin:</strong> manages academic years, classes, user accounts, student imports, teacher assignments, and activity logs.</li>
            <li><strong>Teacher:</strong> manages materials and learning activities, grades submissions, and views class analytics.</li>
            <li><strong>Student:</strong> studies materials, takes tests and challenges, practices SQL, submits projects, and tracks progress.</li>
        </ul>
    </section>

    <section id="masuk" class="guide-section">
        <h2>2. Sign in and navigation</h2>
        <ol>
            <li>Open the DBLab RPL web address provided by your school.</li>
            <li>Sign in using your registered account. You can log in with email and password or Google, depending on school settings.</li>
            <li>Once signed in, the dashboard displays the workspace tailored to your role.</li>
            <li>Use the navigation menu to switch pages. Click <strong>Log out</strong> to end your session.</li>
            <li>Use the theme toggle button to switch between light and dark mode. Your preference is saved in the browser.</li>
        </ol>
        <p>If you cannot sign in, make sure your account is registered and active. Contact your school administrator if your account is not yet available.</p>
    </section>

    <section id="admin" class="guide-section">
        <h2>3. Admin Guide</h2>
        <p>Admins set up school records and user accounts.</p>
        <h3>Managing academic years, classes, and users</h3>
        <ol>
            <li>Open the corresponding management menu.</li>
            <li>Add or update academic years, classes, teachers, and students.</li>
            <li>Review the details carefully before saving.</li>
            <li>Deactivate accounts or content no longer in use so historical records remain preserved.</li>
        </ol>
        <h3>Importing student data</h3>
        <ol>
            <li>Open the <strong>Import</strong> menu.</li>
            <li>Upload a CSV or XLSX file matching the provided template.</li>
            <li>Inspect the preview and fix any rows flagged with errors.</li>
            <li>Proceed with the import once the data looks valid.</li>
        </ol>
        <p>The import limit is 500 rows and 2 MB file size. For XLSX files, extracted content is limited to 20 MB.</p>
        <h3>Assignments and activity</h3>
        <p>Admins can assign teachers to classes and review system activity logs. Make sure teachers are assigned to the right classes so they can view relevant students and learning data.</p>
    </section>

    <section id="guru" class="guide-section">
        <h2>4. Teacher Guide</h2>
        <p>Teachers prepare learning materials and activities, then review student submissions.</p>
        <h3>Preparing materials</h3>
        <ol>
            <li>Open the <strong>Materials</strong> menu.</li>
            <li>Add a title, description, and material content.</li>
            <li>Optionally attach a PDF or DOCX file, or link a YouTube video.</li>
            <li>Save and set the material to active so students can view it.</li>
        </ol>
        <p>Material and project attachment sizes are limited to 10 MB. Files are stored privately and download access is verified by the application.</p>
        <h3>Creating tests and questions</h3>
        <ol>
            <li>Open the <strong>Tests</strong> menu, then create or select a test.</li>
            <li>Add questions and their answer keys.</li>
            <li>Set a time limit or details if needed.</li>
            <li>Review all questions before activating the test.</li>
        </ol>
        <p>Test questions are snapshotted when a student starts a test to keep grading consistent. Answer keys are never shown on student pages.</p>
        <h3>Creating challenges</h3>
        <ol>
            <li>Open the <strong>Challenge</strong> menu.</li>
            <li>Fill in the task instructions and expected SQL query.</li>
            <li>Test the expected query in SQL Lab against the sample database.</li>
            <li>Save and activate the challenge.</li>
        </ol>
        <p>SQL Lab runs on SQLite. Challenge grading ignores row order and column aliases, while checking column order and duplicate rows.</p>
        <h3>Creating and grading projects</h3>
        <ol>
            <li>Open the <strong>Project</strong> menu, then enter instructions and a deadline.</li>
            <li>Add project steps or checklist items.</li>
            <li>Monitor submissions via the submissions page.</li>
            <li>Review student work, download any attachments, and enter a grade.</li>
        </ol>
        <p>Students can resubmit projects before the deadline. Resubmission clears previous grades or allows updated review depending on policy.</p>
        <h3>Monitoring students and analytics</h3>
        <p>Use the Students page to track class progress and the Analytics page to review learning outcomes. Score gain is calculated from students who completed both pre-test and post-test; participant counts may differ between the two tests.</p>
    </section>

    <section id="siswa" class="guide-section">
        <h2>5. Student Guide</h2>
        <h3>Reading materials</h3>
        <ol>
            <li>Open the <strong>Materials</strong> menu.</li>
            <li>Select the material you want to study.</li>
            <li>Read the content or open any attachments.</li>
            <li>Mark the material as completed once finished.</li>
        </ol>
        <h3>Taking tests</h3>
        <ol>
            <li>Open the pre-test or post-test list.</li>
            <li>Select a test and click start.</li>
            <li>Answer each question and keep an eye on the time limit.</li>
            <li>Submit your answers when finished.</li>
        </ol>
        <p>Tests can only be submitted once. Review your answers before submitting.</p>
        <h3>Using SQL Lab</h3>
        <ol>
            <li>Open the <strong>SQL Lab</strong> menu.</li>
            <li>Write a single <code>SELECT</code> statement in the editor.</li>
            <li>Run the query and inspect the result or error message.</li>
            <li>Refine your query and run it again.</li>
        </ol>
        <p>SQL Lab provides sample tables <code>siswa</code>, <code>pelanggan</code>, and <code>pesanan</code>. Only a single SELECT statement is allowed and results are capped at 200 rows. Statements like INSERT, UPDATE, DELETE, and CREATE are not supported.</p>
        <h3>Completing challenges</h3>
        <ol>
            <li>Read the challenge instructions carefully.</li>
            <li>Start the challenge and watch the timer if enabled.</li>
            <li>Write a query that produces the required output.</li>
            <li>Submit your answer and check the evaluation result.</li>
        </ol>
        <p>Challenges track your progress and attempts. Completion is recorded once per challenge.</p>
        <h3>Submitting projects</h3>
        <ol>
            <li>Open the project and review the instructions and deadline.</li>
            <li>Use the checklist to track completed milestones.</li>
            <li>Submit your project notes and attachment according to instructions.</li>
            <li>Check your score and teacher feedback after review.</li>
        </ol>
        <p>The checklist is for self-tracking progress, separate from your teacher's grade.</p>
        <h3>Viewing progress</h3>
        <p>The Progress page summarizes your learning activities. Materials, challenges, tests, and project steps count toward overall progress. Running queries in SQL Lab does not directly increase progress.</p>
    </section>

    <section id="zona-santai" class="guide-section">
        <h2>6. Fun Zone</h2>
        <ul>
            <li><strong>Discussion Forum:</strong> create topics, post replies, and mark helpful replies as solutions.</li>
            <li><strong>Project Showcase:</strong> explore and share database projects in the gallery.</li>
            <li><strong>Guess Query Output and Query Detective:</strong> practice reading and debugging SQL queries in game format.</li>
            <li><strong>SQL Shopkeeper:</strong> practice SQL queries inside an interactive store simulation.</li>
            <li><strong>Database Fun Facts:</strong> read bite-sized facts about databases in the real world.</li>
        </ul>
        <p>Follow school guidelines when posting discussions or showcase projects. Never share personal information or sensitive data.</p>
    </section>

    <section id="bantuan" class="guide-section">
        <h2>7. FAQ and troubleshooting</h2>
        <h3>Unable to sign in</h3>
        <p>Verify that your email matches the one registered by your school and that your account is active. If using Google sign-in, select the account configured by your school.</p>
        <h3>Material or file cannot be opened</h3>
        <p>Make sure you are signed in and have access to that class or content. Try refreshing the page or contacting your teacher/admin.</p>
        <h3>Query rejected in SQL Lab</h3>
        <p>Ensure your query uses only a single SELECT statement, valid sample tables, and SQLite syntax. SQL Lab does not run data-modification statements.</p>
        <h3>Class or task data is missing</h3>
        <p>Ask an administrator to check teacher assignments, class membership, academic year, and content active status.</p>
    </section>

    <section class="guide-section">
        <h2>8. Notes for schools</h2>
        <ul>
            <li>Use officially registered accounts. Sample emails in the starter package are not production logins.</li>
            <li>Configure the database and school environment before live deployment.</li>
            <li>Deactivate unused content rather than deleting it to preserve learning history.</li>
            <li>Back up the database and private files regularly.</li>
        </ul>
    </section>
</div>

<style>
.guide-page { max-width: 920px; margin-inline: auto; }
.guide-intro { font-size: 1.05rem; color: #64748b; }
.guide-index { display: flex; flex-wrap: wrap; gap: .55rem; margin: 1.5rem 0 2rem; }
.guide-index a { display: inline-block; padding: .4rem .7rem; border: 1px solid #dbe3ee; border-radius: 999px; color: #334155; text-decoration: none; font-size: .88rem; }
.guide-index a:hover { background: #f1f5f9; }
.guide-section { padding-top: 1.25rem; margin-top: 1.25rem; border-top: 1px solid #e2e8f0; scroll-margin-top: 1rem; }
.guide-section h2 { margin-bottom: .75rem; }
.guide-section h3 { margin-top: 1.15rem; font-size: 1.05rem; }
.guide-section li { margin-bottom: .4rem; }
@media print { .guide-index { display: none; } .guide-page { max-width: none; box-shadow: none; } }
</style>
@endsection
