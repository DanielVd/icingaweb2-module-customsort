<?php

// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Customsort;

final class SortSettings
{
    public const VIEWS = [
        'host_services' => ['icingadb/host/services', 'Host Details - Services', [
            'name' => ['Name', 'service.display_name'],
            'severity' => ['Severity', 'service.state.severity', 'service.state.last_state_change desc'],
            'state' => ['Current State', 'service.state.soft_state'],
            'change' => ['Last State Change', 'service.state.last_state_change']
        ]],
        'hosts' => ['icingadb/hosts', 'Hosts', [
            'name' => ['Name', 'host.display_name'],
            'severity' => ['Severity', 'host.state.severity', 'host.state.last_state_change desc'],
            'state' => ['Current State', 'host.state.soft_state'],
            'change' => ['Last State Change', 'host.state.last_state_change']
        ]],
        'services' => ['icingadb/services', 'Services', [
            'name' => ['Name', 'service.display_name'],
            'severity' => ['Severity', 'service.state.severity', 'service.state.last_state_change desc'],
            'state' => ['Current State', 'service.state.soft_state'],
            'change' => ['Last State Change', 'service.state.last_state_change'],
            'host' => ['Host', 'host.display_name']
        ]],
        'hostgroups' => ['icingadb/hostgroups', 'Host Groups', [
            'name' => ['Name', 'display_name'],
            'severity' => ['Severity', 'hosts_severity', 'display_name'],
            'total' => ['Total Hosts', 'hosts_total']
        ]],
        'servicegroups' => ['icingadb/servicegroups', 'Service Groups', [
            'name' => ['Name', 'display_name'],
            'severity' => ['Severity', 'services_severity', 'display_name'],
            'total' => ['Total Services', 'services_total']
        ]]
    ];

    public static function specification(array $choices, string $choice, string $direction): ?string
    {
        if ($choice === 'native') {
            return null;
        }
        if (!isset($choices[$choice]) || !in_array($direction, ['asc', 'desc'], true)) {
            throw new \InvalidArgumentException('Invalid sort selection');
        }

        $option = $choices[$choice];
        return $option[1] . ' ' . $direction . (isset($option[2]) ? ',' . $option[2] : '');
    }

    public static function selection(array $choices, ?string $sort): array
    {
        if ($sort === null) {
            return ['native', 'asc'];
        }
        $normalize = static fn ($value) => implode(',', array_map(static function ($part) {
            $part = strtolower(preg_replace('/[ \t]+/', ' ', trim($part)));
            return str_contains($part, ' ') ? $part : $part . ' asc';
        }, explode(',', $value)));
        foreach ($choices as $key => $option) {
            foreach (['asc', 'desc'] as $direction) {
                if ($normalize($sort) === $normalize(self::specification($choices, $key, $direction))) {
                    return [$key, $direction];
                }
            }
        }

        return ['custom', 'asc'];
    }
}
