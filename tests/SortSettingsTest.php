<?php

// SPDX-License-Identifier: GPL-3.0-or-later

require __DIR__ . '/../library/Customsort/SortSettings.php';

use Icinga\Module\Customsort\SortSettings;

$count = 0;
foreach (SortSettings::VIEWS as [$route, $label, $choices]) {
    if (SortSettings::specification($choices, 'native', 'asc') !== null
        || SortSettings::selection($choices, null) !== ['native', 'asc']) {
        throw new RuntimeException("Native default: $route");
    }
    ++$count;
    foreach ($choices as $key => $option) {
        foreach (['asc', 'desc'] as $direction) {
            $spec = SortSettings::specification($choices, $key, $direction);
            if (SortSettings::selection($choices, $spec) !== [$key, $direction]) {
                throw new RuntimeException("Round trip: $route $spec");
            }
            ++$count;
        }
    }
    if (SortSettings::selection($choices, 'custom_column desc') !== ['custom', 'asc']) {
        throw new RuntimeException("Custom selection: $route");
    }
    ++$count;
}

try {
    SortSettings::specification([], 'invalid', 'asc');
    throw new RuntimeException('Invalid selection accepted');
} catch (InvalidArgumentException $e) {
    ++$count;
}
echo "$count checks passed\n";
