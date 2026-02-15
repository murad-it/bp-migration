<?php

use Bitrix\Main\Application;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;

Loc::loadMessages(__FILE__);

class bp_migration extends CModule
{
    public function __construct()
    {
        $arModuleVersion = [];
        include __DIR__ . '/version.php';

        $this->MODULE_ID = 'bp.migration';
        $this->MODULE_VERSION = $arModuleVersion['VERSION'] ?? '1.0.0';
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'] ?? date('Y-m-d');

        $this->MODULE_NAME = 'Миграции бизнес-процессов';
        $this->MODULE_DESCRIPTION = 'Модуль для автоматизации миграций шаблонов бизнес-процессов в Битрикс24';

        $this->PARTNER_NAME = 'Murodjon';
        $this->PARTNER_URI = 'https://murodjon.com';
    }

    public function DoInstall()
    {
        if (!$this->checkDependencies()) {
            return false;
        }

        ModuleManager::registerModule($this->MODULE_ID);
        $this->installFiles();

        return true;
    }

    public function DoUninstall()
    {
        $this->unInstallFiles();
        ModuleManager::unRegisterModule($this->MODULE_ID);

        return true;
    }

    private function checkDependencies(): bool
    {
        if (!ModuleManager::isModuleInstalled('main')) {
            echo 'Ошибка: требуется модуль "main"';
            return false;
        }

        if (!ModuleManager::isModuleInstalled('crm')) {
            echo 'Ошибка: требуется модуль "crm"';
            return false;
        }

        if (!ModuleManager::isModuleInstalled('sprint.migration')) {
            echo 'Ошибка: требуется модуль "sprint.migration"';
            return false;
        }

        return true;
    }

    public function installFiles(): void
    {
        $documentRoot = Application::getDocumentRoot();

        CopyDirFiles(
            __DIR__ . '/files/migrations.cfg.php',
            $documentRoot . '/local/php_interface/migrations.cfg.php',
            true,
            true
        );
    }

    public function unInstallFiles(): void
    {
        DeleteDirFilesEx('/local/php_interface/migrations.cfg.php');
    }
}
