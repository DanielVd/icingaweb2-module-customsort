<?php

// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Customsort;

final class SortConfig
{
    private array $defaults = [];

    public static function fromFile(string $path): self
    {
        $config = new self();

        if (!is_file($path) || !is_readable($path)) {
            return $config;
        }

        $sections = @parse_ini_file($path, true, INI_SCANNER_RAW);
        if ($sections === false) {
            return $config;
        }

        foreach ($sections as $view => $section) {
            if (!is_array($section) || !is_string($section['sort'] ?? null)) {
                continue;
            }

            $parts = explode('/', $view);
            if (count($parts) === 2) {
                $parts[] = 'index';
            }

            if (count($parts) !== 3 || !preg_match('~^[a-z0-9_-]+/[a-z0-9_-]+/[a-z0-9_-]+$~D', implode('/', $parts))) {
                continue;
            }

            $sort = trim($section['sort']);
            $column = '[a-z_][a-z0-9_]*(?:\\.[a-z_][a-z0-9_]*)*(?:[ \\t]+(?:asc|desc))?';
            if (!preg_match('~^' . $column . '(?:[ \\t]*,[ \\t]*' . $column . ')*$~iD', $sort)) {
                continue;
            }

            $config->defaults[implode('/', $parts)] = $sort;
        }

        return $config;
    }

    public function getDefault(string $module, string $controller, string $action): ?string
    {
        return $this->defaults[implode('/', [$module, $controller, $action])] ?? null;
    }
}
