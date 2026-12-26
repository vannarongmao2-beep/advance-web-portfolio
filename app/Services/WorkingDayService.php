<?php

namespace App\Services;

use Carbon\CarbonInterface;

class WorkingDayService
{
    /**
     * Count Mon–Fri working days between two dates (start exclusive, end inclusive).
     */
    public function between(CarbonInterface $start, CarbonInterface $end): int
    {
        $from = $start->copy()->startOfDay();
        $to = $end->copy()->startOfDay();

        if ($to->lessThanOrEqualTo($from)) {
            return 0;
        }

        $days = 0;
        $cursor = $from->copy()->addDay();

        while ($cursor->lessThanOrEqualTo($to)) {
            if ($cursor->isWeekday()) {
                $days++;
            }
            $cursor->addDay();
        }

        return $days;
    }
}
