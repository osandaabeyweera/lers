<?php
declare(strict_types=1);

namespace App\Services;

use App\Validation;

/** Works out the state of each 30-minute slot for the calendar (FR-17). No database or clock here, so it can be unit-tested. */
final class Availability
{
    /**
     * @param array  $blocking  this equipment's blocking reservations: start_time, end_time, status, user_id
     * @param string $date      'Y-m-d'
     * @param int    $now       Unix time; slots that have started are PAST
     * @param int    $userId    who is looking, to mark their own bookings
     * @param bool   $priority  CR-03: a Researcher on high-demand equipment may book over a Student's waiting request
     * @return array<string, string>  '08:00' => FREE | REQUESTED | MINE | BOOKED | HELD | PAST (FREE and REQUESTED can be booked)
     */
    public static function slots(array $blocking, string $date, int $now, int $userId, bool $priority): array
    {
        $states = [];
        foreach (array_slice(Validation::slotTimes(), 0, -1) as $time) {
            $start = strtotime("$date $time");
            $end   = $start + SLOT_MINUTES * 60;
            $state = 'FREE';
            foreach ($blocking as $r) {
                if ($start < strtotime($r['end_time']) && $end > strtotime($r['start_time'])) {
                    $found = match (true) {
                        // the user's own hold is replaced when they hold another slot, so it doesn't block them
                        $r['status'] === 'HELD'                          => (int) $r['user_id'] === $userId ? 'FREE' : 'HELD',
                        (int) $r['user_id'] === $userId                  => 'MINE',
                        $r['status'] === 'PENDING_APPROVAL' && $priority => 'REQUESTED',
                        default                                          => 'BOOKED',
                    };
                    // a request and a Researcher's booking can overlap: the one that blocks wins
                    if ($state === 'FREE' || $state === 'REQUESTED') {
                        $state = $found === 'FREE' ? $state : $found;
                    }
                }
            }
            $states[$time] = $state === 'FREE' || $state === 'REQUESTED' ? ($start <= $now ? 'PAST' : $state) : $state;
        }
        return $states;
    }
}
