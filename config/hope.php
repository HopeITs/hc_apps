<?php

use App\Services\Programs\MicroSource;
use App\Services\Programs\ReliefSource;
use App\Services\Programs\StudySource;

return [
    // synthetic: invented families. copy: real families from local copies of the programs, for this computer only.
    // real: the production server. The first two show a banner.
    'data_notice' => env('APP_DATA_NOTICE', 'synthetic'),

    // Shared fields can be changed on this site. Turn off once the programs send their own changes.
    'edit_here' => (bool) env('EDIT_SHARED_HERE', true),

    'seed_password' => env('SEED_ACCOUNT_PASSWORD'),

    // The programs read by registry:sync, in the order their values are trusted.
    'sources' => ['micro' => MicroSource::class, 'relief' => ReliefSource::class, 'study' => StudySource::class],

    // A confirmed change is also written in the programs' own databases. When off, it waits here until it is turned on.
    // Never from the invented families, whatever the switch says.
    'push' => env('PROGRAMS_PUSH', false) && env('APP_DATA_NOTICE', 'synthetic') !== 'synthetic',

    // One sign-in: the secret each program shares with this site. Without one, the program opens at its own login page.
    'sso' => ['micro' => env('MICRO_SSO_SECRET'), 'relief' => env('RELIEF_SSO_SECRET'), 'study' => env('STUDY_SSO_SECRET')],
    'urls' => ['micro' => env('MICRO_URL'), 'relief' => env('RELIEF_URL'), 'study' => env('STUDY_URL')],

    // Runs tools/metrics/collect.py.
    'python' => env('PYTHON_BIN', 'python3'),
    'mysql' => env('MYSQL_BIN', 'mysql'),
];
