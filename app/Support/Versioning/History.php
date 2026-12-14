<?php

namespace App\Support\Versioning;

use App\Models\ActivityLog;
use App\Models\Setting;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Writes one History entry, with a full before and after snapshot, for everything a closure does to one item
 * (the item itself and its related rows). Snapshot, change and entry share one database transaction, so a
 * change is never saved without its history. Saves that change nothing are not recorded.
 */
class History
{
    public const HIDDEN = '(hidden)';

    /** Values never stored, only "changed": passwords, keys, tokens, 2FA secrets. */
    private const SECRET = '/password|token|secret|_enc$|webhook|two_factor|totp|recovery_code|passkey/i';

    private const IGNORE = ['id', 'created_at', 'updated_at', 'last_login_at', 'remember_token'];

    /** Set while a restore runs: the entry being restored. */
    public static ?int $restoring = null;

    /** Entries written so far (tells a restore whether anything changed). */
    public static int $written = 0;

    private static array $open = [];

    private static bool $system = false;

    /** Runs $mutate and records what it did to $root. Outside the admin (visitors, seeders, jobs) nothing is recorded. */
    public static function track(Model $root, Closure $mutate): mixed
    {
        if (! auth('admin')->user() && ! self::$system) {
            return $mutate();
        }
        foreach (self::$open as $m) {
            // already being tracked: the outer call writes the one entry
            if ($m === $root || ($m::class === $root::class && $root->getKey() !== null && $m->getKey() === $root->getKey())) {
                return $mutate();
            }
        }

        return DB::transaction(function () use ($root, $mutate) {
            $before = self::snapshot($root);
            self::$open[] = $root;
            try {
                $result = $mutate();
            } finally {
                array_pop(self::$open);
            }
            self::write($root, $before, self::snapshot($root));

            return $result;
        });
    }

    /** For scheduled commands, which have no signed-in user but must still be recorded. */
    public static function asSystem(Closure $callback): mixed
    {
        self::$system = true;
        try {
            return $callback();
        } finally {
            self::$system = false;
        }
    }

    /** The item as it is in the database now, with its related rows; null when the row does not exist. */
    public static function snapshot(Model $model): ?array
    {
        $fresh = $model->getKey() === null ? null : $model->newQueryWithoutScopes()->find($model->getKey());
        if (! $fresh) {
            return null;
        }
        $data = Arr::except($fresh->getAttributes(), self::IGNORE);
        foreach ($fresh->getCasts() as $field => $cast) {
            if ($cast === 'array' && is_string($data[$field] ?? null)) {
                $data[$field] = json_decode($data[$field], true);
            }
        }

        return method_exists($fresh, 'versionRelations') ? $data + $fresh->versionRelations() : $data;
    }

    public static function isSecret(string $field, ?array $snapshot = null): bool
    {
        // a setting's secret is in "value", so its key decides
        return preg_match(self::SECRET, $field) === 1
            || ($field === 'value' && preg_match(self::SECRET, (string) ($snapshot['key'] ?? '')) === 1);
    }

    public static function same(mixed $a, mixed $b): bool
    {
        return self::canonical($a) === self::canonical($b);
    }

    private static function canonical(mixed $v): string
    {
        $sort = function ($x) use (&$sort) {
            if (! is_array($x)) {
                return is_int($x) || is_float($x) ? (string) $x : $x;
            }
            if (! array_is_list($x)) {
                ksort($x);
            }

            return array_map($sort, $x);
        };

        return json_encode($sort($v));
    }

    private static function write(Model $root, ?array $before, ?array $after): void
    {
        $fields = array_values(array_filter(
            array_keys(($before ?? []) + ($after ?? [])),
            fn ($f) => ! self::same($before[$f] ?? null, $after[$f] ?? null)
        ));
        if (! $fields) {
            return;
        }

        $action = match (true) {
            $before === null => 'created',
            $after === null => 'deleted',
            empty($before['deleted_at']) && ! empty($after['deleted_at']) => 'trashed',
            ! empty($before['deleted_at']) && empty($after['deleted_at']) => 'restored',
            default => 'updated',
        };
        if (self::$restoring) {
            $action = 'restored';
        }

        $any = $after ?? $before;
        $changes = [];
        if ($before !== null && $after !== null) {
            foreach (array_diff($fields, ['deleted_at']) as $f) {
                $changes[$f] = self::isSecret($f, $any) ? [self::HIDDEN, self::HIDDEN] : [self::short($before[$f] ?? null), self::short($after[$f] ?? null)];
            }
        }

        $type = ActivityLog::TYPES[$root::class] ?? Str::headline(class_basename($root));
        $label = Str::limit((string) (Arr::first(Arr::only($any, ['name', 'title', 'question', 'key', 'alt', 'email']), fn ($v) => filled($v)) ?? '#'.$root->getKey()), 250);
        $names = $action === 'updated' ? ' ('.implode(', ', array_map(fn ($f) => str_replace('_', ' ', $f), array_slice(array_keys($changes), 0, 6))).(count($changes) > 6 ? ', ...' : '').')' : '';
        $actor = auth('admin')->user();

        ActivityLog::create([
            'admin_user_id' => $actor?->id, 'user_name' => $actor?->name ?? 'System (scheduled)', 'user_email' => $actor?->email,
            'action' => $action, 'subject_type' => $type, 'subject_id' => $root->getKey(), 'subject_label' => $label,
            'summary' => Str::limit((ActivityLog::ACTIONS[$action] ?? ucfirst($action)).' '.strtolower($type).' "'.Str::limit($label, 80).'"'.$names, 490),
            'changes' => $changes ?: null,
            'snapshot_before' => self::redact($before), 'snapshot_after' => self::redact($after),
            'restored_from_id' => self::$restoring, 'ip' => request()?->ip(),
        ]);
        self::$written++;
    }

    private static function redact(?array $snapshot): ?array
    {
        foreach ($snapshot ?? [] as $field => $value) {
            if (filled($value) && self::isSecret($field, $snapshot)) {
                $snapshot[$field] = self::HIDDEN;
            }
        }

        return $snapshot;
    }

    private static function short(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        $s = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return Str::limit(trim(strip_tags($s)), 160);
    }
}
