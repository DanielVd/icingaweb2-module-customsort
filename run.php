<?php

// SPDX-License-Identifier: GPL-3.0-or-later

use Icinga\Module\Customsort\DefaultSortPlugin;
use Icinga\Module\Customsort\SortConfig;

if ($this->app->isWeb()) {
    $config = SortConfig::fromFile($this->getConfigDir() . '/config.ini');
    $this->app->getFrontController()->registerPlugin(new DefaultSortPlugin($config));
}
