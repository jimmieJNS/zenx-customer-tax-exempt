<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    protected function executeInstall()
    {
        global $db, $sniffer;
        if (!$sniffer->field_exists(TABLE_CUSTOMERS, 'customers_tax_exempt')) {
            $db->Execute("ALTER TABLE " . TABLE_CUSTOMERS . " ADD customers_tax_exempt TEXT NULL");
        }
        parent::executeInstall();
    }
    // Uninstall intentionally keeps customers_tax_exempt column/data.
    protected function executeUpgrade($oldVersion)
    {
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
    }
}
