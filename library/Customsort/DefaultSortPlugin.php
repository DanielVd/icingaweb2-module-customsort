<?php

// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Customsort;

use Icinga\Web\Request;
use Icinga\Web\UrlParams;
use Zend_Controller_Plugin_Abstract;
use Zend_Controller_Request_Abstract;

final class DefaultSortPlugin extends Zend_Controller_Plugin_Abstract
{
    public function __construct(private SortConfig $config)
    {
    }

    public function routeShutdown(Zend_Controller_Request_Abstract $request)
    {
        if (!$request instanceof Request || !$request->isGet() || $request->isApiRequest()) {
            return;
        }

        $query = $request->getQuery();
        if (array_key_exists('sort', $query) || in_array($query['format'] ?? null, ['json', 'csv'], true)) {
            return;
        }

        $sort = $this->config->getDefault(
            (string) $request->getModuleName(),
            (string) $request->getControllerName(),
            (string) $request->getActionName()
        );
        if ($sort === null) {
            return;
        }

        $rawQuery = $_SERVER['QUERY_STRING'] ?? '';
        if (UrlParams::fromQueryString($rawQuery)->has('sort')) {
            return;
        }

        $sort = strtolower(implode(',', array_map(
            static fn ($part) => preg_replace('/[ \t]+/', ' ', trim($part)),
            explode(',', $sort)
        )));
        $encoded = 'sort=' . rawurlencode($sort);
        $newQuery = $rawQuery === '' ? $encoded : $rawQuery . '&' . $encoded;
        $uri = $request->getRequestUri();
        $newUri = explode('?', $uri, 2)[0] . '?' . $newQuery;

        // Keep the native filter expression intact; do not rebuild it from $_GET.
        $request->setRequestUri($newUri);
        $_GET = $query;
        $request->setQuery('sort', $sort);
        $_SERVER['QUERY_STRING'] = $newQuery;
        $_SERVER['REQUEST_URI'] = $newUri;
        $request->getUrl()->setParam('sort', $sort);
    }
}
