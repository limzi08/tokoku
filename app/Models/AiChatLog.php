<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiChatLog extends Model
{
    const UPDATED_AT = null;

protected $fillable = [
    'user_id', 'session_id', 'role', 'message', 'input_tokens', 'output_tokens',
];
}
