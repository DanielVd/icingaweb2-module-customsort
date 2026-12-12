<?php

// SPDX-License-Identifier: GPL-3.0-or-later

require __DIR__ . '/../library/Customsort/SortConfig.php';

use Icinga\Module\Customsort\SortConfig;

$count = 0;
function check($expected, $actual, string $label): void
{
    global $count;
    if ($expected !== $actual) {
        throw new RuntimeException($label . ': expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true));
    }
    ++$count;
    echo "PASS: $label\n";
}

$file = tempnam(sys_get_temp_dir(), 'customsort-');
try {
    file_put_contents($file, <<<'INI'
[icingadb/host/services]
sort = "service.display_name asc"
[icingadb/hosts]
sort = "host.display_name desc"
[icingadb/services/index]
sort = "service.state.severity DESC, service.display_name asc"
[icingadb/host/children]
sort = ""
[icingadb/host/parents]
sort = "name; SELECT"
[icingadb/host/history]
title = "Missing sort"
[icingadb/host/comments]
sort[] = "name"
[icingadb/host/downtimes/extra]
sort = "name"
INI
    );
    $config = SortConfig::fromFile($file);
    check('service.display_name asc', $config->getDefault('icingadb', 'host', 'services'), 'exact view');
    check('host.display_name desc', $config->getDefault('icingadb', 'hosts', 'index'), 'index shorthand');
    check('service.state.severity DESC, service.display_name asc', $config->getDefault('icingadb', 'services', 'index'), 'multiple columns');
    check(null, $config->getDefault('icingadb', 'hosts', 'other'), 'no fallback to other actions');
    check(null, $config->getDefault('icingadb', 'host', 'children'), 'empty sort');
    check(null, $config->getDefault('icingadb', 'host', 'parents'), 'invalid syntax');
    check(null, $config->getDefault('icingadb', 'host', 'history'), 'missing sort');
    check(null, $config->getDefault('icingadb', 'host', 'comments'), 'non-scalar sort');
    check(null, $config->getDefault('icingadb', 'host', 'downtimes'), 'invalid route');
    check(null, $config->getDefault('other', 'host', 'services'), 'unconfigured module');
    file_put_contents($file, "[invalid\n");
    check(null, SortConfig::fromFile($file)->getDefault('icingadb', 'host', 'services'), 'malformed INI');
    unlink($file);
    check(null, SortConfig::fromFile($file)->getDefault('icingadb', 'host', 'services'), 'missing file');
    $example = SortConfig::fromFile(__DIR__ . '/../config.ini.example');
    check('service.display_name asc', $example->getDefault('icingadb', 'host', 'services'), 'shipped example');
    echo "$count checks passed\n";
} finally {
    if (is_file($file)) {
        unlink($file);
    }
}
