<?php

namespace App\Services;

use App\Enums\Criticality;
use App\Enums\ProjectProfile;

class ProjectProfileService
{
    /**
     * @return array{profile: ProjectProfile, reason: string}
     */
    public function suggest(
        int $teamSize,
        int $durationWeeks,
        Criticality $criticality,
        bool $isExternalCustomer,
        bool $hasFormalContract,
    ): array {
        $formalReasons = [];

        if ($isExternalCustomer) {
            $formalReasons[] = 'external customer selected';
        }
        if ($hasFormalContract) {
            $formalReasons[] = 'formal contract selected';
        }
        if ($criticality === Criticality::High) {
            $formalReasons[] = 'high criticality';
        }

        if ($formalReasons !== []) {
            return [
                'profile' => ProjectProfile::Formal,
                'reason' => 'Suggested Formal: '.implode(', ', $formalReasons).'.',
            ];
        }

        if ($teamSize <= 3 && $durationWeeks <= 6) {
            return [
                'profile' => ProjectProfile::Lite,
                'reason' => 'Suggested Lite: team <= 3 and duration <= 6 weeks.',
            ];
        }

        return [
            'profile' => ProjectProfile::Standard,
            'reason' => 'Team size > 3 or duration > 6 weeks without external contract/high criticality.',
        ];
    }
}
