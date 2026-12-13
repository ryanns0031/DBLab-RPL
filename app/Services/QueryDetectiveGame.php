<?php

namespace App\Services;

class QueryDetectiveGame
{
    public const POINTS_PER_CASE = 10;

    public function cases(): array
    {
        $students = [
            ['id' => 1, 'nama' => 'Andi', 'kelas' => 'X RPL', 'nilai' => 85],
            ['id' => 2, 'nama' => 'Budi', 'kelas' => 'X RPL', 'nilai' => 90],
            ['id' => 3, 'nama' => 'Citra', 'kelas' => 'X MM', 'nilai' => 78],
            ['id' => 4, 'nama' => 'Dimas', 'kelas' => 'X RPL', 'nilai' => 88],
            ['id' => 5, 'nama' => 'Eka', 'kelas' => 'X MM', 'nilai' => 92],
        ];
        $orders = [
            'pelanggan' => [['id' => 1, 'nama' => 'Nina'], ['id' => 2, 'nama' => 'Dimas']],
            'pesanan' => [['id' => 1, 'pelanggan_id' => 1, 'total' => 150000], ['id' => 2, 'pelanggan_id' => 2, 'total' => 200000], ['id' => 3, 'pelanggan_id' => 1, 'total' => 75000]],
        ];

        $cases = [
            'syntax-keywords' => $this->makeCase('Syntax and sorting', 'Top-Performing Students', 'The student council wants to display the names and scores of X RPL students with scores above 85, sorted from highest to lowest.', 'Easy', 'SQL Syntax', ['siswa' => $students], "SELECT nama, nilai\nFROM siswa\nWHRRE kelas = 'X RPL'\nAND nilai > 85\nORDERBY nilai DESC;", ['WHRRE', 'ORDERBY'], "SELECT nama, nilai\nFROM siswa\nWHERE kelas = 'X RPL'\n  AND nilai > 85\nORDER BY nilai DESC;", 'WHRRE should be WHERE. ORDERBY must be written as two keywords: ORDER BY.', [['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Dimas', 'nilai' => 88]], ['SELECT and FROM are already correct.', 'Check the keyword used to filter rows.', 'The sorting keyword consists of two words.', 'Make sure each SQL clause is separated by spaces.']),
            'comparison-operator' => $this->makeCase('Comparison operators', 'Scores Above Threshold', 'The teacher only wants to see students with scores strictly above 85. A score equal to 85 should not be included.', 'Easy', 'WHERE and operators', ['siswa' => $students], "SELECT nama, nilai\nFROM siswa\nWHERE nilai >= 85;", ['>='], "SELECT nama, nilai\nFROM siswa\nWHERE nilai > 85;", 'The >= operator includes 85. Since the requirement asks for scores strictly above 85, use >.', [['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Dimas', 'nilai' => 88], ['nama' => 'Eka', 'nilai' => 92]], ['Pay attention to the phrase "above 85".', '>= includes values equal to the threshold.', 'Choose the operator that excludes 85.']),
            'column-name' => $this->makeCase('Column names', 'Student Name List', 'Display the names of all students in class X RPL. The query must use the actual column name in the table.', 'Easy', 'SELECT and columns', ['siswa' => $students], "SELECT nam\nFROM siswa\nWHERE kelas = 'X RPL';", ['nam'], "SELECT nama\nFROM siswa\nWHERE kelas = 'X RPL';", 'The column in the table is named nama. nam is not a valid column.', [['nama' => 'Andi'], ['nama' => 'Budi'], ['nama' => 'Dimas']], ['Check the column names in the table.', 'SELECT specifies which columns to display.', 'Check the spelling of the column name.']),
            'where-value' => $this->makeCase('WHERE condition', 'Class X RPL Students', 'The homeroom teacher wants to see only students who belong to X RPL.', 'Easy', 'WHERE', ['siswa' => $students], "SELECT nama, kelas\nFROM siswa\nWHERE kelas = 'X MM';", ["'X MM'"], "SELECT nama, kelas\nFROM siswa\nWHERE kelas = 'X RPL';", 'The query compares kelas to X MM. Change the filter value to X RPL.', [['nama' => 'Andi', 'kelas' => 'X RPL'], ['nama' => 'Budi', 'kelas' => 'X RPL'], ['nama' => 'Dimas', 'kelas' => 'X RPL']], ['Check the text on the right side of the equals sign.', 'Make sure the filter value matches the requested class.', 'The dataset contains X RPL and X MM.']),
            'and-or' => $this->makeCase('AND and OR logic', 'High Achievers in X RPL', 'Display X RPL students whose score is above 85. Both conditions must be met.', 'Medium', 'AND and OR', ['siswa' => $students], "SELECT nama, nilai\nFROM siswa\nWHERE kelas = 'X RPL'\n   OR nilai > 85;", ['OR'], "SELECT nama, nilai\nFROM siswa\nWHERE kelas = 'X RPL'\n  AND nilai > 85;", 'OR only requires one condition to match, allowing students from other classes. AND requires both class and score to match.', [['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Dimas', 'nilai' => 88]], ['The task requires both class and score.', 'OR means either condition is enough.', 'Use the operator that requires both conditions to be true.']),
            'sort-order' => $this->makeCase('ORDER BY', 'Score Ranking', 'Sort all students from the highest score to the lowest.', 'Easy', 'ORDER BY', ['siswa' => $students], "SELECT nama, nilai\nFROM siswa\nORDER BY nilai ASC;", ['ASC'], "SELECT nama, nilai\nFROM siswa\nORDER BY nilai DESC;", 'ASC sorts from smallest to largest. For highest score first, use DESC.', [['nama' => 'Eka', 'nilai' => 92], ['nama' => 'Budi', 'nilai' => 90], ['nama' => 'Dimas', 'nilai' => 88], ['nama' => 'Andi', 'nilai' => 85], ['nama' => 'Citra', 'nilai' => 78]], ['ASC means ascending.', 'The highest score should appear on the first row.', 'Descending order uses the keyword DESC.']),
            'group-column' => $this->makeCase('GROUP BY', 'Student Count per Class', 'Count the number of students in each class.', 'Medium', 'GROUP BY and COUNT', ['siswa' => $students], "SELECT kelas, COUNT(*) AS jumlah\nFROM siswa\nGROUP BY nama;", ['nama'], "SELECT kelas, COUNT(*) AS jumlah\nFROM siswa\nGROUP BY kelas;", 'Rows must be grouped by kelas, not by student name (nama).', [['kelas' => 'X MM', 'jumlah' => 2], ['kelas' => 'X RPL', 'jumlah' => 3]], ['COUNT counts rows within each group.', 'One summary row is expected per class.', 'Group by the column requested in the report.']),
            'having-average' => $this->makeCase('Aggregation and HAVING', 'Class Average', 'Display classes with an average score above 85.', 'Hard', 'AVG, GROUP BY, HAVING', ['siswa' => $students], "SELECT kelas, AVG(nilai) AS rata_rata\nFROM siswa\nWHERE AVG(nilai) > 85\nGROUP BY kelas;", ['WHERE'], "SELECT kelas, ROUND(AVG(nilai), 2) AS rata_rata\nFROM siswa\nGROUP BY kelas\nHAVING AVG(nilai) > 85;", 'WHERE filters rows before aggregation. Group-level aggregate conditions must use HAVING after GROUP BY.', [['kelas' => 'X RPL', 'rata_rata' => 87.67]], ['AVG is an aggregate function.', 'WHERE runs before GROUP BY.', 'Filter aggregate values using HAVING after GROUP BY.']),
            'join-key' => $this->makeCase('JOIN relationships', 'Orders and Customers', 'Display each customer\'s name and the total of each order.', 'Hard', 'JOIN and foreign key', $orders, "SELECT pelanggan.nama, pesanan.total\nFROM pelanggan\nJOIN pesanan ON pesanan.id = pelanggan.id\nORDER BY pesanan.id;", ['pesanan.id'], "SELECT pelanggan.nama, pesanan.total\nFROM pelanggan\nJOIN pesanan ON pesanan.pelanggan_id = pelanggan.id\nORDER BY pesanan.id;", 'pesanan.id is the order ID, not the customer reference. Join pesanan.pelanggan_id with pelanggan.id.', [['nama' => 'Nina', 'total' => 150000], ['nama' => 'Dimas', 'total' => 200000], ['nama' => 'Nina', 'total' => 75000]], ['Look for the foreign key column on the pesanan table.', 'JOIN matches the customer ID.', 'Use pesanan.pelanggan_id to link the records.']),
            'sum-orders' => $this->makeCase('SUM and GROUP BY', 'Total Customer Spending', 'Calculate the total of all orders for each customer.', 'Hard', 'SUM, JOIN, GROUP BY', $orders, "SELECT pelanggan.nama, AVG(pesanan.total) AS total_belanja\nFROM pelanggan\nJOIN pesanan ON pesanan.pelanggan_id = pelanggan.id\nGROUP BY pelanggan.id, pelanggan.nama\nORDER BY pelanggan.nama;", ['AVG'], "SELECT pelanggan.nama, SUM(pesanan.total) AS total_belanja\nFROM pelanggan\nJOIN pesanan ON pesanan.pelanggan_id = pelanggan.id\nGROUP BY pelanggan.id, pelanggan.nama\nORDER BY pelanggan.nama;", 'AVG calculates the mean. To sum all customer orders, the right aggregate function is SUM.', [['nama' => 'Dimas', 'total_belanja' => 200000], ['nama' => 'Nina', 'total_belanja' => 225000]], ['Notice the prompt asks for the total of all orders.', 'AVG computes an average.', 'The aggregate function for adding values is SUM.']),
        ];

        return array_map(fn ($case) => $this->tokenize($case), $cases);
    }

