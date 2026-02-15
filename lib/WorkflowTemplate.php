<?php

declare(strict_types=1);

namespace Bp\Migration;

use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\SectionTable;
use Bitrix\Main\GroupTable;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UserTable;

class WorkflowTemplate
{
    private array $replace = [];

    private string $prefixUserLogin = 'IMPORT_USER_LOGIN_';
    private string $prefixIblockCode = 'IMPORT_IBLOCK_CODE_';
    private string $prefixGroupCode = 'IMPORT_GROUP_CODE_';
    private string $prefixDepartmentCode = 'IMPORT_DEPARTMENT_CODE_';

    public function exportWorkflowTemplateEntity(int $templateId): array
    {
        $this->replace = $this->getParamsForReplace(true);

        $exportTemplate = \CBPWorkflowTemplateLoader::exportTemplate($templateId);
        if (!is_string($exportTemplate) || $exportTemplate === '') {
            return [];
        }

        $uncompressed = gzuncompress($exportTemplate);
        if (!is_string($uncompressed) || $uncompressed === '') {
            return [];
        }

        $templateData = @unserialize($uncompressed, ['allowed_classes' => false]);
        if (!is_array($templateData)) {
            return [];
        }

        return $this->recursivelyVariableReplace([
            'templateParams' => $this->getInfoAboutTemplateById($templateId),
            'templateData' => $templateData,
        ]);
    }

    public function exportWorkflowTemplateEntityByParams(array $params): array
    {
        $templateInfo = $this->getInfoAboutTemplateByParams(
            $this->normalizeTemplateParamsForLookup($params)
        );
        if (empty($templateInfo['ID'])) {
            return [];
        }

        return $this->exportWorkflowTemplateEntity((int)$templateInfo['ID']);
    }

    public function importWorkflowTemplate(array $template): void
    {
        $this->replace = $this->getParamsForReplace(false);
        $template = $this->recursivelyVariableReplace($template, false);

        $templateData = gzcompress(serialize($template['templateData']));
        $templateInfo = $this->getInfoAboutTemplateByParams($template['templateParams']);

        if (!empty($templateInfo)) {
            \CBPWorkflowTemplateLoader::importTemplate(
                (int)$templateInfo['ID'],
                $templateInfo['DOCUMENT_TYPE'],
                (int)$templateInfo['AUTO_EXECUTE'],
                (string)$template['templateParams']['NAME'],
                (string)$template['templateParams']['DESCRIPTION'],
                $templateData
            );
            return;
        }

        \CBPWorkflowTemplateLoader::importTemplate(
            0,
            $template['templateParams']['DOCUMENT_TYPE'],
            (int)$template['templateParams']['AUTO_EXECUTE'],
            (string)$template['templateParams']['NAME'],
            (string)$template['templateParams']['DESCRIPTION'],
            $templateData
        );
    }

    public function deleteWorkflowTemplateByParams(array $params): void
    {
        $templateInfo = $this->getInfoAboutTemplateByParams(
            $this->normalizeTemplateParamsForLookup($params)
        );
        if (empty($templateInfo['ID'])) {
            return;
        }

        \CBPWorkflowTemplateLoader::Delete((int)$templateInfo['ID']);
    }

    protected function getInfoAboutTemplateById(int $templateId): array
    {
        $template = \CBPWorkflowTemplateLoader::GetList(
            [],
            ['ID' => $templateId],
            false,
            false,
            ['ID', 'MODULE_ID', 'ENTITY', 'DOCUMENT_TYPE', 'NAME', 'DESCRIPTION', 'AUTO_EXECUTE']
        )->Fetch();

        return is_array($template) ? $template : [];
    }

    protected function getInfoAboutTemplateByParams(array $params): array
    {
        $template = \CBPWorkflowTemplateLoader::GetList(
            [],
            [
                'MODULE_ID' => $params['MODULE_ID'] ?? '',
                'ENTITY' => $params['ENTITY'] ?? '',
                'DOCUMENT_TYPE' => $params['DOCUMENT_TYPE'] ?? '',
                'NAME' => $params['NAME'] ?? '',
            ],
            false,
            false,
            ['ID', 'MODULE_ID', 'ENTITY', 'DOCUMENT_TYPE', 'NAME', 'DESCRIPTION', 'AUTO_EXECUTE']
        )->Fetch();

        return is_array($template) ? $template : [];
    }

    private function getParamsForReplace(bool $isExport): array
    {
        $replace = [];
        $replace = array_merge(
            $replace,
            $this->getUsersForImport('user_', $this->prefixUserLogin, $isExport),
            $this->getIblocksForImport('iblock_', $this->prefixIblockCode, $isExport),
            $this->getGroupsForImport('group_g_', $this->prefixGroupCode, $isExport),
            $this->getDepartmentsForImport('group_d_', $this->prefixDepartmentCode, $isExport)
        );

        return $replace;
    }

    private function getUsersForImport(string $prefixId, string $prefixCode, bool $groupById): array
    {
        $query = UserTable::query();
        $query->addSelect('ID')->addSelect('LOGIN')->addFilter('ACTIVE', 'Y');

        $usersResult = $query->exec();
        $users = [];

        while ($user = $usersResult->fetch()) {
            $login = trim((string)($user['LOGIN'] ?? ''));
            if ($login === '') {
                continue;
            }

            $users[$groupById ? $prefixId . $user['ID'] : $prefixCode . $login] =
                $groupById ? $prefixCode . $login : $prefixId . $user['ID'];
        }

        return $users;
    }

