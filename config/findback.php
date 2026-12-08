<?php

declare(strict_types=1);

/*
 * Product rules in one place. Change a number here, not in the code.
 */
return [
    'reports' => [
        'expires_after_days' => 90,
        'max_photos' => 5,
        'max_photo_kilobytes' => 8192,
        'max_per_hour' => 5,
        'photo_max_edge_px' => 1600,
        'renew_window_days' => 7,
    ],

    'verification' => [
        'min_questions' => 1,
        'max_questions' => 5,
    ],

    'claims' => [
        // A claimant with this many rejected claims inside the window is paused.
        'max_rejected_in_window' => 3,
        'cooldown_hours' => 24,
        'handover_code_length' => 6,
        'max_handover_attempts' => 5,
        // Answers at or above this similarity are highlighted to the finder.
        'similarity_hint_percent' => 70,
        // Risk score (0-100) from which a claim is shown as medium / high risk.
        'risk_medium_from' => 35,
        'risk_high_from' => 60,
    ],

    'matching' => [
        'threshold' => 40,
        // From this score a match counts as "strong"; dismissing one goes to admin review.
        'high_confidence' => 80,
        'window_days' => 30,
        'max_candidates' => 100,
    ],

    'identity' => [
        'email_cooldown_days' => 30,
    ],
];
