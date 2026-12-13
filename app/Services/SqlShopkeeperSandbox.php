<?php

namespace App\Services;

use Symfony\Component\Process\Process;

class SqlShopkeeperSandbox
{
    public function __construct(private readonly SqlShopkeeperGame $game) {}

    public function run(string $query, array $state): array
    {
        if (strlen($query) > 4000) {
            throw new \InvalidArgumentException('Query may not exceed 4,000 characters.');
        }

        $process = new Process([
            config('dblab.sandbox_php_binary', PHP_BINARY),
            '-d', 'memory_limit=48M',
            base_path('scripts/sql-shopkeeper-sandbox.php'),
        ]);
        $process->setInput(json_encode(['query' => $query, 'tables' => $this->game->tables($state)]));
        $process->setTimeout(3);
        try {
            $process->run();
        } catch (\Throwable) {
            throw new \InvalidArgumentException('Query took too long. Simplify your query.');
        }

        $result = json_decode($process->getOutput(), true);
        if (! $process->isSuccessful() || ! is_array($result)) {
            throw new \InvalidArgumentException('Store sandbox is unavailable. Check the SQLite3 PHP extension.');
        }
        if (isset($result['error'])) {
            throw new \InvalidArgumentException($result['error']);
        }

        return $result;
    }
}
