<?php

// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Customsort\Forms;

use Icinga\Application\Config;
use Icinga\Module\Customsort\SortConfig;
use Icinga\Module\Customsort\SortSettings;
use Icinga\Web\Form;
use Icinga\Web\Notification;

class SettingsForm extends Form
{
    private string $path;

    public function init()
    {
        $this->setName('customsort-settings');
        $this->setSubmitLabel($this->translate('Save Changes'));
    }

    public function setConfigPath(string $path): void
    {
        $this->path = $path;
    }

    public function createElements(array $formData)
    {
        $config = SortConfig::fromFile($this->path);
        foreach (SortSettings::VIEWS as $key => [$route, $label, $choices]) {
            $parts = explode('/', $route);
            $current = $config->getDefault($parts[0], $parts[1], $parts[2] ?? 'index');
            [$choice, $direction] = SortSettings::selection($choices, $current);
            $options = ['native' => $this->translate('Native default')];
            foreach ($choices as $id => $option) {
                $options[$id] = $this->translate($option[0]);
            }
            if ($choice === 'custom') {
                $options['custom'] = $this->translate('Keep custom: ') . $current;
            }
            $this->addElement('select', $key, [
                'label' => $this->translate($label),
                'multiOptions' => $options,
                'value' => $choice,
                'required' => true
            ]);
            $this->addElement('select', $key . '_direction', [
                'label' => $this->translate('Direction'),
                'multiOptions' => [
                    'asc' => $this->translate('Ascending'),
                    'desc' => $this->translate('Descending')
                ],
                'value' => $direction,
                'required' => true
            ]);
        }
    }

    public function onSuccess()
    {
        try {
            $config = Config::fromIni($this->path);
            $effective = SortConfig::fromFile($this->path);
            foreach (SortSettings::VIEWS as $key => [$route, $label, $choices]) {
                $choice = $this->getValue($key);
                $direction = $this->getValue($key . '_direction');
                if ($choice === 'custom') {
                    continue;
                }

                $parts = explode('/', $route);
                $current = $effective->getDefault($parts[0], $parts[1], $parts[2] ?? 'index');
                if (SortSettings::selection($choices, $current) === [$choice, $direction]) {
                    continue;
                }

                $sort = SortSettings::specification($choices, $choice, $direction);
                // Replace both supported spellings of an index route without losing other directives.
                $aliases = count($parts) === 2 ? [$route, $route . '/index'] : [$route];
                foreach ($aliases as $alias) {
                    if ($config->hasSection($alias)) {
                        $section = $config->getSection($alias)->toArray();
                        unset($section['sort']);
                        if ($section === []) {
                            $config->removeSection($alias);
                        } else {
                            $config->setSection($alias, $section);
                        }
                    }
                }
                if ($sort !== null) {
                    $section = $config->getSection($route)->toArray();
                    $section['sort'] = $sort;
                    $config->setSection($route, $section);
                }
            }
            $config->saveIni();
        } catch (\Exception $e) {
            $this->addError($this->translate('Unable to save the configuration: ') . $e->getMessage());
            return false;
        }
        Notification::success($this->translate('Configuration saved successfully'));
        return true;
    }
}
