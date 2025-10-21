# GitHub Copilot Prompts - School Entity Implementation (17 Blocks)

> **Instructions:** Copy each prompt block into GitHub Copilot Chat one at a time. Wait for generation, review the output, get approval, then proceed to the next block.

---

## 📋 Pre-Requirements Checklist

Before starting, ensure you have:
- [ ] `docs/ARCHITECTURE.md` - Read and understood
- [ ] `docs/BUILD_WORKFLOW.md` - Reviewed creation order
- [ ] `docs/templates/SCHEMA_TEMPLATE.txt` - Reference available
- [ ] MoonShine 3.x installed and configured
- [ ] Database connection configured in `.env`

---

## BLOCK 1: Schema Specification

### Prompt:
```
Create a schema specification file following the DDD architecture guidelines.

Requirements:
- File location: `docs/specs/school.txt`
- Format: Plain text (not markdown)
- Include all fields from the School entity requirements
- Add UI_GROUPS section with 4 groups: Identity, Contact & Location, Geographic Coordinates, Audit Trail
- Reference: See `docs/templates/SCHEMA_TEMPLATE.txt` for format

Entity Details:
- Table: schools
- Fields: id, school_no (unique), school_census_no (unique), school_name_en, school_name_ta, school_name_si, school_type (enum), school_category (enum), division, zone, district, province, address, phone, email, website, geo_lat, geo_lng, school_map_url, logo_path, status, audit columns (created_by, updated_by, deleted_by), timestamps, soft deletes
- Enums: school_type ('government', 'private', 'semi_government', 'international'), school_category ('1AB', '1C', 'Type2', 'Type3'), status ('active', 'inactive', 'closed')
- Indexes: unique on school_no and school_census_no, index on school_type, school_category, status, district, province
- Foreign keys: created_by, updated_by, deleted_by → users.id (SET NULL)

Follow the exact format from SCHEMA_TEMPLATE.txt.
```

**✅ Checkpoint:** Review generated `docs/specs/school.txt`. Verify format matches template. Get approval before proceeding.

---

## BLOCK 2: Database Migration

### Prompt:
```
Generate a Laravel migration for the schools table based on the specification.

Requirements:
- Read schema from: `docs/specs/school.txt`
- File: `database/migrations/YYYY_MM_DD_HHMMSS_create_schools_table.php`
- Use proper data types: string, text, enum, decimal(10,8) for coordinates, unsignedBigInteger for FKs
- Add ALL indexes explicitly (unique, index)
- Add ALL foreign keys with proper cascading/set null
- Include soft deletes
- Add timestamps
- Use UTF8MB4 encoding

Critical:
- Enums must match spec exactly
- Unique indexes on school_no and school_census_no
- Foreign keys must use SET NULL for audit columns
```

**✅ Checkpoint:** Review migration file. Run `php artisan migrate --pretend` to check SQL. Get approval before running actual migration.

---

## BLOCK 3: Eloquent Model

### Prompt:
```
Create an Eloquent model for School following DDD principles.

Requirements:
- File: `app/Models/School.php`
- Reference schema: `docs/specs/school.txt`
- Include: SoftDeletes trait
- Define $fillable array with ALL fields except id, timestamps, deleted_at
- Define $casts array for: enums (school_type, school_category, status), decimals (geo_lat, geo_lng), dates
- Add relationships: createdBy(), updatedBy(), deletedBy() → belongsTo User
- NO business logic in model (data access only)
- Add PHPDoc blocks for properties

Follow Laravel 11 conventions. Keep model clean and focused on data access only.
```

**✅ Checkpoint:** Review model structure. Verify $fillable, $casts, relationships. Get approval before seeding.

---

## BLOCK 4: Database Seeder

### Prompt:
```
Create a seeder for the schools table with realistic sample data.

Requirements:
- File: `database/seeders/SchoolSeeder.php`
- Generate 10 sample schools
- Include: Mix of school_types and school_categories
- Use: Realistic Sri Lankan school data (districts, provinces, zones)
- Vary: Status (mostly active, some inactive)
- Include: Multi-language names (English, Tamil, Sinhala)
- Add: Realistic coordinates for Sri Lanka
- Set: created_by and updated_by to user ID 1 (assume admin exists)

Data should be diverse and representative of different school types in Sri Lanka.
```

**✅ Checkpoint:** Review seeder. Run `php artisan db:seed --class=SchoolSeeder`. Verify data in database. Get approval before proceeding.

