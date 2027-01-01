<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F83: the bell of the admin header. admin_notices: what the every-minute job found (one row per kind and run, kept 30
 * days); users.notices_seen_at: when the admin last opened the bell. See App\Support\WebPushEvents and NoticeController.
 */
class CreateAdminNoticesTable extends Migration
{
    public function up()
    {
        Schema::create('admin_notices', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 40)->index();
            $table->unsignedInteger('count')->default(1);
            $table->timestamp('created_at')->nullable()->index();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('notices_seen_at')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('admin_notices');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notices_seen_at');
        });
    }
}
