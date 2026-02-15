<?php

use Bitrix\Main\Loader;
use Bp\Migration\WorkflowTemplateBuilder;
use Sprint\Migration\VersionConfig;

$builders = VersionConfig::getDefaultBuilders();

if (Loader::includeModule('bp.migration')) {
    $builders['WorkflowTemplateBuilder'] = WorkflowTemplateBuilder::class;
}

return [
    'version_builders' => $builders,
];
