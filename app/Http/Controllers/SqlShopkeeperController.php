<?php

namespace App\Http\Controllers;

use App\Models\SqlShopkeeperProgress;
use App\Models\SqlShopkeeperQueryHistory;
use App\Services\SqlShopkeeperGame;
use App\Services\SqlShopkeeperSandbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SqlShopkeeperController extends Controller
{
    public function index(SqlShopkeeperGame $game)
    {
        $progress = $this->progress($game);
        $progress->forceFill(['last_played_at' => now()])->save();

        return view('student.leisure.sql-shopkeeper', [
            'gameState' => $progress->game_state,
            'highestLevel' => $progress->highest_level,
            'items' => $game::ITEMS,
            'tables' => $game->tables($progress->game_state),
            'missions' => [
                1 => ['title' => 'Almost Empty Racks', 'concept' => 'SELECT · WHERE · ORDER BY', 'brief' => 'Find products with stock less than five. Use the result to choose two products to restock.', 'hint' => 'Hint 1: compare the stok column against 5. Hint 2: sort with the lowest stock at the top.', 'starter' => "SELECT nama_barang, stok\nFROM barang\nWHERE stok < 5\nORDER BY stok ASC;", 'action' => 'Select an item on the rack and restock 8 units.'],
                2 => ['title' => 'Customer Favorites', 'concept' => 'SUM · GROUP BY · ORDER BY', 'brief' => 'Find the best-selling products from the sales detail history.', 'hint' => 'Sum detail_penjualan.jumlah per product, then sort by highest total first.', 'starter' => "SELECT barang.nama_barang, SUM(detail_penjualan.jumlah) AS total_terjual\nFROM detail_penjualan\nJOIN barang ON barang.id = detail_penjualan.barang_id\nGROUP BY barang.id, barang.nama_barang\nORDER BY total_terjual DESC, barang.nama_barang ASC;", 'action' => 'Run and submit the query to unlock the next report.'],
                3 => ['title' => 'Cashier Report', 'concept' => 'COUNT · SUM', 'brief' => 'Count total transactions and total store revenue. Customers you serve are included in the report.', 'hint' => 'Use COUNT(*) and SUM(total) on the penjualan table. Alias them as jumlah_transaksi and total_pemasukan.', 'starter' => "SELECT COUNT(*) AS jumlah_transaksi,\n       SUM(total) AS total_pemasukan\nFROM penjualan;", 'action' => 'Submit the summary to unlock the supplier list.'],
                4 => ['title' => 'Supplier Contacts', 'concept' => 'JOIN · WHERE · ORDER BY', 'brief' => 'Find products below minimum stock along with their supplier names.', 'hint' => 'Join barang.pemasok_id with pemasok.id, then compare stok against stok_minimum.', 'starter' => "SELECT barang.nama_barang, barang.stok, pemasok.nama_pemasok\nFROM barang\nJOIN pemasok ON pemasok.id = barang.pemasok_id\nWHERE barang.stok < barang.stok_minimum\nORDER BY barang.stok ASC, barang.nama_barang ASC;", 'action' => 'Submit the JOIN result to unlock business decisions.'],
                5 => ['title' => 'Restock Priority', 'concept' => 'JOIN · Expressions · ORDER BY', 'brief' => 'Rank restock priority by the gap between minimum threshold and current stock. Apply the top recommendation to finish the simulation.', 'hint' => 'Create a prioritas column from stok_minimum - stok. Highest priority must appear first.', 'starter' => "SELECT barang.nama_barang, barang.stok, barang.stok_minimum,\n       barang.stok_minimum - barang.stok AS prioritas,\n       pemasok.nama_pemasok\nFROM barang\nJOIN pemasok ON pemasok.id = barang.pemasok_id\nWHERE barang.stok < barang.stok_minimum\nORDER BY prioritas DESC, barang.nama_barang ASC;", 'action' => 'Pick the highest-priority item in the stockroom and order stock.'],
            ],
            'queryUrl' => route('siswa.fun-zone.sql-shopkeeper.query'),
            'actionUrl' => route('siswa.fun-zone.sql-shopkeeper.action'),
            'historyUrl' => route('siswa.fun-zone.sql-shopkeeper.history'),
            'catalogUrl' => route('siswa.leisure.activity', ['activity' => 'mini-games-sql']),
        ]);
    }

    public function query(Request $request, SqlShopkeeperGame $game, SqlShopkeeperSandbox $sandbox): JsonResponse
    {
        $data = $request->validate([
            'query' => 'required|string|max:4000',
            'level' => 'required|integer|min:1|max:5',
            'submit' => 'sometimes|boolean',
        ]);

        return DB::transaction(function () use ($request, $game, $sandbox, $data) {
            $progress = $this->progress($game, true);
            $state = $progress->game_state;
            $level = (int) $data['level'];
            abort_if($level > $progress->highest_level, 403, 'Complete the previous mission first.');
            $started = hrtime(true);
            try {
                $result = $sandbox->run($data['query'], $state);
            } catch (\InvalidArgumentException $error) {
                SqlShopkeeperQueryHistory::create([
                    'student_id' => $request->user()->id,
                    'level' => $level,
                    'mission_title' => $this->missionTitle($level),
                    'query' => $this->safeQueryForHistory($data['query']),
                    'command' => $this->queryCommand($data['query']),
                    'status' => false,
                    'error_message' => mb_substr($error->getMessage(), 0, 2000),
                    'duration_ms' => (int) round((hrtime(true) - $started) / 1_000_000),
                ]);
                return response()->json(['ok' => false, 'message' => $error->getMessage()], 422);
            }

            SqlShopkeeperQueryHistory::create([
                'student_id' => $request->user()->id,
                'level' => $level,
                'mission_title' => $this->missionTitle($level),
                'query' => $this->safeQueryForHistory($data['query']),
                'command' => $this->queryCommand($data['query']),
                'status' => true,
                'duration_ms' => (int) round($result['ms'] ?? ((hrtime(true) - $started) / 1_000_000)),
                'result_summary' => [
                    'row_count' => count($result['rows'] ?? []),
                    'columns' => array_slice($result['columns'] ?? [], 0, 30),
                    'rows' => array_slice($result['rows'] ?? [], 0, 5),
                ],
            ]);

            $state['last_query'] = ['level' => $level, 'query' => $data['query'], 'rows' => $result['rows'], 'columns' => $result['columns']];
            $complete = false;
            $message = 'Query ran successfully. Review the results and use them to make store decisions.';
            if ($request->boolean('submit')) {
                if (! $game->queryCorrect($level, $result, $state)) {
                    $message = $this->feedbackFor($level);
                } else {
                    $state['query_passed'][(string) $level] = true;
                    $message = $level === 1 || $level === 5
                        ? 'Query output matches! Now apply the recommended stock decision to finish the mission.'
                        : 'Query mission complete! Your findings are verified against store data.';
                    if (in_array($level, [2, 3, 4], true)) {
                        $complete = $this->completeMission($progress, $state, $level);
                    }
                }
            }

            $progress->game_state = $state;
            $progress->last_played_at = now();
            $progress->save();

            return response()->json([
                'ok' => true,
                'columns' => $result['columns'],
                'rows' => $result['rows'],
                'elapsed' => $result['ms'] ?? 0,
                'message' => $message,
                'success' => (bool) $request->boolean('submit') && $game->queryCorrect($level, $result, $state),
                'missionComplete' => $complete,
                'progress' => $this->publicState($progress),
            ]);
        });
    }

    public function history(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:200',
            'command' => 'nullable|in:SELECT,INSERT,UPDATE,DELETE,OTHER',
            'status' => 'nullable|in:success,failed',
            'sort' => 'nullable|in:newest,oldest',
            'page' => 'nullable|integer|min:1',
        ]);
        $query = SqlShopkeeperQueryHistory::query()->where('student_id', $request->user()->id);
        if (! empty($filters['q'])) {
            $query->where('query', 'like', '%'.str_replace(['%', '_'], ['\\%', '\\_'], $filters['q']).'%');
        }
        if (! empty($filters['command'])) $query->where('command', $filters['command']);
        if (! empty($filters['status'])) $query->where('status', $filters['status'] === 'success');
        $query->orderBy('created_at', ($filters['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc')->orderBy('id', 'desc');

        return response()->json($query->paginate(15)->through(fn (SqlShopkeeperQueryHistory $entry) => [
            'id' => $entry->id,
            'created_at' => $entry->created_at?->toIso8601String(),
            'query' => $entry->query,
            'command' => $entry->command,
            'status' => (bool) $entry->status,
            'error_message' => $entry->error_message,
            'duration_ms' => $entry->duration_ms,
            'level' => $entry->level,
            'mission_title' => $entry->mission_title,
            'result_summary' => $entry->result_summary,
        ]));
    }

    private function missionTitle(int $level): string
    {
        return [1 => 'Almost Empty Racks', 2 => 'Customer Favorites', 3 => 'Cashier Report', 4 => 'Supplier Contacts', 5 => 'Restock Priority'][$level] ?? 'Store Mission';
    }

    private function queryCommand(string $query): string
    {
        preg_match('/^\\s*([a-z]+)/i', $query, $match);
        $command = strtoupper($match[1] ?? 'OTHER');
        return in_array($command, ['SELECT', 'INSERT', 'UPDATE', 'DELETE'], true) ? $command : 'OTHER';
    }

    private function safeQueryForHistory(string $query): string
    {
        return preg_replace('/\\b(password|passwd|token|secret|api[_-]?key)\\s*=\\s*\'[^\']*\'/i', '$1 = [REDACTED]', $query) ?? $query;
    }

    public function action(Request $request, SqlShopkeeperGame $game): JsonResponse
    {
        $data = $request->validate([
            'action' => 'required|in:restock,serve_customer',
            'item_id' => 'nullable|integer|min:1|max:5',
        ]);

        return DB::transaction(function () use ($game, $data) {
            $progress = $this->progress($game, true);
            $state = $progress->game_state;
            $message = '';
            $success = false;
            $missionComplete = false;

            if ($data['action'] === 'restock') {
                $itemId = (int) ($data['item_id'] ?? 0);
                abort_unless(isset($game::ITEMS[$itemId]), 422, 'Select an available product.');
                $level = $progress->highest_level;
                abort_unless(in_array($level, [1, 5], true) && ! empty($state['query_passed'][(string) $level]), 422, 'Run and submit the mission query first.');
                abort_if($level === 5 && in_array(5, $state['completed_levels'], true), 422, 'The priority mission is already complete.');

                if ($level === 1) {
                    $stock = (int) $state['inventory'][$itemId];
                    abort_if($stock >= 5, 422, 'This item is not low on stock.');
                    abort_if(in_array($itemId, $state['restocked_items'], true), 422, 'This item has already been restocked for this mission.');
                } else {
                    $priority = $game->expected(5, $state)[0]['nama_barang'] ?? null;
                    abort_unless(($game::ITEMS[$itemId]['nama_barang'] ?? null) === $priority, 422, 'Select the highest-priority item from the query results.');
                }

                $packSize = 8;
                $cost = $game::ITEMS[$itemId]['biaya'] * $packSize;
                abort_if($state['balance'] < $cost, 422, 'Insufficient store balance to order one pack.');
                $state['balance'] -= $cost;
                $state['inventory'][$itemId] += $packSize;
                if ($level === 1) {
                    $state['restocked_items'][] = $itemId;
                    $success = true;
                    $message = $game::ITEMS[$itemId]['nama_barang'].' stock increased by 8. Store balance updated.';
                    if (count($state['restocked_items']) >= 2) {
                        $missionComplete = $this->completeMission($progress, $state, 1);
                        $message = 'Restock mission complete! Two products restocked and Level 2 unlocked.';
                    }
                } else {
                    $missionComplete = $this->completeMission($progress, $state, 5);
                    $success = true;
                    $message = 'Priority order applied. All main store missions completed!';
                }
            } else {
                abort_if($progress->highest_level < 2, 403, 'Complete the restock mission before serving customers.');
                $customer = $state['customer_queue'][0] ?? null;
                abort_if(! $customer, 422, 'Today\'s customer queue is empty.');
                $itemId = $customer['item_id'];
                if (($state['inventory'][$itemId] ?? 0) < $customer['qty']) {
                    $state['reputation'] = max(0, $state['reputation'] - 2);
                    $message = $customer['name'].' could not be served because '.$game::ITEMS[$itemId]['nama_barang'].' is out of stock. Restock that item first.';
                } else {
                    array_shift($state['customer_queue']);
                    $state['inventory'][$itemId] -= $customer['qty'];
                    $state['balance'] += $game::ITEMS[$itemId]['harga'] * $customer['qty'];
                    $customerIds = ['Naya' => 1, 'Bimo' => 2, 'Salsa' => 3, 'Rafi' => 4, 'Tari' => 5];
                    $state['sales'][] = ['customer_id' => $customerIds[$customer['name']] ?? 1, 'items' => [['item_id' => $itemId, 'qty' => $customer['qty']]]];
                    $state['served_count']++;
                    $state['reputation'] = min(100, $state['reputation'] + 2);
                    $success = true;
                    $message = $customer['name'].'\'s order processed. Stock and sales report updated.';
                    if ($state['served_count'] >= 5 && empty($state['rewards']['served_five'])) {
                        $state['rewards']['served_five'] = true;
                        $message .= ' Daily goal reached: 5 customers served.';
                    }
                }
            }

            $progress->game_state = $state;
            $progress->last_played_at = now();
            $progress->save();

            return response()->json([
                'ok' => true,
                'success' => $success,
                'missionComplete' => $missionComplete,
                'message' => $message,
                'progress' => $this->publicState($progress),
            ]);
        });
    }

    private function progress(SqlShopkeeperGame $game, bool $lock = false): SqlShopkeeperProgress
    {
        $query = SqlShopkeeperProgress::query()->where('student_id', auth()->id());
        if ($lock) {
            $query->lockForUpdate();
        }
        $record = $query->first();

        return $record ?: SqlShopkeeperProgress::create([
            'student_id' => auth()->id(),
            'game_state' => $game->initialState(),
            'highest_level' => 1,
            'game_xp' => 0,
        ]);
    }

    private function completeMission(SqlShopkeeperProgress $progress, array &$state, int $level): bool
    {
        if (! in_array($level, $state['completed_levels'], true)) {
            $state['completed_levels'][] = $level;
            if (empty($state['rewards']['level_'.$level])) {
                $state['rewards']['level_'.$level] = true;
            }
        }
        $progress->highest_level = max($progress->highest_level, min(5, $level + 1));

        return true;
    }

    private function feedbackFor(int $level): string
    {
        return match ($level) {
            1 => 'Stock filter is not quite right. Show all products with stock below 5, sorted from lowest stock first.',
            2 => 'Check SUM(jumlah), GROUP BY nama_barang, and sort by total sold descending.',
            3 => 'The summary should include COUNT of transactions and SUM of total revenue with the requested aliases.',
            4 => 'Join barang with pemasok, filter stock below minimum, and sort from lowest stock.',
            5 => 'Compute the gap between minimum and current stock as prioritas and sort by highest priority first.',
        };
    }

    private function publicState(SqlShopkeeperProgress $progress): array
    {
        $game = app(SqlShopkeeperGame::class);
        $state = $progress->game_state;

        return [
            'inventory' => $state['inventory'],
            'balance' => $state['balance'],
            'reputation' => $state['reputation'],
            'servedCount' => $state['served_count'],
            'waiting' => $state['customer_queue'][0] ?? null,
            'queueCount' => count($state['customer_queue']),
            'highestLevel' => $progress->highest_level,
            'completedLevels' => $state['completed_levels'],
            'restockedItems' => $state['restocked_items'],
            'queryPassed' => $state['query_passed'],
            'tables' => $game->tables($state),
        ];
    }
}
