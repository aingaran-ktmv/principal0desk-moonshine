# Build Workflow Guide

> **Purpose:** Step-by-step file creation priority and runtime usage flows for the ERP system. This document complements `ARCHITECTURE.md` by providing practical implementation order and data flow diagrams.

---

## 🏗️ File Creation Priority (Build Order)

Follow this exact order when implementing a new entity. Each phase must complete before moving to the next.

### **Phase 1: Foundation (Schema & Data)**

```
Priority 1: docs/specs/{entity}.txt
    ↓ (defines everything - single source of truth)
    
Priority 2: database/migrations/YYYY_MM_DD_HHMMSS_create_{table}.php
    ↓ (creates table structure)
    
Priority 3: app/Models/{Model}.php
    ↓ (ORM layer - data access only)
    
Priority 4: database/seeders/{Model}Seeder.php
    ↓ (test data for development)
```

**Checkpoint:** Run migrations, seed data, verify database structure.

---

### **Phase 2: Business Logic (Domain Layer)**

```
Priority 5: app/Domains/{Context}/Services/{Model}Service.php
    ↓ (core business rules & orchestration)
    
Priority 6: app/Domains/{Context}/Services/Import/{Model}CsvImportService.php
    ↓ (CSV parsing, validation, transformation)
    
Priority 7: app/Domains/{Context}/Services/Export/{Model}CsvExportService.php
    ↓ (data export logic, formatting)
```

**Checkpoint:** Unit test services independently of UI.

---

### **Phase 3: Background Jobs (Async Operations)**

```
Priority 8: app/Jobs/{Context}/Import{Plural}Job.php
    ↓ (async import processing)
    
Priority 9: app/Jobs/{Context}/Export{Plural}Job.php
    ↓ (async export processing)
```

**Checkpoint:** Test jobs with `php artisan queue:work`.

---

### **Phase 4: Admin UI (Presentation Layer)**

```
Priority 10: app/MoonShine/Resources/{Model}Resource.php
    ↓ (CRUD interface - start with MoonShine defaults)
    
Priority 11: app/MoonShine/Pages/{Model}/Index{Plural}Page.php
    ↓ (list view customization)
    
Priority 12: app/MoonShine/Pages/{Model}/Show{Model}Page.php
    ↓ (detail view with UI groups)
    
Priority 13: app/MoonShine/Actions/{Context}/Bulk/Import{Plural}Action.php
    ↓ (import button in UI - triggers job)
    
Priority 14: app/MoonShine/Actions/{Context}/Bulk/Export{Plural}Action.php
    ↓ (export button in UI - triggers job)
```

**Checkpoint:** Verify CRUD operations work end-to-end in browser.

---

### **Phase 5: Supporting Assets**

```
Priority 15: storage/app/templates/{context}/{entity}_sample.csv
    ↓ (import template with headers)
    
Priority 16: public/uploads/{context}/
    ↓ (file upload directories)
    
Priority 17: docs/admin_guides/moonshine_guide_{context}.md
    ↓ (user documentation)
```

**Checkpoint:** Full system test with real data.

---

## 🔄 Runtime Usage Flows

### **1️⃣ User Accesses Admin Panel**

```
Browser Request
    ↓
MoonShine Routes (auto-registered)
    ↓
app/MoonShine/Resources/{Model}Resource.php
    ↓ (renders list/form UI)
app/Models/{Model}.php
    ↓ (fetches data via Eloquent)
Database
```

---

### **2️⃣ User Views List Page**

```
GET /admin/{resource}
    ↓
app/MoonShine/Pages/{Model}/Index{Plural}Page.php
    ↓
app/MoonShine/Resources/{Model}Resource.php
    │ - Define columns
    │ - Apply filters
    │ - Configure search
    ↓
app/Models/{Model}.php
    │ - Query builder
    │ - Pagination
    │ - Sorting
    ↓
Database → Returns paginated results
    ↓
MoonShine renders table
```

---

### **3️⃣ User Views Detail Page**

