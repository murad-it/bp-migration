<?php

declare(strict_types=1);

namespace Bp\Migration;

use Bitrix\Main\Engine\CurrentUser;
use Bp\Migration\Helpers\TemplateBuilderHelper;
use Sprint\Migration\VersionBuilder;

class WorkflowTemplateBuilder extends VersionBuilder
{
    protected function isBuilderEnabled()
    {
        return CurrentUser::get()->isAdmin();
    }

    protected function initialize()
    {
        $this->setTitle('Миграция шаблонов бизнес-процессов');
        $this->setDescription('Автоматизация миграции шаблонов бизнес-процессов в Битрикс24');
        $this->setGroup('CRM');
        $this->addVersionFields();
    }

    protected function execute()
    {
        $workflowTemplates = $this->addFieldAndReturn(
            'workflowTemplate',
            [
                'title' => 'Выберите шаблоны БП',
                'placeholder' => '',
                'width' => 250,
                'multiple' => 1,
                'items' => TemplateBuilderHelper::getWorkflowTemplates(),
                'value' => [],
            ]
        );

        if (!is_array($workflowTemplates) || $workflowTemplates === []) {
            $this->outError('Не выбраны шаблоны для миграции');
            return;
        }

        $workflowTemplateService = new WorkflowTemplate();
        $entities = [];

        foreach ($workflowTemplates as $templateId) {
            $templateId = (int)$templateId;
            if ($templateId <= 0) {
                $this->outError('Некорректный ID шаблона БП: ' . $templateId);
                continue;
            }

            $entity = $workflowTemplateService->exportWorkflowTemplateEntity($templateId);
            if ($entity === []) {
                $this->outError('Ошибка экспорта шаблона БП с ID: ' . $templateId);
                continue;
            }

            $entities[] = $entity;
        }

        if ($entities === []) {
            $this->outError('Нет данных для генерации migration-файла');
            return;
        }

        $this->createVersionFile(
            dirname(__DIR__) . '/templates/WorkflowTemplateEntities.php',
            ['entities' => $entities],
            false
        );
    }
}
