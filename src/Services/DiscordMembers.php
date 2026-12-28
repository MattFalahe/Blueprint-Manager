<?php

namespace BlueprintManager\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Who a member is on Discord, from the accounts SeAT Connector links. Its
 * table and client are looked for by name, so nothing here needs it installed.
 */
class DiscordMembers
{
    public const CLIENT_CLASS = 'Warlof\\Seat\\Connector\\Drivers\\Discord\\Driver\\DiscordClient';

    /** The client that sends. Tests stand one in. */
    public static string $clientClass = self::CLIENT_CLASS;

    public const MISSING = 'missing';
    public const NO_BOT = 'no_bot';
    public const READY = 'ready';

    private const TABLE = 'seat_connector_users';

    public function installed(): bool
    {
        try {
            return Schema::hasTable(self::TABLE);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Whether SeAT Connector's Discord driver has a bot to send with. */
    public function botReady(): bool
    {
        if (!class_exists(self::$clientClass)) {
            return false;
        }

        try {
            (self::$clientClass)::getInstance();

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array{status: string, linked: int}
     */
    public function state(): array
    {
        if (!$this->installed()) {
            return ['status' => self::MISSING, 'linked' => 0];
        }

        return ['status' => $this->botReady() ? self::READY : self::NO_BOT, 'linked' => $this->linked()];
    }

    /** The Discord id of a SeAT account, or null without a link or when it is switched off. */
    public function idOf(int $userId): ?string
    {
        if ($userId <= 0 || !$this->installed()) {
            return null;
        }

        try {
            $id = trim((string) $this->accounts()->where('users.id', $userId)->value('link.connector_id'));
        } catch (\Throwable $e) {
            Log::warning('[Blueprint Manager] Could not look up a member on Discord: ' . $e->getMessage());

            return null;
        }

        return preg_match('/^\d{15,25}$/', $id) === 1 ? $id : null;
    }

    public function mention(int $userId): ?string
    {
        $id = $this->idOf($userId);

        return $id === null ? null : '<@' . $id . '>';
    }

    private function linked(): int
    {
        try {
            return $this->accounts()->distinct()->count('users.id');
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function accounts()
    {
        return DB::table('users')
            ->join(self::TABLE . ' as link', 'link.user_id', '=', 'users.id')
            ->where('users.active', true)
            ->where('link.connector_type', 'discord');
    }
}
