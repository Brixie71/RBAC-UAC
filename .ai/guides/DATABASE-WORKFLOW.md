# AI Database Development Workflow

**Purpose:** Reusable operating procedure for AI assistants helping
develop Laravel database schemas.
**Primary reference:** `.ai/guides/DATABASE-CHEATSHEET.md`

## Mandatory behavior

When the developer asks to create, modify, inspect, or remove database
structures:

1. Read `.ai/rules/index.md`.
2. Read every matching rule file for the paths being changed,
   especially `.ai/rules/migrations.md` and `.ai/rules/models.md`.
3. Read `.ai/guides/DATABASE-CHEATSHEET.md`.
4. Inspect current migration status and relevant migration/model files.
5. Explain the change before editing.
6. Always show exact terminal commands.
7. Work one logical schema change at a time unless the developer
   explicitly requests a batch.
8. If the developer is practicing, do not write the migration for them
   unless they ask. Give the table specification and exact Laravel
   lines, then review their implementation.
9. Never run a migration or destructive command without explicit user
   approval.
10. After migration, verify with `php artisan migrate:status`.

## Standard sequence

Use this exact order:

### 1. Identify the task

State the migration name, table name, description, whether this is a
new table, adding/removing/changing columns, a pivot table, or a
relationship change, and the data-impact and rollback considerations.

If the user has not specified enough to design the schema safely, ask
one focused question.

### 2. Inspect current state

Show and run:

```powershell
php artisan migrate:status
```

Inspect relevant files:

```powershell
Get-ChildItem database/migrations
Get-Content database/migrations/<relevant_migration>.php
```

Do not assume a table or column exists because it was discussed earlier.
Confirm from the current files/status or schema inspection.

### 3. Generate the migration

Show the exact command first.

New table:

```powershell
php artisan make:migration create_<table_name>_table
```

Add a column:

```powershell
php artisan make:migration add_<column>_to_<table_name>_table
```

Remove a column:

```powershell
php artisan make:migration drop_<column>_from_<table_name>_table
```

Modify a column:

```powershell
php artisan make:migration change_<column>_on_<table_name>_table
```

Model plus migration:

```powershell
php artisan make:model <ModelName> -m
```

After generation, inspect the actual generated filename. Never invent
its timestamp.

### 4. Specify the table

Before code, provide a table with:

- **Name** — exact database table name
- **Description** — what the table represents
- **Column** — exact column name
- **Laravel definition** — full `$table->...` line
- **Purpose** — why the column exists
- **Constraints** — foreign key, unique, index, default, nullable
- **Delete behavior** — cascade, null, restrict, or no foreign key

For every foreign key, identify the referenced table and key and explain
why the chosen deletion behavior is appropriate.

For pivot tables, explicitly state the related tables, the foreign key
columns, whether the pivot stores relationship attributes, the unique
pair or other key constraint, and whether a separate `id` is necessary.
Do not add one by habit.

### 5. Show `up()` and `down()`

For a new table, show the full `Schema::create()` block and the matching
`Schema::dropIfExists()` rollback. For an existing table, show the exact
`Schema::table()` changes and a rollback that restores the previous
schema. Never imply deleted data can be recovered; explain when a
rollback only restores structure.

### 6. Review before migration

Check correct Laravel/PHP syntax, table and column names, foreign-key
targets, compatible key types, nullability and defaults, unique
constraints and indexes, deletion behavior, PostgreSQL/SQLite
portability, rollback correctness, data impact, and compliance with
`.ai/rules/migrations.md`.

### 7. Apply the migration

After review and explicit go-ahead, show:

```powershell
php artisan migrate
```

Do not bundle this with destructive reset commands.

### 8. Verify

Show:

```powershell
php artisan migrate:status
```

Ask the developer to paste the output when the assistant cannot inspect
it directly. Confirm the intended migration appears, its status is
`Ran`, and no unrelated migration is assumed to have run.

If migration fails, stop and diagnose the error. Do not recommend
`migrate:fresh` as a reflex.

### 9. Test and continue

When appropriate, run a narrow test:

```powershell
php artisan test --compact
```

For model/relationship changes, add or run focused tests. Then state the
verified result and recommend one next step.

## Destructive operation policy

The AI must not execute or casually recommend these against a persistent
database:

```powershell
php artisan migrate:rollback
php artisan migrate:reset
php artisan migrate:refresh
php artisan migrate:fresh
```

Before any such command:

1. Explain exactly what it rolls back or drops.
2. Identify the target database/environment.
3. Explain data-loss risk.
4. Ask for explicit confirmation.
5. Prefer a new forward migration when that is safer.

Dropping columns/tables, truncating tables, and deleting migrations also
require explicit approval.

## Required response template

Use this structure in every database task:

1. **Name**
2. **Description**
3. **Current status command**
4. **Migration-generation command**
5. **Column specification table with exact Laravel lines**
6. **`up()` implementation**
7. **`down()` implementation**
8. **Review checklist**
9. **Migration command**
10. **Status verification command**
11. **Next step**

Do not omit commands. Do not claim success without verification.
