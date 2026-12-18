<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserEcomRolePeriod;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class EcomSaleRepHistory
{
    public const ROLE_NAME = 'e_com_user';

    public function tableReady(): bool
    {
        return Schema::hasTable('user_ecom_role_periods');
    }

    /**
     * User IDs that were e-comm during [from, to).
     * Falls back to live e_com_user role if history table is empty / missing.
     *
     * @return int[]
     */
    public function idsActiveDuring(?string $from = null, ?string $to = null): array
    {
        if (!$this->tableReady()) {
            return $this->liveEcomUserIds();
        }

        $query = UserEcomRolePeriod::query();

        if ($from && $to) {
            $query->overlapping($from, $to);
        } else {
            $query->active();
        }

        $ids = $query->distinct()->pluck('user_id')->map(function ($id) {
            return (int) $id;
        })->all();

        if (!empty($ids)) {
            return array_values(array_unique($ids));
        }

        // First-time / empty history: seed from live roles so reports still work
        return $this->liveEcomUserIds();
    }

    /**
     * @return int[]
     */
    public function idsCurrentlyActive(): array
    {
        return $this->idsActiveDuring(null, null);
    }

    /**
     * Whether user_id was e-comm at a specific datetime (period history).
     * Falls back to live e_com_user role if history table is empty / missing.
     */
    public function wasActiveAt(int $userId, $at): bool
    {
        if ($userId < 1) {
            return false;
        }

        $at = $at instanceof \Carbon\Carbon
            ? $at->format('Y-m-d H:i:s')
            : (string) $at;

        if ($at === '' || !$this->tableReady()) {
            return in_array($userId, $this->liveEcomUserIds(), true);
        }

        $exists = UserEcomRolePeriod::query()
            ->where('user_id', $userId)
            ->where('started_at', '<=', $at)
            ->where(function ($q) use ($at) {
                $q->whereNull('ended_at')->orWhere('ended_at', '>', $at);
            })
            ->exists();

        if ($exists) {
            return true;
        }

        // History has rows but none cover $at.
        // If checking "today or later", also accept live e_com_user (periods often lag role assigns).
        // Past dates stay history-only so Sep/Oct conversions stay accurate.
        try {
            if (\Carbon\Carbon::parse($at)->gte(\Carbon\Carbon::today())) {
                return in_array($userId, $this->liveEcomUserIds(), true);
            }
        } catch (\Exception $e) {
            // fall through
        }

        if (UserEcomRolePeriod::query()->exists()) {
            return false;
        }

        return in_array($userId, $this->liveEcomUserIds(), true);
    }

    /**
     * Bulk helper: user_id => list of [started_at, ended_at] periods.
     *
     * @return array<int, list<array{0:string,1:?string}>>
     */
    public function periodsByUser(): array
    {
        if (!$this->tableReady()) {
            return [];
        }

        $map = [];
        UserEcomRolePeriod::query()
            ->orderBy('user_id')
            ->orderBy('started_at')
            ->get(['user_id', 'started_at', 'ended_at'])
            ->each(function ($row) use (&$map) {
                $uid = (int) $row->user_id;
                $map[$uid][] = [
                    $row->started_at ? $row->started_at->format('Y-m-d H:i:s') : null,
                    $row->ended_at ? $row->ended_at->format('Y-m-d H:i:s') : null,
                ];
            });

        return $map;
    }

    /**
     * Check against an in-memory periods map from periodsByUser().
     *
     * @param  array<int, list<array{0:?string,1:?string}>>  $periodsByUser
     */
    public function wasActiveAtUsingMap(int $userId, string $at, array $periodsByUser, ?array $liveFallbackIds = null): bool
    {
        if ($userId < 1 || $at === '') {
            return false;
        }

        $liveFallbackIds = $liveFallbackIds ?? $this->liveEcomUserIds();
        $userPeriods = $periodsByUser[$userId] ?? [];

        foreach ($userPeriods as $period) {
            [$started, $ended] = $period;
            if ($started && $started <= $at && ($ended === null || $ended > $at)) {
                return true;
            }
        }

        // No covering period for this user.
        // - No history rows for this user at all → live role fallback (periods lag role assign)
        // - Has history but none cover $at, and $at is today+ → live fallback
        // - Has history, past $at, no cover → false (was removed from e-comm)
        if (empty($userPeriods)) {
            return in_array($userId, $liveFallbackIds, true);
        }

        try {
            if (\Carbon\Carbon::parse($at)->gte(\Carbon\Carbon::today())) {
                return in_array($userId, $liveFallbackIds, true);
            }
        } catch (\Exception $e) {
            // fall through
        }

        return false;
    }

    /**
     * Convert user TO e-comm (open a period). No static name list.
     */
    public function assign(
        int $userId,
        ?string $startedAt = null,
        ?string $notes = null,
        string $source = 'manual',
        ?int $changedBy = null
    ): UserEcomRolePeriod {
        $this->ensureTable();

        $startedAt = $startedAt ?: date('Y-m-d H:i:s');
        $changedBy = $changedBy ?? (Auth::id() ? (int) Auth::id() : null);

        return DB::transaction(function () use ($userId, $startedAt, $notes, $source, $changedBy) {
            $open = UserEcomRolePeriod::query()
                ->where('user_id', $userId)
                ->active()
                ->lockForUpdate()
                ->first();

            if ($open) {
                return $open;
            }

            return UserEcomRolePeriod::create([
                'user_id' => $userId,
                'started_at' => $startedAt,
                'ended_at' => null,
                'changed_by' => $changedBy,
                'source' => $source,
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Convert user FROM e-comm (close open period).
     */
    public function remove(
        int $userId,
        ?string $endedAt = null,
        ?string $notes = null,
        string $source = 'manual',
        ?int $changedBy = null
    ): ?UserEcomRolePeriod {
        $this->ensureTable();

        $endedAt = $endedAt ?: date('Y-m-d H:i:s');
        $changedBy = $changedBy ?? (Auth::id() ? (int) Auth::id() : null);

        return DB::transaction(function () use ($userId, $endedAt, $notes, $source, $changedBy) {
            $open = UserEcomRolePeriod::query()
                ->where('user_id', $userId)
                ->active()
                ->lockForUpdate()
                ->first();

            if (!$open) {
                return null;
            }

            $open->ended_at = $endedAt;
            $open->changed_by = $changedBy;
            $open->source = $source;
            if ($notes) {
                $open->notes = trim(($open->notes ? $open->notes . ' | ' : '') . $notes);
            }
            $open->save();

            return $open;
        });
    }

    /**
     * Sync history from current live e_com_user role (no static includes/excludes).
     *
     * @return array{opened:int, closed:int, already:int}
     */
    public function syncFromLiveRoles(?string $defaultStartAt = null, ?int $changedBy = null): array
    {
        $this->ensureTable();

        $defaultStartAt = $defaultStartAt ?: date('Y-m-01 00:00:00');
        $changedBy = $changedBy ?? (Auth::id() ? (int) Auth::id() : null);
        $liveIds = $this->liveEcomUserIds();
        $openIds = UserEcomRolePeriod::query()->active()->pluck('user_id')
            ->map(function ($id) {
                return (int) $id;
            })->all();

        $opened = 0;
        $closed = 0;
        $already = 0;

        foreach ($liveIds as $userId) {
            if (in_array($userId, $openIds, true)) {
                $already++;
                continue;
            }
            $this->assign($userId, $defaultStartAt, 'Synced from live e_com_user role', 'sync', $changedBy);
            $opened++;
        }

        foreach ($openIds as $userId) {
            if (in_array($userId, $liveIds, true)) {
                continue;
            }
            $this->remove($userId, date('Y-m-d H:i:s'), 'Closed — no longer has e_com_user role', 'sync', $changedBy);
            $closed++;
        }

        return compact('opened', 'closed', 'already');
    }

    /**
     * @return int[]
     */
    public function liveEcomUserIds(): array
    {
        return User::where(function ($q) {
            $q->whereHas('role', function ($r) {
                $r->where('name', self::ROLE_NAME);
            })->orWhereHas('roles', function ($r) {
                $r->where('name', self::ROLE_NAME);
            });
        })->pluck('id')->map(function ($id) {
            return (int) $id;
        })->unique()->values()->all();
    }

    public function ensureTable(): void
    {
        if ($this->tableReady()) {
            return;
        }

        Schema::create('user_ecom_role_periods', function ($table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->dateTime('started_at')->index();
            $table->dateTime('ended_at')->nullable()->index();
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->string('source', 40)->default('manual');
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'ended_at']);
            $table->index(['started_at', 'ended_at']);
        });
    }
}