---

## BLOCK 5: School Service (Domain Logic)

### Prompt:
```
Create the core SchoolService following DDD architecture.

Requirements:
- File: `app/Domains/School/Services/SchoolService.php`
- Namespace: App\Domains\School\Services
- Methods:
  * createSchool(array $data): School
  * updateSchool(School $school, array $data): School
  * deleteSchool(School $school): bool
  * validateSchoolData(array $data): array (validation rules)
  * checkDuplicateSchoolNo(string $schoolNo, ?int $excludeId): bool
- Add audit tracking (set created_by, updated_by)
- Include business rules validation
- Return meaningful exceptions for errors
- NO database queries (use School model methods)

This service orchestrates business logic but delegates data access to the model.
```

**✅ Checkpoint:** Review service methods. Check business rule implementation. Get approval before creating import service.

---

## BLOCK 6: CSV Import Service

### Prompt:
```
Create the CSV import service for schools.

Requirements:
- File: `app/Domains/School/Services/Import/SchoolCsvImportService.php`
- Namespace: App\Domains\School\Services\Import
- Methods:
  * import(string $filePath): array (returns success/error counts)
  * validateCsvStructure(array $headers): bool
  * parseRow(array $row): array
  * validateRow(array $data, int $lineNumber): array
  * transformRowData(array $row): array
- Handle: UTF-8 encoding, multi-language columns
- Validate: Required fields, unique constraints, enum values
- Support: Update existing records (match by school_no)
- Chunk: Process 500 rows at a time for memory efficiency
- Return: Detailed error report with line numbers

Use proper error handling and logging.
```

**✅ Checkpoint:** Review import logic. Check validation rules. Verify chunking strategy. Get approval before export service.

---

## BLOCK 7: CSV Export Service

### Prompt:
```
Create the CSV export service for schools.

Requirements:
- File: `app/Domains/School/Services/Export/SchoolCsvExportService.php`
- Namespace: App\Domains\School\Services\Export
- Methods:
  * export(array $filters = []): string (returns file path)
  * buildQuery(array $filters): Builder
  * transformForExport(School $school): array
  * generateHeaders(): array
- Support: Filtering by status, school_type, district, province
- Include: ALL fields in correct order
- Format: Dates (Y-m-d), decimals (8 decimal places)
- Handle: Multi-language columns, null values
- Chunk: Query in chunks of 1000 for memory efficiency
- Save to: storage/app/exports/{timestamp}_schools.csv

Generate clean, importable CSV files.
```

**✅ Checkpoint:** Review export logic. Check data transformation. Verify filtering. Get approval before job creation.

---

## BLOCK 8: Import Job

### Prompt:
```
Create an async job for importing schools from CSV.

Requirements:
- File: `app/Jobs/School/ImportSchoolsJob.php`
- Namespace: App\Jobs\School
- Implements: ShouldQueue
- Properties: $filePath, $userId (who triggered import)
- Handle method:
  * Call SchoolCsvImportService
  * Track progress
  * Send notification on completion
  * Log errors
  * Move processed file to storage/app/imports/
- Queue: Use 'imports' queue
- Timeout: 300 seconds
- Retries: 3 attempts with exponential backoff
- Handle failures gracefully

Add proper error handling and user notifications.
```

**✅ Checkpoint:** Review job structure. Check queue configuration. Test with `php artisan queue:work`. Get approval before export job.

---

## BLOCK 9: Export Job

### Prompt:
```
Create an async job for exporting schools to CSV.

Requirements:
- File: `app/Jobs/School/ExportSchoolsJob.php`
- Namespace: App\Jobs\School
- Implements: ShouldQueue
- Properties: $filters, $userId (who triggered export)
- Handle method:
  * Call SchoolCsvExportService
  * Generate file
  * Send notification with download link
  * Log completion
  * Auto-delete file after 7 days (optional)
- Queue: Use 'exports' queue
- Timeout: 300 seconds
- Retries: 2 attempts

Follow same patterns as ImportSchoolsJob for consistency.
```

**✅ Checkpoint:** Review job structure. Test export generation. Verify file creation. Get approval before UI layer.

---

## BLOCK 10: MoonShine Resource (Default)

