<?php

namespace App\Services;

use App\Models\Challenge;
use App\Models\ChallengeSubmission;
use App\Models\LearningTest;
use App\Models\Material;
use App\Models\MaterialProgress;
use App\Models\Project;
use App\Models\ProjectStep;
use App\Models\StudentProjectStep;
use App\Models\TestResult;
use App\Models\User;
use Illuminate\Support\Collection;

class Progress
{
    /**
     * Hitung progres untuk satu siswa.
     */
    public function forStudent(User $u): array
    {
        $batch = $this->forStudents(collect([$u]));

        return $batch[$u->id] ?? $this->emptyProgress();
    }

    /**
     * Hitung progres untuk banyak siswa sekaligus secara batch (mencegah N+1 query).
     *
     * @param  Collection<int, User>  $students
     * @return array<int, array> [student_id => progressData]
     */
    public function forStudents(Collection $students): array
    {
        if ($students->isEmpty()) {
            return [];
        }

        $studentIds = $students->pluck('id')->filter()->unique()->values()->all();
        $classIds = $students->pluck('class_id')->filter()->unique()->values()->all();

        if (empty($classIds)) {
            $results = [];
            foreach ($studentIds as $sId) {
                $results[$sId] = $this->emptyProgress();
            }
            return $results;
        }

        // 1. Ambil semua referensi data untuk classIds yang terkait dalam 4 query saja
        $materials = Material::whereIn('class_id', $classIds)
            ->where('status', 'aktif')
            ->orderBy('week')
            ->orderBy('sort_order')
            ->get();
        $materialIds = $materials->pluck('id')->all();

        $tests = LearningTest::whereIn('class_id', $classIds)
            ->where('status', 'aktif')
            ->get();
        $testIds = $tests->pluck('id')->all();

        $challenges = Challenge::whereIn('class_id', $classIds)
            ->where('status', 'aktif')
            ->get();
        $challengeIds = $challenges->pluck('id')->all();

        $projects = Project::whereIn('class_id', $classIds)
            ->where('status', 'aktif')
            ->get();
        $projectIds = $projects->pluck('id')->all();

        $steps = ! empty($projectIds)
            ? ProjectStep::whereIn('project_id', $projectIds)->get()
            : collect();
        $stepIds = $steps->pluck('id')->all();

        // 2. Ambil semua data pengerjaan/submission siswa dalam 6 query batch
        $materialProgressAll = ! empty($materialIds)
            ? MaterialProgress::whereIn('student_id', $studentIds)
                ->whereIn('material_id', $materialIds)
                ->get()
            : collect();

        $challengeSubmissionsAll = ! empty($challengeIds)
            ? ChallengeSubmission::whereIn('student_id', $studentIds)
                ->whereIn('challenge_id', $challengeIds)
                ->get()
            : collect();

        $studentStepsAll = ! empty($stepIds)
            ? StudentProjectStep::whereIn('student_id', $studentIds)
                ->whereIn('project_step_id', $stepIds)
                ->get()
            : collect();

        $testResultsAll = ! empty($testIds)
            ? TestResult::whereIn('student_id', $studentIds)
                ->whereIn('test_id', $testIds)
                ->whereNotNull('submitted_at')
                ->get()
            : collect();

        // 3. Pre-grouping data in memory berdasarkan student_id dan class_id
        $materialsByClass = $materials->groupBy('class_id');
        $testsByClass = $tests->groupBy('class_id');
        $challengesByClass = $challenges->groupBy('class_id');
        $stepsByClass = $steps->groupBy(function ($step) use ($projects) {
            return $projects->firstWhere('id', $step->project_id)?->class_id;
        });

        $matProgByStudent = $materialProgressAll->groupBy('student_id');
        $chalSubByStudent = $challengeSubmissionsAll->groupBy('student_id');
        $stepsByStudent = $studentStepsAll->groupBy('student_id');
        $testResByStudent = $testResultsAll->groupBy('student_id');

        $results = [];

        foreach ($students as $student) {
            $sId = $student->id;
            $cId = $student->class_id;

            $sMaterials = $cId && isset($materialsByClass[$cId]) ? $materialsByClass[$cId] : collect();
            $sTests = $cId && isset($testsByClass[$cId]) ? $testsByClass[$cId] : collect();
            $sChallenges = $cId && isset($challengesByClass[$cId]) ? $challengesByClass[$cId] : collect();
            $sSteps = $cId && isset($stepsByClass[$cId]) ? $stepsByClass[$cId] : collect();

            $sMatProg = $matProgByStudent->get($sId, collect());
            $sChalSub = $chalSubByStudent->get($sId, collect());
            $sStepProg = $stepsByStudent->get($sId, collect());
            $sTestRes = $testResByStudent->get($sId, collect());

            // Hitung Done per komponen
            $matDoneCount = $sMatProg->pluck('material_id')->unique()->count();
            $chalDoneSubmissions = $sChalSub->where('status', 'selesai');
            $chalDoneCount = $chalDoneSubmissions->pluck('challenge_id')->unique()->count();
            $stepDoneCount = $sStepProg->pluck('project_step_id')->unique()->count();

            $counts = [
                'Materi' => [$sMaterials->count(), $matDoneCount],
                'Challenge' => [$sChallenges->count(), $chalDoneCount],
                'Project' => [$sSteps->count(), $stepDoneCount],
            ];

            // Pre-test dan Post-test
            foreach (['pretest' => 'Pre-test', 'posttest' => 'Post-test'] as $type => $label) {
                $typeTestIds = $sTests->where('type', $type)->pluck('id')->all();
                $typeDoneCount = $sTestRes->whereIn('test_id', $typeTestIds)->pluck('test_id')->unique()->count();
                $counts[$label] = [count($typeTestIds), $typeDoneCount];
            }

            $total = array_sum(array_column($counts, 0));
            $done = array_sum(array_column($counts, 1));

            $parts = [];
            foreach ($counts as $k => [$n, $d]) {
                $parts[$k] = [
                    'total' => $n,
                    'done' => $d,
                    'percent' => $n ? round(100 * $d / $n) : 0,
                ];
            }

            // Test scores
            $preScore = null;
            $postScore = null;
            $preTestIds = $sTests->where('type', 'pretest')->pluck('id')->all();
            $postTestIds = $sTests->where('type', 'posttest')->pluck('id')->all();

            $preResults = $sTestRes->whereIn('test_id', $preTestIds);
            if ($preResults->isNotEmpty()) {
                $preScore = round((float) $preResults->avg('score'), 2);
            }

            $postResults = $sTestRes->whereIn('test_id', $postTestIds);
            if ($postResults->isNotEmpty()) {
                $postScore = round((float) $postResults->avg('score'), 2);
            }

            // Penguasaan per topik
            $completedMatIds = $sMatProg->pluck('material_id')->flip();
            $completedChalIds = $chalDoneSubmissions->pluck('challenge_id')->flip();

            $topics = $sMaterials->map(function ($m) use ($completedMatIds, $sChallenges, $completedChalIds) {
                $topicChallenges = $sChallenges->where('material_id', $m->id);
                $totalTopic = 1 + $topicChallenges->count();

                $doneTopic = isset($completedMatIds[$m->id]) ? 1 : 0;
                foreach ($topicChallenges as $tc) {
                    if (isset($completedChalIds[$tc->id])) {
                        $doneTopic++;
                    }
                }

                return [
                    'title' => $m->title,
                    'percent' => round(100 * $doneTopic / $totalTopic),
                ];
            });

            // whereBadge
            $week6MaterialIds = $sMaterials->where('week', 6)->pluck('id')->all();
            $week6ChallengeIds = ! empty($week6MaterialIds)
                ? $sChallenges->whereIn('material_id', $week6MaterialIds)->pluck('id')->all()
                : [];
            $whereBadge = false;
            foreach ($week6ChallengeIds as $wchId) {
                if (isset($completedChalIds[$wchId])) {
                    $whereBadge = true;
                    break;
                }
            }

            $results[$sId] = [
                'whereBadge' => $whereBadge,
                'percent' => $total ? round(100 * $done / $total) : 0,
                'parts' => $parts,
                'topics' => $topics,
                'pre' => $preScore,
                'post' => $postScore,
            ];
        }

        return $results;
    }

    /**
     * Default struktur data kosong jika siswa belum memiliki kelas atau data tidak ditemukan.
     */
    private function emptyProgress(): array
    {
        return [
            'whereBadge' => false,
            'percent' => 0,
            'parts' => [
                'Materi' => ['total' => 0, 'done' => 0, 'percent' => 0],
                'Challenge' => ['total' => 0, 'done' => 0, 'percent' => 0],
                'Project' => ['total' => 0, 'done' => 0, 'percent' => 0],
                'Pre-test' => ['total' => 0, 'done' => 0, 'percent' => 0],
                'Post-test' => ['total' => 0, 'done' => 0, 'percent' => 0],
            ],
            'topics' => collect(),
            'pre' => null,
            'post' => null,
        ];
    }
}
