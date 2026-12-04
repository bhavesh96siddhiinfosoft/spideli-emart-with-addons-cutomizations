<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F37: the layout sent Firebase's service file (store-firebase-service) on every page load, and the
 * system log kept the first 300 characters of it. Hide that value in the entries already written
 * (the entries stay; the middleware no longer logs that request).
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('admin_activity_logs')) {
            return;
        }
        DB::table('admin_activity_logs')->where('fields', 'like', '%serviceJson%')->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $r) {
                $fields = json_decode($r->fields, true);
                if (!is_array($fields)) {
                    continue;
                }
                array_walk_recursive($fields, function (&$v, $k) {
                    if (is_string($k) && preg_match('/service[_-]?json/i', $k)) {
                        $v = '***';
                    }
                });
                DB::table('admin_activity_logs')->where('id', $r->id)->update(['fields' => json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
            }
        });
    }

    public function down()
    {
        // the hidden values are not brought back
    }
};
