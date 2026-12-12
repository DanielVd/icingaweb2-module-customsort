<?php

// SPDX-License-Identifier: GPL-3.0-or-later

require '/usr/share/icinga-php/ipl/vendor/autoload.php';
spl_autoload_register(static function ($class) {
    if (str_starts_with($class, 'Icinga\\')) {
        $path = '/usr/share/php/' . str_replace('\\', '/', $class) . '.php';
        if (is_file($path)) {
            require $path;
        }
    }
});
require __DIR__ . '/../library/Customsort/SortConfig.php';
require __DIR__ . '/../library/Customsort/DefaultSortPlugin.php';

use Icinga\Module\Customsort\DefaultSortPlugin;
use Icinga\Module\Customsort\SortConfig;
use Icinga\Web\Request;
use Icinga\Web\Url;
use GuzzleHttp\Psr7\ServerRequest;
use ipl\Orm\Common\SortUtil;

if (!function_exists('getallheaders')) {
    function getallheaders(): array { return []; }
}

class TestRequest extends Request
{
    public function getUrl()
    {
        return $this->url ??= Url::fromRequest([], $this);
    }
}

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

function requestFor(string $query = '', string $method = 'GET', string $action = 'services', string $accept = 'text/html'): TestRequest
{
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['QUERY_STRING'] = $query;
    $_SERVER['REQUEST_URI'] = '/icingaweb2/icingadb/host/' . $action . ($query === '' ? '' : '?' . $query);
    $_SERVER['HTTP_ACCEPT'] = $accept;
    $_SERVER['HTTP_HOST'] = 'localhost';
    $_SERVER['SERVER_PORT'] = '80';
    $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
    parse_str($query, $_GET);
    $_POST = $_COOKIE = $_FILES = [];
    $request = new TestRequest();
    $request->setModuleName('icingadb')->setControllerName('host')->setActionName($action);
    $request->setBaseUrl('/icingaweb2');
    $request->setPathInfo('/icingadb/host/' . $action);
    return $request;
}

$plugin = new DefaultSortPlugin(SortConfig::fromFile(__DIR__ . '/../config.ini.example'));
$raw = 'name=my%20host&service.name=foo%7Cbar&limit=25&offset=2';
$r = requestFor($raw);
$cached = $r->getUrl();
$plugin->routeShutdown($r);
$expected = $raw . '&sort=service.display_name%20asc';
check('service.display_name asc', $r->getQuery('sort'), 'default applied');
check($expected, $_SERVER['QUERY_STRING'], 'raw filter and pagination preserved');
check('/icingaweb2/icingadb/host/services?' . $expected, $r->getRequestUri(), 'Zend URI');
check($r->getRequestUri(), $_SERVER['REQUEST_URI'], 'server URI');
check('service.display_name asc', $cached->getParams()->get('sort'), 'cached URL');
check('service.display_name asc', Url::fromRequest([], $r)->getParams()->get('sort'), 'fresh URL');
$psr = ServerRequest::fromGlobals();
check('service.display_name asc', $psr->getQueryParams()['sort'], 'PSR-7 query');
check($expected, $psr->getUri()->getQuery(), 'PSR-7 URI');
check([['service.display_name', 'asc']], SortUtil::createOrderBy($psr->getQueryParams()['sort']), 'native ORM sort');
$plugin->routeShutdown($r);
check($expected, $_SERVER['QUERY_STRING'], 'idempotence');

foreach ([
    ['name=x&sort=service.display_name%20desc', 'GET', 'services', 'text/html', 'explicit descending'],
    ['name=x&sort=', 'GET', 'services', 'text/html', 'explicit empty'],
    ['name=x', 'POST', 'services', 'text/html', 'POST untouched'],
    ['name=x', 'GET', 'history', 'text/html', 'other action untouched'],
    ['name=x', 'GET', 'services', 'application/json', 'API untouched'],
    ['name=x&format=csv', 'GET', 'services', 'text/html', 'CSV untouched']
] as [$query, $method, $action, $accept, $label]) {
    $r = requestFor($query, $method, $action, $accept);
    $before = $_GET;
    $plugin->routeShutdown($r);
    check([$query, $before], [$_SERVER['QUERY_STRING'], $_GET], $label);
}

function nativeSort(TestRequest $request): string
{
    $control = \ipl\Web\Control\SortControl::create([
        'service.display_name' => 'Name',
        'service.state.severity desc,service.state.last_state_change desc' => 'Severity',
        'service.state.soft_state' => 'Current State',
        'service.state.last_state_change desc' => 'Last State Change'
    ]);
    $control->setDefault('service.state.severity desc,service.state.last_state_change desc');
    $control->handleRequest(ServerRequest::fromGlobals());
    return $control->getSort();
}

// Model the loader's GET navigation, explicit form selection and refresh URLs.
foreach ([
    ['name=x', false, 'service.display_name asc', 'initial AJAX navigation'],
    ['name=x', true, 'service.display_name asc', 'refresh of default URL'],
    ['name=x&sort=service.state.severity%20desc%2Cservice.state.last_state_change%20desc', false,
        'service.state.severity desc,service.state.last_state_change desc', 'manual severity'],
    ['name=x&sort=service.state.severity%20desc%2Cservice.state.last_state_change%20desc', true,
        'service.state.severity desc,service.state.last_state_change desc', 'refresh of manual severity'],
    ['name=x&sort=service.display_name%20desc', false, 'service.display_name desc', 'manual direction toggle'],
    ['name=x&sort=service.display_name%20desc', true, 'service.display_name desc', 'refresh of manual direction'],
    ['name=y', false, 'service.display_name asc', 'different host gets configured default'],
    ['name=x&sort=service.state.soft_state&limit=5', false, 'service.state.soft_state', 'history restores explicit sort']
] as [$query, $refresh, $expectedSort, $label]) {
    $r = requestFor($query);
    $_SERVER['HTTP_X_ICINGA_ACCEPT'] = 'text/html';
    $_SERVER['HTTP_X_ICINGA_CONTAINER'] = 'col2';
    if ($refresh) {
        $_SERVER['HTTP_X_ICINGA_AUTOREFRESH'] = '1';
    } else {
        unset($_SERVER['HTTP_X_ICINGA_AUTOREFRESH']);
    }
    $plugin->routeShutdown($r);
    check($expectedSort, nativeSort($r), $label);
}

$r = requestFor('name=x&(service.name=a|service.name=b)&service.name=c&service.name=d');
$before = $_SERVER['QUERY_STRING'];
$plugin->routeShutdown($r);
check($before . '&sort=service.display_name%20asc', $_SERVER['QUERY_STRING'], 'repeated and compound filter bytes');

$r = requestFor('name=x&%73ort=service.display_name%20desc');
$before = $_SERVER['QUERY_STRING'];
$plugin->routeShutdown($r);
check($before, $_SERVER['QUERY_STRING'], 'encoded explicit sort untouched');

echo "$count checks passed\n";
