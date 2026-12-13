<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SqlShopkeeperQueryHistory extends Model
{
    protected $table = 'sql_shopkeeper_query_histories';

    protected $fillable = [
        'student_id', 'level', 'mission_title', 'query', 'command', 'status',
        'error_message', 'duration_ms', 'result_summary',
    ];

    protected function casts(): array
    {
        return ['result_summary' => 'array'];
    }
}
