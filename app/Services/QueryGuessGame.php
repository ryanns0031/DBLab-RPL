<?php

namespace App\Services;

class QueryGuessGame
{
    public const POINTS_PER_ANSWER = 10;

    public function questions(): array
    {
        $students = [
            ['id' => 1, 'nama' => 'Andi', 'kelas' => 'X RPL', 'nilai' => 85],
            ['id' => 2, 'nama' => 'Budi', 'kelas' => 'X RPL', 'nilai' => 90],
            ['id' => 3, 'nama' => 'Citra', 'kelas' => 'X MM', 'nilai' => 78],
            ['id' => 4, 'nama' => 'Dimas', 'kelas' => 'X RPL', 'nilai' => 88],
            ['id' => 5, 'nama' => 'Eka', 'kelas' => 'X MM', 'nilai' => 92],
        ];

        return [
            'strict-where' => $this->makeQuestion('WHERE and >', 'Easy', $students, ['id', 'nama', 'kelas', 'nilai'], "SELECT nama, nilai\nFROM siswa\nWHERE kelas = 'X RPL'\n  AND nilai > 85;", 'What is the output of the query above?', [
                'A' => [['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Dimas', 'nilai' => 88]],
                'B' => [['nama' => 'Andi', 'nilai' => 85], ['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Dimas', 'nilai' => 88]],
                'C' => [['nama' => 'Eka', 'nilai' => 92]],
                'D' => [['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Eka', 'nilai' => 92]],
            ], 'A', 'WHERE kelas limits rows to X RPL. The > operator excludes Andi because his score is exactly 85.', ['The selected columns are nama and nilai.', 'Check the class (kelas) of each row.', 'The score must be strictly greater than 85, not equal to 85.']),
            'less-than' => $this->makeQuestion('WHERE and <', 'Easy', $students, ['id', 'nama', 'kelas', 'nilai'], "SELECT nama\nFROM siswa\nWHERE nilai < 85;", 'Which student name appears?', [
                'A' => [['nama' => 'Andi'], ['nama' => 'Citra']],
                'B' => [['nama' => 'Budi'], ['nama' => 'Dimas']],
                'C' => [['nama' => 'Citra']],
                'D' => [['nama' => 'Citra'], ['nama' => 'Eka']],
            ], 'C', 'The < operator requires nilai to be less than 85. Only Citra satisfies this condition.', ['Look for scores smaller than 85.', 'A score of 85 is excluded because the operator is <.', 'Compare Citra\'s score against the other students.']),
            'and-where' => $this->makeQuestion('AND', 'Easy', $students, ['id', 'nama', 'kelas', 'nilai'], "SELECT nama, nilai\nFROM siswa\nWHERE kelas = 'X RPL'\n  AND nilai >= 85;", 'Which rows satisfy both conditions?', [
                'A' => [['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Dimas', 'nilai' => 88]],
                'B' => [['nama' => 'Andi', 'nilai' => 85], ['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Dimas', 'nilai' => 88]],
                'C' => [['nama' => 'Andi', 'nilai' => 85], ['nama' => 'Citra', 'nilai' => 78], ['nama' => 'Dimas', 'nilai' => 88]],
                'D' => [['nama' => 'Andi', 'nilai' => 85], ['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Dimas', 'nilai' => 88], ['nama' => 'Eka', 'nilai' => 92]],
            ], 'B', 'AND requires both kelas = X RPL and nilai >= 85 to be true. 85 is included because of >=.', ['AND means both conditions must be met.', 'Filter for class X RPL first.', '>= 85 includes scores equal to 85.']),
            'or-where' => $this->makeQuestion('OR', 'Medium', $students, ['id', 'nama', 'kelas', 'nilai'], "SELECT nama, nilai\nFROM siswa\nWHERE kelas = 'X MM'\n   OR nilai >= 90\nORDER BY nama;", 'Which rows satisfy at least one condition?', [
                'A' => [['nama' => 'Citra', 'nilai' => 78], ['nama' => 'Eka', 'nilai' => 92]],
                'B' => [['nama' => 'Andi', 'nilai' => 85], ['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Eka', 'nilai' => 92]],
                'C' => [['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Citra', 'nilai' => 78]],
                'D' => [['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Citra', 'nilai' => 78], ['nama' => 'Eka', 'nilai' => 92]],
            ], 'D', 'OR matches rows in X MM or with a score of at least 90. Budi matches the score condition, while Citra and Eka match the class condition.', ['OR only requires one condition to be true.', 'All X MM students are included.', 'Include students from other classes whose score is at least 90.']),
            'order-limit' => $this->makeQuestion('ORDER BY and LIMIT', 'Medium', $students, ['id', 'nama', 'kelas', 'nilai'], "SELECT nama, nilai\nFROM siswa\nORDER BY nilai DESC\nLIMIT 3;", 'In what order do the top three scores appear?', [
                'A' => [['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Eka', 'nilai' => 92], ['nama' => 'Dimas', 'nilai' => 88]],
                'B' => [['nama' => 'Andi', 'nilai' => 85], ['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Dimas', 'nilai' => 88]],
                'C' => [['nama' => 'Eka', 'nilai' => 92], ['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Dimas', 'nilai' => 88]],
                'D' => [['nama' => 'Eka', 'nilai' => 92], ['nama' => 'Dimas', 'nilai' => 88], ['nama' => 'Budi', 'nilai' => 90]],
            ], 'C', 'DESC sorts from highest to lowest score. LIMIT 3 returns the top three rows after sorting.', ['DESC means descending order.', 'Sort scores from largest to smallest.', 'Take the first three rows after sorting.']),
            'count-filter' => $this->makeQuestion('COUNT and WHERE', 'Easy', $students, ['id', 'nama', 'kelas', 'nilai'], "SELECT COUNT(*) AS jumlah\nFROM siswa\nWHERE kelas = 'X RPL';", 'How many students are in class X RPL?', [
                'A' => [['jumlah' => 3]],
                'B' => [['jumlah' => 2]],
                'C' => [['jumlah' => 4]],
                'D' => [['jumlah' => 5]],
            ], 'A', 'COUNT(*) counts the rows matching WHERE. There are three students in X RPL.', ['COUNT(*) counts matching rows.', 'Exclude students from X MM.', 'Count Andi, Budi, and Dimas.']),
            'average' => $this->makeQuestion('AVG and ROUND', 'Medium', $students, ['id', 'nama', 'kelas', 'nilai'], "SELECT ROUND(AVG(nilai), 2) AS rata_rata\nFROM siswa\nWHERE kelas = 'X RPL';", 'What is the average score of class X RPL rounded to two decimal places?', [
                'A' => [['rata_rata' => 88]],
                'B' => [['rata_rata' => 86.5]],
                'C' => [['rata_rata' => 87]],
                'D' => [['rata_rata' => 87.67]],
            ], 'D', 'AVG computes (85 + 90 + 88) / 3 = 87.666…. ROUND to two decimal places produces 87.67.', ['AVG calculates the mean score.', 'Use only the three rows from class X RPL.', 'Round the result to two decimal places.']),
            'group-count' => $this->makeQuestion('GROUP BY and COUNT', 'Medium', $students, ['id', 'nama', 'kelas', 'nilai'], "SELECT kelas, COUNT(*) AS jumlah\nFROM siswa\nGROUP BY kelas\nORDER BY kelas;", 'How many students are in each class?', [
                'A' => [['kelas' => 'X MM', 'jumlah' => 3], ['kelas' => 'X RPL', 'jumlah' => 2]],
                'B' => [['kelas' => 'X MM', 'jumlah' => 2], ['kelas' => 'X RPL', 'jumlah' => 3]],
                'C' => [['kelas' => 'X RPL', 'jumlah' => 3]],
                'D' => [['kelas' => 'X MM', 'jumlah' => 2], ['kelas' => 'X RPL', 'jumlah' => 2]],
            ], 'B', 'GROUP BY forms one group per class. X MM has two students and X RPL has three students.', ['GROUP BY creates one group for each class value.', 'COUNT(*) counts rows per group.', 'Make sure both classes appear in the result.']),
            'sum-join' => $this->makeQuestion('JOIN and SUM', 'Hard', $this->customers(), ['pelanggan' => ['id', 'nama'], 'pesanan' => ['id', 'pelanggan_id', 'total']], "SELECT pelanggan.nama, SUM(pesanan.total) AS total_belanja\nFROM pelanggan\nJOIN pesanan ON pesanan.pelanggan_id = pelanggan.id\nGROUP BY pelanggan.id, pelanggan.nama\nORDER BY pelanggan.nama;", 'What is the total spending for each customer?', [
                'A' => [['nama' => 'Dimas', 'total_belanja' => 200000], ['nama' => 'Nina', 'total_belanja' => 225000]],
                'B' => [['nama' => 'Dimas', 'total_belanja' => 200000], ['nama' => 'Nina', 'total_belanja' => 150000]],
                'C' => [['nama' => 'Nina', 'total_belanja' => 225000]],
                'D' => [['nama' => 'Dimas', 'total_belanja' => 275000], ['nama' => 'Nina', 'total_belanja' => 150000]],
            ], 'A', 'JOIN pairs each order with its customer. SUM adds Nina\'s two orders (150,000 + 75,000) and Dimas\'s one order (200,000).', ['JOIN uses pelanggan_id to match rows.', 'SUM totals the orders inside each group.', 'Nina has two orders; Dimas has one.']),
            'join-filter-order' => $this->makeQuestion('JOIN, WHERE, and ORDER BY', 'Hard', $this->customers(), ['pelanggan' => ['id', 'nama'], 'pesanan' => ['id', 'pelanggan_id', 'total']], "SELECT pelanggan.nama, pesanan.total\nFROM pelanggan\nJOIN pesanan ON pesanan.pelanggan_id = pelanggan.id\nWHERE pesanan.total >= 150000\nORDER BY pesanan.total DESC;", 'Which orders are at least 150,000, sorted from largest to smallest?', [
                'A' => [['nama' => 'Nina', 'total' => 150000], ['nama' => 'Dimas', 'total' => 200000]],
                'B' => [['nama' => 'Nina', 'total' => 150000], ['nama' => 'Nina', 'total' => 75000]],
                'C' => [['nama' => 'Dimas', 'total' => 200000], ['nama' => 'Nina', 'total' => 150000]],
                'D' => [['nama' => 'Dimas', 'total' => 200000], ['nama' => 'Nina', 'total' => 150000], ['nama' => 'Nina', 'total' => 75000]],
            ], 'C', 'WHERE filters out Nina\'s 75,000 order. JOIN displays customer names and ORDER BY DESC places Dimas (200,000) before Nina (150,000).', ['JOIN links orders to customer names.', '>= 150000 excludes the 75,000 order.', 'DESC places 200,000 before 150,000.']),
        ];
    }

    public function question(string $id): ?array
    {
        return $this->questions()[$id] ?? null;
    }

    private function makeQuestion(string $topic, string $difficulty, array $dataset, array $columns, string $query, string $prompt, array $options, string $answer, string $explanation, array $hints): array
    {
        return compact('topic', 'difficulty', 'dataset', 'columns', 'query', 'prompt', 'options', 'answer', 'explanation', 'hints');
    }

    private function customers(): array
    {
        return [
            'pelanggan' => [
                ['id' => 1, 'nama' => 'Nina'],
                ['id' => 2, 'nama' => 'Dimas'],
            ],
            'pesanan' => [
                ['id' => 1, 'pelanggan_id' => 1, 'total' => 150000],
                ['id' => 2, 'pelanggan_id' => 2, 'total' => 200000],
                ['id' => 3, 'pelanggan_id' => 1, 'total' => 75000],
            ],
        ];
    }
}
