<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Organizer;
use App\Models\Plan;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Ambil plan Gratis (PlanAndAdminSeeder harus jalan lebih dulu via DatabaseSeeder::call)
        $gratisPlanId = Plan::where('name', 'Gratis')->value('id');

        $user = User::updateOrCreate(
            ['email' => 'demo@eventpass.test'],
            [
                'name' => 'Alex Morgan',
                'password' => Hash::make('password'),
                'role' => 'user',
                'plan_id' => $gratisPlanId,
            ]
        );
        $organizer = Organizer::updateOrCreate(
            ['user_id' => $user->id],
            ['name' => 'Acme Events', 'email' => $user->email, 'plan' => 'free']
        );
        foreach ([
            ['Avery & Noah · Wedding', 'Wedding', '2027-06-14 16:00:00', 'The Garden House', 'upcoming'],
            ['Future of Work Summit', 'Conference', '2027-07-02 09:00:00', 'Harbor Convention Center', 'upcoming'],
            ['Product Academy · Cohort 04', 'Training', '2027-04-19 09:00:00', 'North Studio', 'completed'],
        ] as $row) {
            $event = Event::firstOrCreate(
                ['organizer_id' => $organizer->id, 'name' => $row[0]],
                [
                    'category' => $row[1],
                    'starts_at' => $row[2],
                    'venue_name' => $row[3],
                    'status' => $row[4],
                    'rsvp_enabled' => true,
                    'allow_plus_one' => true,
                    'invitation_url' => 'https://invitation.example.test',
                ]
            );
            foreach ([
                ['Maya Chen', 'VIP', 'attending'],
                ['Jordan Bell', 'Family', 'attending'],
                ['Liam Carter', 'Friends', 'pending'],
                ['Sophia Reed', 'Regular', 'declined'],
            ] as $guest) {
                Guest::firstOrCreate(
                    ['event_id' => $event->id, 'name' => $guest[0]],
                    [
                        'category' => $guest[1],
                        'rsvp_status' => $guest[2],
                        'email' => Str::slug($guest[0], '.').'@email.com',
                        'quota' => 2,
                        'qr_token' => Str::random(12),
                    ]
                );
            }
            // Staff dibuat via Staff::invite() agar memiliki invite_token yang valid.
            if (! Staff::where('event_id', $event->id)->where('email', 'staff@acme-events.test')->exists()) {
                Staff::invite('Jordan Staff', 'staff@acme-events.test', 'scanner', $event->id)
                    ->update(['status' => Staff::STATUS_ACTIVE]);
            }
        }
    }
}