### Prompt:
```
Create the default MoonShine resource for School entity.

Requirements:
- File: `app/MoonShine/Resources/SchoolResource.php`
- Extend: ModelResource
- Configure:
  * Model: School::class
  * Title: 'Schools'
  * List columns: school_no, school_name_en, school_type, school_category, district, status
  * Search fields: school_no, school_name_en, school_name_ta, school_name_si, district
  * Filters: status, school_type, school_category, district, province
  * Sorting: Default by school_no ASC
  * Pagination: 25 per page
- Form fields: All fields organized by UI groups from schema
- Enable: Soft delete awareness
- NO business logic (configuration only)

Start with MoonShine defaults - we'll customize later.
```

**✅ Checkpoint:** Review resource configuration. Access `/admin/schools` in browser. Verify list/create/edit work. Get approval before custom pages.

---

## BLOCK 11: Index Page (List View)

### Prompt:
```
Create a custom index page for Schools if needed.

Requirements:
- File: `app/MoonShine/Pages/School/IndexSchoolsPage.php`
- Extend: IndexPage
- Purpose: Custom list view enhancements (optional)
- Features:
  * Custom page title
  * Breadcrumbs
  * Optional: Stats widgets (total schools by type)
  * Optional: Quick filters
- Keep minimal - most config should be in Resource

Only create if custom list behavior is needed beyond Resource defaults.
```

**✅ Checkpoint:** Review page customization. Test in browser. Verify it doesn't duplicate Resource config. Get approval before detail page.

---

## BLOCK 12: Show Page (Detail View)

### Prompt:
```
Create the detail/show page for School with grouped sections.

Requirements:
- File: `app/MoonShine/Pages/School/ShowSchoolPage.php`
- Extend: DetailPage
- Implement UI_GROUPS from schema:
  * Section 1: School Identity (school_no, names, type, category, logo, status)
  * Section 2: Contact & Location (division, zone, district, province, address, phone, email, website)
  * Section 3: Geographic Coordinates (geo_lat, geo_lng, school_map_url with clickable link)
  * Section 4: Audit Trail (created_by, updated_by, created_at, updated_at - read-only)
- Use: Proper MoonShine field types (Text, Textarea, Enum badges)
- Make: All fields read-only (this is detail view)
- Add: Actions (Edit, Delete)

Follow MoonShine 3.x conventions for DetailPage.
```

**✅ Checkpoint:** Review field grouping. Access detail view in browser. Verify all sections display correctly. Get approval before actions.

---

## BLOCK 13: Import Action (Bulk)

### Prompt:
```
Create a bulk action for importing schools via CSV.

Requirements:
- File: `app/MoonShine/Actions/School/Bulk/ImportSchoolsAction.php`
- Type: Bulk action on index page
- Features:
  * File upload field (CSV only)
  * Validation: Check file type, max size (5MB)
  * Dispatch: ImportSchoolsJob
  * Feedback: Show "Import queued" message
  * Link: Download template button
- Template path: storage/app/templates/school/schools_sample.csv
- Icon: Upload icon
- Label: "Import Schools"
- Position: Top toolbar

Action should only trigger the job - all logic is in service/job.
```

**✅ Checkpoint:** Review action implementation. Test file upload. Verify job dispatch. Check queue processing. Get approval before export action.

---

## BLOCK 14: Export Action (Bulk)

### Prompt:
```
Create a bulk action for exporting schools to CSV.

Requirements:
- File: `app/MoonShine/Actions/School/Bulk/ExportSchoolsAction.php`
- Type: Bulk action on index page
- Features:
  * Optional: Filter form (status, type, district)
  * Dispatch: ExportSchoolsJob with filters
  * Feedback: Show "Export started" message
  * Notification: User will receive download link
- Icon: Download icon
- Label: "Export Schools"
- Position: Top toolbar
- Apply: Current list filters if any

Action should only trigger the job - all logic is in service/job.
```

**✅ Checkpoint:** Review action implementation. Test export. Verify file generation. Check download link. Get approval before template.

---

## BLOCK 15: CSV Template File

### Prompt:
```
Create a sample CSV template for school imports.

Requirements:
- File: `storage/app/templates/school/schools_sample.csv`
- Include: ALL column headers matching import service expectations
- Add: 5 sample rows with realistic data
- Columns: school_no, school_census_no, school_name_en, school_name_ta, school_name_si, school_type, school_category, division, zone, district, province, address, phone, email, website, geo_lat, geo_lng, school_map_url, status
- Format: UTF-8 encoding
- Examples: Show proper enum values, coordinate format, multi-language text
- Comments: Add header row with field descriptions

This file serves as both template and documentation for imports.
```