```
GET /admin/{resource}/{id}
    ↓
app/MoonShine/Pages/{Model}/Show{Model}Page.php
    ↓
app/Models/{Model}.php::find($id)
    ↓
Display grouped fields:
    - Section 1: Identity
    - Section 2: Contact & Location
    - Section 3: Geographic Coordinates
    - Section 4: Audit Trail
```

---

### **4️⃣ User Creates/Updates Record**

```
POST /admin/{resource}
    ↓
app/MoonShine/Resources/{Model}Resource.php
    │ - Form validation (UI level)
    ↓
app/Domains/{Context}/Services/{Model}Service.php
    │ - Business rule validation
    │ - Data transformation
    │ - Authorization checks
    ↓
app/Models/{Model}.php::create($data)
    ↓
Database (insert/update)
    │ - Set audit fields (created_by, updated_by)
    │ - Timestamps
    ↓
Redirect to detail page
```

---

### **5️⃣ User Imports Records (CSV)**

```
User clicks "Import" button
    ↓
app/MoonShine/Actions/{Context}/Bulk/Import{Plural}Action.php
    │ - Shows file upload form
    │ - Validates file type (.csv)
    ↓
User uploads CSV file
    ↓
Action dispatches job:
    dispatch(new Import{Plural}Job($file))
    ↓
app/Jobs/{Context}/Import{Plural}Job.php
    │ - Runs asynchronously
    │ - Handles large files
    ↓
app/Domains/{Context}/Services/Import/{Model}CsvImportService.php
    │ - Parse CSV (handle UTF-8, multi-language)
    │ - Validate each row (required fields, formats)
    │ - Transform data (normalize values)
    │ - Handle duplicates (update/skip)
    ↓
app/Models/{Model}.php
    │ - Batch insert (chunk 500 rows)
    │ - Set audit fields
    ↓
Database
    ↓
storage/app/imports/{timestamp}_{entity}.csv
    │ - Backup original file
    ↓
Notification to user (success/errors)
```

---

### **6️⃣ User Exports Records (CSV)**

```
User clicks "Export" button
    ↓
app/MoonShine/Actions/{Context}/Bulk/Export{Plural}Action.php
    │ - Optional: show filter form
    ↓
Action dispatches job:
    dispatch(new Export{Plural}Job($filters))
    ↓
app/Jobs/{Context}/Export{Plural}Job.php
    │ - Runs asynchronously
    ↓
app/Domains/{Context}/Services/Export/{Model}CsvExportService.php
    │ - Build query with filters
    ↓
app/Models/{Model}.php
    │ - Fetch data (chunk for memory efficiency)
    ↓
Service formats data:
    │ - Transform fields (dates, enums, relations)
    │ - Add headers
    │ - Handle multi-language columns
    ↓
Generate CSV file:
    storage/app/exports/{timestamp}_{entity}.csv
    ↓
Notification to user with download link
```

---

## 📊 Layer Dependencies (Bottom-Up)

```
┌─────────────────────────────────────────────┐
│  SPEC LAYER (Single Source of Truth)        │
│  docs/specs/{entity}.txt                    │
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  DATABASE LAYER                             │
│  - migrations (schema definition)           │
│  - seeders (test data)                      │
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  DATA LAYER                                 │
│  - app/Models/{Model}.php (ORM only)        │
│  - Relationships, Casts, Fillable           │
│  - NO business logic                        │
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  DOMAIN LAYER (Business Logic)              │
│  - Services/{Model}Service.php              │
│  - Services/Import/*                        │
│  - Services/Export/*                        │
│  - Policies (authorization)                 │
│  - Rules (validation)                       │
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  APPLICATION LAYER (Orchestration)          │
│  - Jobs (async processing)                  │
│  - Events (if needed)                       │
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  PRESENTATION LAYER (UI - Zero Logic!)      │
│  - MoonShine/Resources/*                    │
│  - MoonShine/Pages/*                        │
│  - MoonShine/Actions/* (triggers only)      │
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  SUPPORTING ASSETS                          │
│  - CSV templates                            │
│  - Upload directories                       │
│  - Documentation                            │
└─────────────────────────────────────────────┘
```

---

## 🎯 Key Principles