    public function case(string $id): ?array
    {
        return $this->cases()[$id] ?? null;
    }

    private function makeCase(string $topic, string $title, string $description, string $difficulty, string $sqlTopic, array $dataset, string $query, array $wrongTokens, string $correctedQuery, string $explanation, array $results, array $hints): array
    {
        $columns = [];
        foreach ($dataset as $table => $rows) {
            $columns[$table] = array_keys($rows[0]);
        }

        return compact('topic', 'title', 'description', 'difficulty', 'sqlTopic', 'dataset', 'columns', 'query', 'wrongTokens', 'correctedQuery', 'explanation', 'results', 'hints');
    }

    private function tokenize(array $case): array
    {
        $correctionMap = ['WHRRE' => 'WHERE', 'ORDERBY' => 'ORDER BY', '>=' => '>', 'nam' => 'nama', "'X MM'" => "'X RPL'", 'OR' => 'AND', 'ASC' => 'DESC', 'nama' => 'kelas', 'WHERE' => 'HAVING', 'pesanan.id' => 'pesanan.pelanggan_id', 'AVG' => 'SUM'];
        $wrongTokens = $case['wrongTokens'];
        $tokens = [];
        $lines = [];
        $index = 0;
        foreach (explode("\n", $case['query']) as $line) {
            preg_match_all("/'[^']*'|[A-Za-z_][A-Za-z0-9_.]*|>=|<=|<>|!=|=|>|<|\\*|\\(|\\)|,|;|\\d+/", $line, $matches, PREG_OFFSET_CAPTURE);
            $lineTokens = [];
            $offset = 0;
            foreach ($matches[0] as [$text, $position]) {
                if ($position > $offset) {
                    $lineTokens[] = ['text' => substr($line, $offset, $position - $offset), 'id' => null];
                }
                $wrongIndex = array_search($text, $wrongTokens, true);
                $isWrong = $wrongIndex !== false;
                if ($isWrong) {
                    unset($wrongTokens[$wrongIndex]);
                }
                $token = ['id' => 'token-'.$index++, 'text' => $text, 'wrong' => $isWrong];
                $tokens[] = $token;
                $lineTokens[] = $token;
                $offset = $position + strlen($text);
            }
            if ($offset < strlen($line)) {
                $lineTokens[] = ['text' => substr($line, $offset), 'id' => null];
            }
            $lines[] = $lineTokens;
        }

        $case['lines'] = $lines;
        $case['tokens'] = $tokens;
        $case['wrongTokenIds'] = array_column(array_filter($tokens, fn ($token) => $token['wrong']), 'id');
        $case['corrections'] = array_map(fn ($wrong) => ['wrong' => $wrong, 'correct' => $correctionMap[$wrong] ?? 'check the corrected query'], $case['wrongTokens']);
        unset($case['wrongTokens']);

        return $case;
    }
}