**✅ Checkpoint:** Review CSV structure. Test downloading from Import action. Verify headers match import service. Get approval before upload folders.

---

## BLOCK 16: Upload Directories & Assets

### Prompt:
```
Create necessary directories and configure storage.

Requirements:
- Create directories:
  * public/uploads/schools/ (for school logos)
  * storage/app/imports/ (for import file backups)
  * storage/app/exports/ (for export file generation)
  * storage/app/templates/school/ (for CSV template)
- Configure .gitignore:
  * Ignore contents of uploads/schools/* (except .gitkeep)
  * Ignore contents of imports/* and exports/*
- Add .gitkeep files to preserve structure
- Permissions: Ensure directories are writable (755)

Run: php artisan storage:link (if not already done)
```

**✅ Checkpoint:** Verify all directories exist. Check permissions. Test file upload to schools folder. Get approval before documentation.

---

## BLOCK 17: Admin Guide Documentation

### Prompt:
```
Create comprehensive admin guide documentation for the School module.

Requirements:
- File: `docs/admin_guides/moonshine_guide_school.md`
- Sections:
  1. Overview (what is School module)
  2. Accessing Schools (navigation)
  3. List View (columns, filters, search)
  4. Creating a School (step-by-step with field descriptions)
  5. Editing a School (same as create)
  6. Detail View (grouped sections explanation)
  7. Importing Schools (CSV format, template download, process)
  8. Exporting Schools (filters, file format)
  9. Field Reference (all fields with data types, validation rules)
  10. Troubleshooting (common errors and solutions)
- Format: Markdown with screenshots placeholders
- Include: CSV template documentation
- Add: Best practices and tips

Write for non-technical school administrators.
```

**✅ Checkpoint:** Review documentation completeness. Check all features are documented. Verify examples are clear. Get final approval.

---

## 🎉 Final Verification Checklist

After all 17 blocks are complete, run this verification:

```bash
# Check all files exist
php artisan tinker --execute="
\$files = [
    'docs/specs/school.txt',
    'database/migrations/*_create_schools_table.php',
    'app/Models/School.php',
    'database/seeders/SchoolSeeder.php',
    'app/Domains/School/Services/SchoolService.php',
    'app/Domains/School/Services/Import/SchoolCsvImportService.php',
    'app/Domains/School/Services/Export/SchoolCsvExportService.php',
    'app/Jobs/School/ImportSchoolsJob.php',
    'app/Jobs/School/ExportSchoolsJob.php',
    'app/MoonShine/Resources/SchoolResource.php',
    'app/MoonShine/Pages/School/IndexSchoolsPage.php',
    'app/MoonShine/Pages/School/ShowSchoolPage.php',
    'app/MoonShine/Actions/School/Bulk/ImportSchoolsAction.php',
    'app/MoonShine/Actions/School/Bulk/ExportSchoolsAction.php',
    'storage/app/templates/school/schools_sample.csv',
    'docs/admin_guides/moonshine_guide_school.md',
];
\$count = 0;
foreach (\$files as \$f) {
    \$matches = glob(base_path(\$f));
    if (!empty(\$matches)) \$count++;
}
echo \"\$count/16 files found\";
"

# Run tests
php artisan test

# Check queue configuration
php artisan queue:work --once

# Access admin panel
php artisan serve
# Visit: http://localhost:8000/admin/schools
```

---

## 📝 Notes for GitHub Copilot Users

1. **One Block at a Time:** Don't skip ahead. Each block builds on previous ones.
2. **Review Before Approval:** Always check generated code against architecture rules.
3. **Test After Each Block:** Verify functionality before proceeding.
4. **No Business Logic in UI:** Copilot may try to add logic in MoonShine files - reject this.
5. **Follow Naming Conventions:** Ensure file names match exactly as specified.
6. **Check Dependencies:** Verify imports and namespaces are correct.

---

## 🔗 Reference Documents

- **Architecture:** `docs/ARCHITECTURE.md`
- **Workflow:** `docs/BUILD_WORKFLOW.md`
- **Template:** `docs/templates/SCHEMA_TEMPLATE.txt`

---

**Completion Status:** ✅ When all 17 blocks are approved and verified, the School module is complete and production-ready.