### ✅ **Separation of Concerns**
- **MoonShine files** = UI configuration ONLY (no business logic)
- **Domain Services** = ALL business rules and validation
- **Models** = Data access ONLY (no complex logic)
- **Jobs** = Async processing (long-running tasks)

### ✅ **Data Flow Direction**
```
Spec → Migration → Model → Service → Job → UI
```
**Never flow backwards!**

### ✅ **Dependency Rule**
- UI depends on Domain ✅
- Domain depends on Models ✅
- Models depend on Database ✅
- **NEVER reverse these dependencies** ❌

### ✅ **Single Source of Truth**
1. **Schema Definition:** `docs/specs/{entity}.txt`
2. **Data Structure:** `database/migrations/*`
3. **Business Rules:** `app/Domains/{Context}/Services/*`

---

## 🔧 Common Modification Workflows

### **To Add a New Field**

```
1. Update: docs/specs/{entity}.txt
2. Create: new migration (php artisan make:migration add_{field}_to_{table})
3. Run: php artisan migrate
4. Update: app/Models/{Model}.php
   - Add to $fillable
   - Add to $casts (if needed)
5. Update: app/MoonShine/Resources/{Model}Resource.php
   - Add field to form
   - Add column to list (if needed)
6. Update: Services (only if business logic changes)
```

---

### **To Add Import Validation Rule**

```
1. Update: app/Domains/{Context}/Services/Import/{Model}CsvImportService.php
   - Add validation rule
   - Add error message
2. Update: storage/app/templates/{context}/{entity}_sample.csv
   - Add column header (if new field)
3. Update: docs/admin_guides/moonshine_guide_{context}.md
   - Document new validation

❌ NO changes to MoonShine files!
```

---

### **To Change UI Layout/Grouping**

```
1. Update: app/MoonShine/Pages/{Model}/Show{Model}Page.php
   - Modify field groups
   - Reorder sections
2. Update: app/MoonShine/Resources/{Model}Resource.php
   - Update form field order
   - Modify list columns

❌ NO changes to Services or Models!
```

---

### **To Add a New Export Format**

```
1. Create: app/Domains/{Context}/Services/Export/{Model}PdfExportService.php
2. Create: app/Jobs/{Context}/Export{Plural}PdfJob.php
3. Create: app/MoonShine/Actions/{Context}/Bulk/Export{Plural}PdfAction.php
4. Update: docs/admin_guides/moonshine_guide_{context}.md

✅ Follows same layer separation!
```

---

## 📋 Pre-Implementation Checklist

Before starting a new entity, ensure:

- [ ] `docs/specs/{entity}.txt` is complete and reviewed
- [ ] Database relationships are mapped
- [ ] UI grouping layout is defined
- [ ] Import/export requirements are clear
- [ ] Business rules are documented
- [ ] Sample data is prepared

---

## 🚀 Quick Start Command Sequence

```bash
# 1. Create spec file
touch docs/specs/{entity}.txt
# (Fill in schema following SCHEMA_TEMPLATE.txt)

# 2. Generate migration
php artisan make:migration create_{table}_table

# 3. Generate model
php artisan make:model {Model}

# 4. Generate seeder
php artisan make:seeder {Model}Seeder

# 5. Run migrations
php artisan migrate

# 6. Generate MoonShine resource
php artisan moonshine:resource {Model}Resource

# 7. Create domain service
mkdir -p app/Domains/{Context}/Services
touch app/Domains/{Context}/Services/{Model}Service.php

# 8. Create jobs
php artisan make:job {Context}/Import{Plural}Job
php artisan make:job {Context}/Export{Plural}Job

# 9. Test everything
php artisan test
php artisan queue:work
```

---

## 📚 Related Documentation

- **System Architecture:** `docs/ARCHITECTURE.md`
- **Schema Template:** `docs/templates/SCHEMA_TEMPLATE.txt`
- **Admin Guides:** `docs/admin_guides/moonshine_guide_{context}.md`
- **Domain Guides:** `docs/domain_guides/domain_{nn}.{context}.implementation.md`

---

**Last Updated:** 2025-10-21  
**Maintainer:** Development Team  
**Status:** ✅ Active Reference Document
