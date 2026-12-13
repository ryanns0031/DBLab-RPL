<?php

namespace App\Http\Controllers;

use App\Services\SqlSandbox;
use App\Models\ProjectShowcase;
use App\Models\SqlShopkeeperProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LeisureController extends Controller
{
    private const ACTIVITIES = [
        'tebak-query' => ['title' => 'Guess Query Output', 'description' => 'Test your logic by predicting the output of SQL queries.', 'action' => 'Play', 'icon' => 'query', 'theme' => 'blue'],
        'query-detective' => ['title' => 'Query Detective', 'description' => 'Spot mistakes in SQL queries and fix them to return the right data.', 'action' => 'Play', 'icon' => 'detective', 'theme' => 'purple'],
        'database-fun-facts' => ['title' => 'Database Fun Facts', 'description' => 'Explore fascinating facts about databases and technology in the real world.', 'action' => 'Explore', 'icon' => 'facts', 'theme' => 'teal'],
        'database-escape-room' => ['title' => 'Database Escape Room', 'description' => 'Solve SQL puzzles to unlock the exit from the server room.', 'action' => 'Play', 'icon' => 'escape', 'theme' => 'blue'],
        'ruang-diskusi' => ['title' => 'Discussion Forum', 'description' => 'Ask questions, share SQL solutions, and discuss with classmates.', 'action' => 'Open Forum', 'icon' => 'discussion', 'theme' => 'indigo'],
        'pameran-karya' => ['title' => 'Project Showcase', 'description' => 'Explore and draw inspiration from peer database projects.', 'action' => 'Explore', 'icon' => 'gallery', 'theme' => 'violet'],
        'mini-games-sql' => ['title' => 'SQL Mini Games', 'description' => 'Play fun games to sharpen your SQL skills.', 'action' => 'Play', 'icon' => 'game', 'theme' => 'blue'],
    ];

    public function index()
    {
        return view('student.leisure.index', [
            'activities' => array_diff_key(self::ACTIVITIES, ['database-escape-room' => true]),
            'publishedShowcaseCount' => ProjectShowcase::approved()->count(),
        ]);
    }

    public function show(string $activity)
    {
        if ($activity === 'ruang-diskusi') {
            return redirect()->route('siswa.fun-zone.discussions');
        }
        if ($activity === 'pameran-karya') {
            return redirect()->route('siswa.fun-zone.showcase');
        }

        abort_unless(isset(self::ACTIVITIES[$activity]), 404);

        $details = match ($activity) {
            'tebak-query' => [
                'query' => "SELECT nama FROM siswa\nWHERE kelas = 'XI RPL 1' AND nilai > 85;",
                'question' => 'Which student name(s) does this query return?',
                'options' => ['a' => 'Andi and Rina', 'b' => 'Rina', 'c' => 'Rina and Dewi'],
            ],
            'query-detective' => [
                'query' => 'SELECT nama FROM pelanggan WHERE kota = Surabaya;',
                'question' => 'What is the right fix so the query finds customers from Surabaya?',
                'options' => ['a' => "WHERE kota = 'Surabaya'", 'b' => 'WHERE kota = Bandung', 'c' => 'WHERE kota LIKE Surabaya'],
            ],
            'database-fun-facts' => ['facts' => [
                ['title' => 'Music and playlists', 'body' => 'Music streaming services link users, songs, albums, and playlists. These relationships help apps organize collections and recommendations.'],
                ['title' => 'Online stores', 'body' => 'Catalogs, stock, orders, payments, and shipping are stored as connected data. Indexes keep product searches fast.'],
                ['title' => 'Online games', 'body' => 'Player profiles, inventories, and progress are stored persistently so players can continue right where they left off.'],
                ['title' => 'Schools', 'body' => 'Classes, students, subjects, and grades can be connected so reports remain consistent and easy to trace.'],
            ]],
            'database-escape-room' => [
                'mission' => 'The server room terminal is locked. Find the names of customers from Surabaya to unlock the door.',
                'query' => "SELECT nama FROM pelanggan WHERE kota = 'Surabaya';",
                'hint' => 'Use the pelanggan table. The kota column stores city names; wrap text values in single quotes.',
            ],
            'pameran-karya' => [],
            'mini-games-sql' => ['games' => ['sql-shopkeeper']],
            default => [],
        };

        $shopkeeperProgress = $activity === 'mini-games-sql' && Schema::hasTable('sql_shopkeeper_progress')
            ? SqlShopkeeperProgress::where('student_id', auth()->id())->first()
            : null;

        return view('student.leisure.activity', [
            'slug' => $activity,
            'activity' => self::ACTIVITIES[$activity],
            'details' => $details,
            'shopkeeperProgress' => $shopkeeperProgress,
        ]);
    }

    public function submit(Request $request, string $activity, SqlSandbox $sandbox)
    {
        abort_unless(isset(self::ACTIVITIES[$activity]), 404);

        if ($activity === 'tebak-query' || $activity === 'query-detective') {
            abort(404);
        }
        abort_unless($activity === 'database-escape-room', 404);
        $query = $request->validate(['query' => 'required|string|max:4000'])['query'];

        try {
            $result = $sandbox->run($query);
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('feedback', $e->getMessage());
        }

        $expected = [['nama' => 'Nina'], ['nama' => 'Dimas']];
        if ($sandbox->equivalent($result['rows'], $expected)) {
            return back()->with('success', 'Door unlocked! You found Nina and Dimas from Surabaya.');
        }

        return back()->withInput()->with('feedback', 'Query ran, but the output does not match yet. Check the city condition and selected column.');
    }
}
