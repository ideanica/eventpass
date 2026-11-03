<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Staff extends Model
{
    protected $table = 'staff';

    public const STATUS_INVITED = 'invited';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = ['event_id', 'name', 'email', 'user_id', 'role', 'status', 'invite_token', 'invited_at', 'joined_at'];

    protected $casts = [
        'invited_at' => 'datetime',
        'joined_at' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function invite(string $name, string $email, string $role, int $eventId): self
    {
        return self::create([
            'event_id' => $eventId,
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'status' => self::STATUS_INVITED,
            'invite_token' => Str::random(48),
            'invited_at' => now(),
        ]);
    }

    public function join(User $user): void
    {
        $this->update([
            'user_id' => $user->id,
            'status' => self::STATUS_ACTIVE,
            'joined_at' => now(),
        ]);
    }

    /**
     * Undangan kadaluarsa otomatis saat event berakhir — riwayat check_in tetap utuh
     * karena baris staf di-nonaktifkan, tidak dihapus.
     */
    public static function deactivateForEvent(Event|int $event): int
    {
        $id = $event instanceof Event ? $event->id : $event;

        return self::where('event_id', $id)
            ->whereIn('status', [self::STATUS_INVITED, self::STATUS_ACTIVE])
            ->update(['status' => self::STATUS_INACTIVE]);
    }

    public static function activeForUser(int $userId): \Illuminate\Database\Eloquent\Collection
    {
        return self::where('user_id', $userId)->where('status', self::STATUS_ACTIVE)->get();
    }

    public function invitationUrl(): ?string
    {
        return $this->invite_token ? route('staff.invite.form', $this->invite_token) : null;
    }
}
