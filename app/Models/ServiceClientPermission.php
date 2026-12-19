<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Passport\Client;

class ServiceClientPermission extends Model
{
    protected $table = 'service_client_permissions';

    protected $fillable = [
        'oauth_client_id',
        'permission',
    ];

    /**
     * @return BelongsTo<Client, $this>
     */
    public function oauthClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'oauth_client_id');
    }

    public static function granted(mixed $oauthClientId, string $permission): bool
    {
        return static::query()
            ->where('oauth_client_id', $oauthClientId)
            ->where('permission', $permission)
            ->exists();
    }

    public function getConnectionName(): ?string
    {
        return parent::getConnectionName() ?? config('passport.connection');
    }
}
