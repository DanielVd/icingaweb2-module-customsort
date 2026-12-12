<?php

// SPDX-License-Identifier: GPL-3.0-or-later

namespace Icinga\Module\Customsort\Controllers;

use Icinga\Module\Customsort\Forms\SettingsForm;
use Icinga\Web\Controller\ModuleActionController;

class ConfigController extends ModuleActionController
{
    public function settingsAction()
    {
        $this->assertPermission('config/modules');
        $this->view->tabs = $this->Module()->getConfigTabs()->activate('settings');
        $form = new SettingsForm();
        $form->setConfigPath($this->Module()->getConfigDir() . '/config.ini');
        $form->setRedirectUrl('customsort/config/settings');
        $form->handleRequest();
        $this->view->form = $form;
    }
}
