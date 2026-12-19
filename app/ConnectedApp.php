<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;

/**
 * An app the writer let into their diary, and what it may do there. Without this record an app's
 * token is refused, so deleting it is enough to shut the app out.
 *
 * @property int         $user_id
 * @property string      $client_id
 * @property bool        $can_read
 * @property Carbon|null $last_used_at
 * @property Carbon      $created_at
 * @property Client|null $client
 */
#[Fillable(['client_id', 'can_read', 'last_used_at'])]
final class ConnectedApp extends Model
{
    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function disconnect(): void
    {
        DB::transaction(function (): void {
            $owned = ['user_id' => $this->user_id, 'client_id' => $this->client_id];
            $tokens = Passport::token()->newQuery()->where($owned);

            Passport::refreshToken()->newQuery()
                ->whereIn('access_token_id', (clone $tokens)->select('id'))
                ->update(['revoked' => true]);
            $tokens->update(['revoked' => true]);
            Passport::authCode()->newQuery()->where($owned)->update(['revoked' => true]);

            // Apps remember their registration, so it must outlive this connection (apps:prune).
            Passport::client()->newQuery()->whereKey($this->client_id)->update(['updated_at' => now()]);

            $this->delete();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'can_read' => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }
}
