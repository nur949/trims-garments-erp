<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Audit trail. Models with RecordsActivity write a line on create, change,
 * delete and restore; sign in and other events call log() directly.
 * Hidden attributes (passwords, tokens, secrets) are recorded only as "changed".
 */
class Activity
{
    public static bool $enabled = true;

    protected const IGNORED = ['created_at', 'updated_at', 'deleted_at', 'remember_token'];

    public static function record(string $event, Model $model): void
    {
        if (! self::$enabled) {
            return;
        }

        $changes = null;
        if ($event === 'updated') {
            $changes = self::diff($model);
            if ($changes === []) {
                return;
            }
        }

        self::log($event, ucfirst(self::label($model)).' '.self::verb($event), $model, $changes);
    }

    public static function log(string $event, string $description, ?Model $subject = null, ?array $changes = null, ?int $userId = null): void
    {
        if (! self::$enabled) {
            return;
        }

        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        ActivityLog::create([
            'company_id' => $subject?->getAttribute('company_id') ?? (CompanyContext::id() ?: null),
            'user_id' => $userId ?? auth()->id(),
            'event' => $event,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => Str::limit($description, 250, ''),
            'changes' => $changes,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
        ]);
    }

    /** @return array<string, array{0: mixed, 1: mixed}> attribute => [old, new] */
    protected static function diff(Model $model): array
    {
        $hidden = $model->getHidden();
        $out = [];
        foreach ($model->getChanges() as $key => $new) {
            if (in_array($key, self::IGNORED, true)) {
                continue;
            }
            $old = $model->getOriginal($key);
            $out[$key] = in_array($key, $hidden, true) ? ['hidden', 'changed'] : [self::plain($old), self::plain($new)];
        }

        return $out;
    }

    protected static function plain(mixed $value): mixed
    {
        return match (true) {
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i'),
            $value instanceof \BackedEnum => $value->value,
            is_array($value) => json_encode($value),
            default => $value,
        };
    }

    protected static function label(Model $model): string
    {
        $type = Str::headline(class_basename($model));
        $name = method_exists($model, 'activityName') ? $model->activityName() : ($model->getAttribute('name') ?? '#'.$model->getKey());

        return $type.' '.$name;
    }

    protected static function verb(string $event): string
    {
        return match ($event) {
            'created' => 'added',
            'updated' => 'changed',
            'deleted' => 'deleted',
            'restored' => 'restored',
            default => $event,
        };
    }
}
