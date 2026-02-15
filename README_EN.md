# BP Migration — Business Process Template Migration Module for 1C-Bitrix (D7)

Production-focused module for migrating Bitrix business process templates via `sprint.migration`.

Core guarantee: `down` performs **rollback to the previous template version**, not a blind delete.

---

## What the Module Solves

- Export selected BP templates into migration versions
- Import templates on target environments
- Roll back to the previous state in `down`
- Replace environment-dependent entities (users, groups, iblocks, departments)

---

## Architecture

```text
Sprint Migration Builder -> WorkflowTemplateBuilder -> WorkflowTemplate -> CBPWorkflowTemplateLoader
```

Layers:

- `WorkflowTemplateBuilder` — builds migration versions from selected templates
- `WorkflowTemplate` — export/import/replace/delete operations
- `templates/WorkflowTemplateEntities.php` — generated migration `up/down` runtime
- `install/files/migrations.cfg.php` — custom builder registration for sprint.migration

---

## Folder Structure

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

---

## Rollback Model (`up/down`)

### `up`

1. Export current template state (backup) on target environment.
2. Import new template payload.
3. Persist backup to `/bitrix/tmp` for rollback.

### `down`

1. Load saved backup.
2. If backup exists: restore previous template version.
3. If backup does not exist (template was created in `up`): delete created template.

This behavior is safe for production rollback scenarios.

---

## Department Mapping via Company Structure

Department mapping is resolved from company structure sections, not from user groups.

Implementation details:

- source: structure iblock sections (`SectionTable`)
- code priority: `XML_ID`, fallback to `CODE`
- token pattern: `group_d_{ID}` <-> `IMPORT_DEPARTMENT_CODE_{XML_ID|CODE}`

---

## Installation

1. Place module into `local/modules/bp.migration`.
2. Install via Bitrix admin panel.
3. Ensure dependencies are installed:
   - `crm`
   - `sprint.migration`

Installation copies `migrations.cfg.php` into `local/php_interface/migrations.cfg.php`.

---

## Reliability Notes

- `migrations.cfg.php` is fail-soft: no hard exception if module is not loaded.
- export/import pipeline has defensive guards for invalid compressed/serialized payload.
- module version is loaded from `install/version.php`.

---

## Tests

### PHP lint

```bash
rg --files /Users/murodjontoshpulotov/Sites/portal/local/modules/bp.migration | rg '\\.php$' | xargs -n1 php -l
```

### Rollback smoke test

```bash
php /Users/murodjontoshpulotov/Sites/portal/local/modules/bp.migration/tests/workflow_template_rollback_test.php
```

Covers:

- backup/restore for existing template
- fallback delete for template created in `up`

---

## Pre-Prod Checklist

1. Generate migration via custom builder.
2. Run `up` on staging and validate BP templates.
3. Run `down` and verify full rollback.
4. Check `/log/migration.log` and PHP logs for runtime errors.

---

## Author

Murad  
Telegram: [@murad_pro_it](https://t.me/murad_pro_it) <br>
Instagram: [@murad__it](https://www.instagram.com/murad__it)
