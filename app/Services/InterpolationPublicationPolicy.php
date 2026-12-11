<?php

declare(strict_types=1);

namespace App\Services;

final class InterpolationPublicationPolicy
{
    public function evaluate(array $input, array $output): array
    {
        $validation = $output['validation'] ?? [];
        $reasons = [];
        if (($input['unreviewed_outside_borehole_count'] ?? $input['outside_borehole_count'] ?? 0) > 0) {
            $reasons[] = 'Review the quarantined boreholes outside the study boundary.';
        }
        if (($input['conflicting_coordinate_group_count'] ?? 0) > 0) {
            $reasons[] = 'Observations at the same coordinates have conflicting values or depth intervals.';
        }

        $status = $reasons ? 'review_required' : 'approved';
        if ((float) ($validation['exact_location_max_error'] ?? INF) > 1.0e-8) {
            $reasons[] = 'Exact-location reproduction failed.';
            $status = 'validation_failed';
        }

        return [
            'status' => $status,
            'mode' => 'screening',
            'reasons' => $reasons,
            'thresholds' => [],
            'policy_version' => \Config\InterpolationConfig::PUBLICATION_POLICY_VERSION,
        ];
    }

}
