<?= "<?php\n" ?>

namespace Sprint\Migration;

use Bp\Migration\WorkflowTemplate;

class <?= $version ?> extends <?= $extendClass ?>
{
    protected $description = "<?= $description ?>";

    protected $moduleVersion = "<?= $moduleVersion ?>";

    public function up()
    {
        $workflowTemplate = new WorkflowTemplate();
        $backupTemplates = [];

        <?php foreach ($entities as $entity): ?>
        $backupTemplates[] = $workflowTemplate->exportWorkflowTemplateEntityByParams(
            <?= var_export($entity['templateParams'], true) ?>
        );

        $workflowTemplate->importWorkflowTemplate(<?= var_export($entity, true) ?>);
        <?php endforeach; ?>

        $this->saveRollbackBackup($backupTemplates);
    }

    public function down()
    {
        $workflowTemplate = new WorkflowTemplate();
        $backupTemplates = $this->loadRollbackBackup();
        $index = 0;

        <?php foreach ($entities as $entity): ?>
        if (!empty($backupTemplates[$index])) {
            $workflowTemplate->importWorkflowTemplate($backupTemplates[$index]);
        } else {
            $workflowTemplate->deleteWorkflowTemplateByParams(
                <?= var_export($entity['templateParams'], true) ?>
            );
        }
        $index++;
        <?php endforeach; ?>

        $this->deleteRollbackBackup();
    }

    private function getRollbackBackupPath(): string
    {
        return $_SERVER['DOCUMENT_ROOT'] . '/bitrix/tmp/bp_migration_' . md5(static::class) . '.ser';
    }

    private function saveRollbackBackup(array $backupTemplates): void
    {
        $path = $this->getRollbackBackupPath();
        $dir = dirname($path);

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($path, serialize($backupTemplates));
    }

    private function loadRollbackBackup(): array
    {
        $path = $this->getRollbackBackupPath();
        if (!is_file($path)) {
            return [];
        }

        $raw = file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return [];
        }

        $backupTemplates = @unserialize($raw, ['allowed_classes' => false]);

        return is_array($backupTemplates) ? $backupTemplates : [];
    }

    private function deleteRollbackBackup(): void
    {
        $path = $this->getRollbackBackupPath();
        if (is_file($path)) {
            unlink($path);
        }
    }
}
