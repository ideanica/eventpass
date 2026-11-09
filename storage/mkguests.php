<?php

use App\Models\Event;
use App\Models\Guest;
use Illuminate\Support\Str;

$events = Event::orderBy('id')->get();
$i = 0;
foreach ($events as $event) {
    $n = $event->id === 1 ? 18 : 6;
    for ($k = 0; $k < $n; $k++) {
        $i++;
        $long = $k % 5 === 0;
        Guest::create([
            'event_id' => $event->id,
            'name' => $long ? "Guest With A Very Long Name Number {$i} Surnames Too" : "Guest Number {$i}",
            'phone' => '+62 812-3456-78'.($i % 10).'0',
            'email' => $long ? "very.long.email.address.{$i}@example-subdomain.co.id" : "guest{$i}@example.com",
            'category' => ['VIP', 'Reguler', 'Media', 'Staff'][($i + $k) % 4],
            'quota' => 1 + ($i % 3),
            'rsvp_status' => ['confirmed', 'pending', 'declined'][$i % 3],
            'check_in_status' => $i % 3 === 2 ? 'not_checked_in' : ($i % 2 === 0 ? 'checked_in' : 'not_checked_in'),
            'qr_token' => Str::random(24),
        ]);
    }
}
echo 'guests='.$i.PHP_EOL;