    private function getIblocksForImport(string $prefixId, string $prefixCode, bool $groupById): array
    {
        $result = IblockTable::getList([
            'select' => ['ID', 'CODE'],
            'filter' => ['ACTIVE' => 'Y'],
        ]);

        $iblocks = [];
        while ($iblock = $result->fetch()) {
            $code = trim((string)($iblock['CODE'] ?? ''));
            if ($code === '') {
                continue;
            }

            $iblocks[$groupById ? $prefixId . $iblock['ID'] : $prefixCode . $code] =
                $groupById ? $prefixCode . $code : $prefixId . $iblock['ID'];
        }

        return $iblocks;
    }

    private function getGroupsForImport(string $prefixId, string $prefixCode, bool $groupById): array
    {
        $result = GroupTable::getList([
            'select' => ['ID', 'STRING_ID'],
            'filter' => ['ACTIVE' => 'Y'],
        ]);

        $groups = [];
        while ($group = $result->fetch()) {
            $groupCode = trim((string)($group['STRING_ID'] ?? ''));
            if ($groupCode === '') {
                continue;
            }

            $groups[$groupById ? $prefixId . $group['ID'] : $prefixCode . $groupCode] =
                $groupById ? $prefixCode . $groupCode : $prefixId . $group['ID'];
        }

        return $groups;
    }

    private function getDepartmentsForImport(string $prefixId, string $prefixCode, bool $groupById): array
    {
        $structureIblockIds = $this->getStructureIblockIds();
        if ($structureIblockIds === []) {
            return [];
        }

        $result = SectionTable::getList([
            'select' => ['ID', 'IBLOCK_ID', 'CODE', 'XML_ID'],
            'filter' => [
                '=IBLOCK_ID' => $structureIblockIds,
                '=ACTIVE' => 'Y',
            ],
        ]);

        $departments = [];
        while ($department = $result->fetch()) {
            $departmentCode = $this->getDepartmentCode($department);
            if ($departmentCode === '') {
                continue;
            }

            $departments[$groupById ? $prefixId . $department['ID'] : $prefixCode . $departmentCode] =
                $groupById ? $prefixCode . $departmentCode : $prefixId . $department['ID'];
        }

        return $departments;
    }

    private function getDepartmentCode(array $department): string
    {
        $xmlId = trim((string)($department['XML_ID'] ?? ''));
        if ($xmlId !== '') {
            return $xmlId;
        }

        return trim((string)($department['CODE'] ?? ''));
    }

    private function getStructureIblockIds(): array
    {
        $result = IblockTable::getList([
            'select' => ['ID', 'CODE', 'IBLOCK_TYPE_ID'],
            'filter' => ['=ACTIVE' => 'Y'],
        ]);

        $iblockIds = [];
        while ($iblock = $result->fetch()) {
            $code = strtolower((string)($iblock['CODE'] ?? ''));
            $typeId = strtolower((string)($iblock['IBLOCK_TYPE_ID'] ?? ''));

            if ($typeId === 'structure' || $code === 'departments' || str_contains($code, 'structure')) {
                $iblockIds[] = (int)$iblock['ID'];
            }
        }

        return array_values(array_unique($iblockIds));
    }

    public function recursivelyVariableReplace(array $data, bool $isExport = true): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->recursivelyVariableReplace($value, $isExport);
                continue;
            }

            if (is_string($value)) {
                $data[$key] = $this->replaceAll($value);
            }
        }

        if (
            ($data['Type'] ?? null) === 'StartWorkflowActivity'
            && isset($data['Properties'])
            && is_array($data['Properties'])
        ) {
            if ($isExport) {
                if (!empty($data['Properties']['TemplateId'])) {
                    $data['Properties']['IMPORT_WORKFLOW_TEMPLATE'] =
                        $this->getInfoAboutTemplateById((int)$data['Properties']['TemplateId']);
                }

                return $data;
            }

            if (empty($data['Properties']['IMPORT_WORKFLOW_TEMPLATE'])) {
                return $data;
            }

            $templateParams = $this->getInfoAboutTemplateByParams(
                $data['Properties']['IMPORT_WORKFLOW_TEMPLATE']
            );

            if (!$templateParams) {
                throw new \RuntimeException(
                    Loc::getMessage('WORKFLOW_TEMPLATE_ERROR_VARIABLE_NOT_FOUND')
                    . json_encode($data['Properties']['IMPORT_WORKFLOW_TEMPLATE'])
                );
            }

            $data['Properties']['TemplateId'] = $templateParams['ID'];
            unset($data['Properties']['IMPORT_WORKFLOW_TEMPLATE']);
        }

        return $data;
    }

    private function replaceAll(string $value): string
    {
        return str_replace(array_keys($this->replace), array_values($this->replace), $value);
    }

    private function normalizeTemplateParamsForLookup(array $params): array
    {
        $this->replace = $this->getParamsForReplace(false);

        return $this->recursivelyVariableReplace($params, false);
    }
}
