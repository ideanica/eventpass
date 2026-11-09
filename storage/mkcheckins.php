<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$guests = DB::table('guests')->where('event_id', 1)->where('check_in_status', 'checked_in')->get();
$now = now();
$rows = [];
foreach ($guests as $i => $g) {
    DB::table('check_ins')->where('guest_id', $g->id)->delete();
    $rows[] = [
        'guest_id' => $g->id,
        'attendees' => max(1, (int)($g->quota ?? 1)),
        'checked_in_at' => $now->copy()->subMinutes(15 * ($i + 1)),
        'created_at' => $now,
        'updated_at' => $now,
    ];
}
if ($rows) {
    $cols = array_keys($rows[0]);
    $sql = 'INSERT INTO check_ins ("' . implode('","', $cols) . '") VALUES ';
    $bindings = [];
    foreach ($rows as $r) {
        $sql .= '(' . implode(',', array_map(fn() => '?', $cols)) . '),';
        foreach ($cols as $c) { $bindings[] = $r[$c]; }
    }
    DB::statement(rtrim($sql, ','), $bindings);
}
echo 'check_ins for event 1: ' . count($rows) . PHP_EOL;
