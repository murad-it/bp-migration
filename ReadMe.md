# BP Migration — миграции шаблонов бизнес-процессов для Битрикс24

English version: `README_EN.md`

Документация по модулю `bp.migration` в подходе, аналогичном статье на Habr:
[Миграции шаблонов бизнес-процессов для Битрикс24. Вот что для этого нужно](https://habr.com/ru/companies/ibs/articles/788566/).

## Зачем нужен модуль

Стандартный экспорт/импорт шаблонов БП неудобен для командной разработки:

1. Перенос выполняется вручную для каждого шаблона.
2. В шаблонах используются ID сущностей, которые на разных контурах отличаются.

`bp.migration` решает эту задачу через `sprint.migration`:

1. Шаблоны БП переносятся как обычные migration-версии.
2. Привязки к сущностям заменяются по токенам (`ID <-> CODE`).
3. `down` выполняет откат к предыдущей версии, а не только удаление.

## Концепция решения

```text
Sprint Migration Builder -> WorkflowTemplateBuilder -> WorkflowTemplate -> CBPWorkflowTemplateLoader
```

Модуль разделен на 3 блока:

1. Регистрация собственного builder для `sprint.migration`.
2. Вспомогательная логика экспорта/импорта шаблонов и замен переменных.
3. Генерация migration-файла с корректным `up/down`.

## Что делает модуль

1. Показывает список шаблонов БП в builder-форме.
2. Экспортирует выбранные шаблоны в migration-версию.
3. На `up` импортирует новые версии шаблонов.
4. На `up` сохраняет backup текущего состояния шаблонов.
5. На `down` восстанавливает backup.
6. Если backup отсутствует, удаляет шаблон, созданный в `up`.

## Структура модуля

```text
local/modules/bp.migration
|
|-- install/
|   |-- files/
|   |   `-- migrations.cfg.php
|   |-- index.php
|   `-- version.php
|
|-- lib/
|   |-- WorkflowTemplate.php
|   |-- WorkflowTemplateBuilder.php
|   `-- helpers/
|       `-- TemplateBuilderHelper.php
|
|-- templates/
|   `-- WorkflowTemplateEntities.php
|
|-- tests/
|   `-- workflow_template_rollback_test.php
|
|-- ReadMe.md
`-- README_EN.md
```

## Ключевые сущности и замены

В шаблонах используются системные префиксы:

- `user_`
- `iblock_`
- `group_g_`
- `group_d_`

Для миграции используются import-префиксы:

- `IMPORT_USER_LOGIN_`
- `IMPORT_IBLOCK_CODE_`
- `IMPORT_GROUP_CODE_`
- `IMPORT_DEPARTMENT_CODE_`

## Сопоставление департаментов

Департаменты сопоставляются через структуру компании, не через группы пользователей:

1. Ищутся structure-iblock'и.
2. Берутся активные разделы (`SectionTable`).
3. Код департамента определяется как `XML_ID`, fallback — `CODE`.
4. Формируется карта `group_d_{ID} <-> IMPORT_DEPARTMENT_CODE_{XML_ID|CODE}`.

## Rollback-модель (`up/down`)

### `up`

1. Перед импортом новой версии экспортируется текущий шаблон как backup.
2. Новая версия шаблона импортируется.
3. Backup сохраняется во временный файл (`/bitrix/tmp`).

### `down`

1. Загружается backup.
2. Если backup найден, шаблон восстанавливается в предыдущее состояние.
3. Если backup не найден, созданный шаблон удаляется.

## Установка

1. Разместить модуль в `local/modules/bp.migration`.
2. Установить модуль в админке Bitrix.
3. Проверить зависимости:
   - `crm`
   - `sprint.migration`

Во время установки копируется файл:

- `install/files/migrations.cfg.php` -> `local/php_interface/migrations.cfg.php`

## Интеграция со sprint.migration

`migrations.cfg.php` добавляет кастомный builder к дефолтным builder'ам.

Поведение fail-soft:

1. Если `bp.migration` не подключен, `sprint.migration` не падает.
2. Кастомный builder просто не регистрируется.

## Тестирование

### Линт

```bash
rg --files /Users/murodjontoshpulotov/Sites/portal/local/modules/bp.migration | rg '\\.php$' | xargs -n1 php -l
```

### Rollback smoke test

```bash
php /Users/murodjontoshpulotov/Sites/portal/local/modules/bp.migration/tests/workflow_template_rollback_test.php
```

Покрывает:

1. Backup/restore для существующего шаблона.
2. Fallback delete для шаблона, созданного в `up`.

## Ограничения

1. Для корректной миграции департаментов структура компании должна быть заполнена (`XML_ID`/`CODE`).
2. Backup rollback хранится во временном файле и привязан к классу migration-версии.
3. Для CLI-прогона нужен исправный bootstrap Bitrix окружения.

## Pre-Prod checklist

1. Сгенерировать migration через builder.
2. Выполнить `up` на staging.
3. Проверить работу шаблонов БП.
4. Выполнить `down`.
5. Убедиться, что состояние вернулось к исходному.
6. Проверить логи и отсутствие PHP ошибок.

## Автор

Murad  
Telegram: [@murad_pro_it](https://t.me/murad_pro_it)
<br>
Instagram: [@murad__it](https://www.instagram.com/murad__it)
# bp-migration
