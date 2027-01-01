<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleOAuthConnection extends Model
{
    protected $table = 'google_oauth_connections';

    protected $fillable = ['provider', 'access_token', 'refresh_token', 'expires_at', 'scopes', 'connected_by'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'expires_at' => 'immutable_datetime',
            'scopes' => 'array',
        ];
    }
}
