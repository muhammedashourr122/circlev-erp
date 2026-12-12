<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Append-only audit trail. Every meaningful action goes through here. */
class Audit
{
    /**
     * @param  Model|array{type:string,id:string|int}|null  $subject
     */
    public static function record(string $action, Model|array|null $subject = null, ?array $before = null, ?array $after = null, array $meta = []): void
    {
        $type = $id = null;
        if ($subject instanceof Model) {
            $type = class_basename($subject);
            $id = (string) $subject->getKey();
        } elseif (is_array($subject)) {
            $type = $subject['type'];
            $id = (string) $subject['id'];
        }

        $request = app()->bound('request') ? request() : null;

        DB::table('audit_logs')->insert([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $type,
            'subject_id' => $id,
            'before' => $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
            'after' => $after === null ? null : json_encode($after, JSON_UNESCAPED_UNICODE),
            'meta' => $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE),
            'ip' => $request?->ip(),
            'created_at' => now(),
        ]);
    }
}
