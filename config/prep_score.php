<?php

declare(strict_types=1);

/**
 * Frontend settings for the Prep-score. The score itself (thresholds, weights
 * and version) is calculated and configured in the Python service.
 */
return [

    'search' => [
        'min_length' => 2,
        'max_length' => 100,
    ],

    /*
     * Lowest score per colour band on screen. Below "moderate" a score is
     * shown as "poor".
     */
    'bands' => [
        'good' => 70,
        'moderate' => 40,
    ],

    /*
     * Smarter alternatives are chosen by the Python service. This mirrors its
     * MIN_SCORE_IMPROVEMENT so the explanation on screen states the same rule.
     */
    'alternatives' => [
        'min_score_improvement' => 10,
    ],

];
