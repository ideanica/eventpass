<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventEntitlement;
use App\Models\Organizer;
use App\Models\Plan;
use App\Services\EntitlementService;
use App\Services\UsageService;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman subscription organizer — BACA-SAJA sesuai prompt.txt:
 * info paket, batas & sisa pemakaian, status & kedaluwarsa entitlement.
 * Perubahan paket/aktivasi/tenggang adalah wewenang penuh admin.
 */
class SubscriptionController extends Controller
{
    public function __construct(
        private EntitlementService $entitlements,
        private UsageService $usage,
    ) {}

    private function organizer(): Organizer
    {
        return Organizer::firstOrCreate(
            ['user_id' => Auth::id()],
            ['name' => Auth::user()->name.' Events', 'email' => Auth::user()->email, 'plan' => 'free']
        );
    }

    public function index(Event $event)
    {
        // Admin boleh melihat sebagai pratinjau halaman organizer.
        abort_unless(Auth::user()->isAdmin() || $event->organizer_id === $this->organizer()->id, 404);

        // Gunakan current() (nullable) bukan assertReadable() agar tidak crash
        // saat event belum punya entitlement — tampilkan halaman dengan pesan kosong.
        $entitlement = $this->entitlements->current($event);
        $remaining = $entitlement !== null ? $this->usage->remaining($event, $this->usage->usage($event)) : [];
        $staff = $event->staff()->orderBy('name')->get();
        $staffOps = $this->entitlements->decide($event, 'staff');

        return view('events.subscription', compact('event', 'entitlement', 'remaining', 'staff', 'staffOps'));
    }

    /** Ringkasan paket & pemakaian seluruh event milik organizer (menu sidebar sendiri). */
    public function overview()
    {
        $events = Event::where('organizer_id', $this->organizer()->id)
            ->with('entitlement')
            ->orderBy('id')
            ->get();

        $agg = $this->usage->remainingBatch($events);

        $currentIds = $events->pluck('entitlement')->filter()->pluck('id');
        $history = EventEntitlement::whereIn('event_id', $events->pluck('id'))
            ->when($currentIds->isNotEmpty(), fn ($q) => $q->whereNotIn('id', $currentIds))
            ->orderBy('id')
            ->get();

        $plans = Plan::available()->get();
        $usedPlanIds = $events->pluck('entitlement')->filter()->pluck('plan_id')->filter()->unique();

        return view('plans.usage', [
            'events' => $events,
            'perEvent' => $agg['per_event'],
            'summary' => $agg['summary'],
            'totals' => $this->summarize($agg['per_event']),
            'allocated' => $events->filter(fn (Event $event) => $event->entitlement !== null)->count(),
            'history' => $history,
            'plans' => $plans,
            'usedPlanIds' => $usedPlanIds,
        ]);
    }

    /**
     * Agregat pemakaian lintas event untuk kartu ringkasan
     * (undangan, kapasitas peserta, dan staf).
     *
     * @param  array<int,array>  $perEvent
     * @return array<string,array{label:string,used:int,limit:?int,unlimited:bool,percent:int,level:string,remaining:?int}>
     */
    private function summarize(array $perEvent): array
    {
        $keys = ['invitations', 'attendees', 'staff'];

        $totals = [];
        foreach ($keys as $key) {
            $totals[$key] = ['label' => ucfirst($key), 'used' => 0, 'limit' => 0, 'unlimited' => false];
        }

        foreach ($perEvent as $rows) {
            foreach ($keys as $key) {
                $row = $rows[$key] ?? null;
                if ($row === null) {
                    continue;
                }

                $totals[$key]['label'] = $row['label'];
                $totals[$key]['used'] += $row['used'];

                if ($row['limit'] === null) {
                    $totals[$key]['unlimited'] = true;
                } else {
                    $totals[$key]['limit'] += $row['limit'];
                }
            }
        }

        [$infoAt, $warnAt] = [
            config('eventpass.usage_warnings.0', 70),
            config('eventpass.usage_warnings.1', 90),
        ];

        $out = [];
        foreach ($totals as $key => $total) {
            $limit = $total['unlimited'] ? null : $total['limit'];
            $percent = ($limit === null || $limit <= 0) ? 0 : (int) floor($total['used'] * 100 / $limit);

            $level = 'ok';
            if ($limit !== null) {
                if ($limit <= 0) {
                    $level = $total['used'] > 0 ? 'full' : 'ok';
                } elseif ($total['used'] >= $limit) {
                    $level = 'full';
                } elseif ($percent >= $warnAt) {
                    $level = 'crit';
                } elseif ($percent >= $infoAt) {
                    $level = 'warn';
                }
            }

            $out[$key] = [
                'label' => $total['label'],
                'used' => $total['used'],
                'limit' => $limit,
                'unlimited' => $total['unlimited'],
                'percent' => min(100, $percent),
                'level' => $level,
                'remaining' => $limit === null ? null : max(0, $limit - $total['used']),
            ];
        }

        return $out;
    }
}
