<?php
require __DIR__.'/../app/Support/EatDisplay.php';
use App\Support\EatDisplay;
foreach (['UTC','Asia/Tokyo','America/New_York'] as $zone) {
    date_default_timezone_set($zone);
    foreach ([
        '2026-12-31T20:59:59Z'=>'31/12/2026 23:59 EAT',
        '2026-12-31T21:00:00Z'=>'01/01/2027 00:00 EAT',
        '2026-12-25T00:30:00-05:00'=>'25/12/2026 08:30 EAT',
        '2026-12-26T01:30:00+09:00'=>'25/12/2026 19:30 EAT',
        '2026-12-25T08:30:00+03:00'=>'25/12/2026 08:30 EAT'
    ] as $input=>$expected) {
        $time = new DateTime($input);
        $before = $time->format(DATE_ATOM);
        if (EatDisplay::stamp($time) !== $expected || $time->format(DATE_ATOM) !== $before
            || EatDisplay::local($time)->format('P') !== '+03:00') {
            throw new RuntimeException($input);
        }
    }
}
if (EatDisplay::stamp(null) !== null) throw new RuntimeException('Missing dates');
echo "EAT checks passed\n";
