<?php

declare(strict_types=1);

namespace Bp\Migration\Helpers;

class TemplateBuilderHelper
{
    public static function getWorkflowTemplates(): array
    {
        $result = [];

        $templates = \CBPWorkflowTemplateLoader::GetList(
            ['ID' => 'ASC'],
            [],
            false,
            false,
            ['ID', 'NAME', 'ENTITY']
        );

        $titleMap = self::getTitleMap();

        while ($template = $templates->Fetch()) {
            $entity = (string)($template['ENTITY'] ?? '');
            if ($entity === '') {
                continue;
            }

            if (!isset($result[$entity])) {
                $result[$entity] = [
                    'title' => $titleMap[$entity] ?? $entity,
                    'items' => [],
                ];
            }

            $result[$entity]['items'][] = [
                'title' => (string)($template['NAME'] ?? ''),
                'value' => (string)($template['ID'] ?? ''),
            ];
        }

        return $result;
    }

    private static function getTitleMap(): array
    {
        return [
            'BizprocDocument' => 'Документы',
            'CRM' => 'CRM-процессы',
            'Lists' => 'Списки',
            'Tasks' => 'Задачи',
            'Disk' => 'Файлы',
            'Calendar' => 'Календарь',
            'IM' => 'Чаты и сообщения',
            'Sale' => 'Магазин',
            'RPA' => 'RPA-процессы',
            'Socialnetwork' => 'Группы и проекты',
            'Landing' => 'Сайты и лендинги',
            'Catalog' => 'Каталог товаров',
            'DocumentGenerator' => 'Генератор документов',
            'DocumentFlow' => 'Документооборот',
            'Sign' => 'Электронные подписи',
            'Meeting' => 'Совещания',
            'Subscription' => 'Подписки',
            'Support' => 'Техподдержка',
            'HR' => 'HR-процессы',
            'Finance' => 'Финансы',
            'Accounting' => 'Бухгалтерия',
            'Warehouse' => 'Складской учет',
            'Marketing' => 'Маркетинг',
        ];
    }
}
