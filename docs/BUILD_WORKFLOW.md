Priority 1: docs/specs/school.txt
    ↓ (defines everything)
Priority 2: database/migrations/2025_10_21_000000_create_schools_table.php
    ↓ (creates table structure)
Priority 3: app/Models/School.php
    ↓ (ORM layer)
Priority 4: database/seeders/SchoolSeeder.php
    ↓ (test data)
```

### **Phase 2: Business Logic (Domain Layer)**
```
Priority 5: app/Domains/School/Services/SchoolService.php
    ↓ (core business rules)
Priority 6: app/Domains/School/Services/Import/SchoolCsvImportService.php
    ↓ (import logic)
Priority 7: app/Domains/School/Services/Export/SchoolCsvExportService.php
    ↓ (export logic)
```

### **Phase 3: Background Jobs (Async Operations)**
```
Priority 8: app/Jobs/School/ImportSchoolsJob.php
    ↓ (async import)
Priority 9: app/Jobs/School/ExportSchoolsJob.php
    ↓ (async export)
```

### **Phase 4: Admin UI (Presentation Layer)**
```
Priority 10: app/MoonShine/Resources/SchoolResource.php
    ↓ (CRUD interface - default first)
Priority 11: app/MoonShine/Pages/School/IndexSchoolsPage.php
    ↓ (list view)
Priority 12: app/MoonShine/Pages/School/ShowSchoolPage.php
    ↓ (detail view)
Priority 13: app/MoonShine/Actions/School/Bulk/ImportSchoolsAction.php
    ↓ (import UI trigger)
Priority 14: app/MoonShine/Actions/School/Bulk/ExportSchoolsAction.php
    ↓ (export UI trigger)
```

### **Phase 5: Supporting Assets**
```
Priority 15: storage/app/templates/school/schools_sample.csv
    ↓ (import template)
Priority 16: public/uploads/schools/
    ↓ (logo storage)
Priority 17: docs/admin_guides/moonshine_guide_school.md
    ↓ (documentation)
```

---

## 🔄 **Usage Flow (Runtime Architecture)**

### **1️⃣ User Accesses Admin Panel**
```
Browser Request
    ↓
MoonShine Routes
    ↓
app/MoonShine/Resources/SchoolResource.php
    ↓ (displays list/form)
app/Models/School.php (fetch data)
    ↓
Database (schools table)
```

### **2️⃣ User Views School List**
```
GET /admin/schools
    ↓
app/MoonShine/Pages/School/IndexSchoolsPage.php
    ↓
app/MoonShine/Resources/SchoolResource.php (table config)
    ↓
app/Models/School.php (query)
    ↓
Database → Returns paginated schools
```

### **3️⃣ User Views School Details**
```
GET /admin/schools/{id}
    ↓
app/MoonShine/Pages/School/ShowSchoolPage.php
    ↓
app/Models/School.php::find($id)
    ↓
Display grouped fields (Identity, Contact, Geo, Audit)
```

### **4️⃣ User Creates/Updates School**
```
POST /admin/schools
    ↓
app/MoonShine/Resources/SchoolResource.php (validation)
    ↓
app/Domains/School/Services/SchoolService.php (business rules)
    ↓
app/Models/School.php::create($data)
    ↓
Database (insert/update)
    ↓
Audit trail (created_by, updated_by)
```

### **5️⃣ User Imports Schools (CSV)**
```
User clicks "Import" button
    ↓
app/MoonShine/Actions/School/Bulk/ImportSchoolsAction.php
    ↓
Dispatches → app/Jobs/School/ImportSchoolsJob.php
    ↓
app/Domains/School/Services/Import/SchoolCsvImportService.php
    ├─ Parse CSV (Papaparse)
    ├─ Validate rows (business rules)
    └─ Bulk insert → app/Models/School.php
    ↓
Database (batch insert)
    ↓
storage/app/imports/{timestamp}_schools.csv (backup)
```

### **6️⃣ User Exports Schools (CSV)**
```
User clicks "Export" button
    ↓
app/MoonShine/Actions/School/Bulk/ExportSchoolsAction.php
    ↓
Dispatches → app/Jobs/School/ExportSchoolsJob.php
    ↓
app/Domains/School/Services/Export/SchoolCsvExportService.php
    ├─ Query → app/Models/School.php
    ├─ Format data (transform)
    └─ Generate CSV
    ↓
storage/app/exports/{timestamp}_schools.csv
    ↓
Download link sent to user
```

---

## 📊 **Layer Dependencies (Bottom-Up)**
```
┌─────────────────────────────────────────────┐
│  docs/specs/school.txt (SPEC - Single Truth)│
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  DATABASE LAYER                             │
│  - migrations (schema)                      │
│  - seeders (test data)                      │
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  DATA LAYER                                 │
│  - app/Models/School.php (ORM)              │
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  DOMAIN LAYER (Business Logic)              │
│  - SchoolService.php                        │
│  - Import/Export Services                   │
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  APPLICATION LAYER (Orchestration)          │
│  - Jobs (async operations)                  │
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  PRESENTATION LAYER (UI - No Logic!)        │
│  - MoonShine Resources                      │
│  - MoonShine Pages                          │
│  - MoonShine Actions (triggers only)        │
└─────────────────────────────────────────────┘
                    ↓
┌─────────────────────────────────────────────┐
│  SUPPORTING ASSETS                          │
│  - CSV templates                            │
│  - Upload folders                           │
│  - Documentation                            │
└─────────────────────────────────────────────┘
```

---

## 🎯 **Key Architecture Principles**

### ✅ **Separation of Concerns**
- **MoonShine files** = UI only, zero business logic
- **Domain Services** = All business rules
- **Models** = Data access only, no heavy logic
- **Jobs** = Async processing

### ✅ **Data Flow Direction**
```
Spec → Migration → Model → Service → Job → UI
```

### ✅ **Dependency Rule**
- UI depends on Domain
- Domain depends on Models
- Models depend on Database
- **NEVER reverse!**

### ✅ **Single Source of Truth**
1. **Schema**: `docs/specs/school.txt`
2. **Data**: `database/migrations/*`
3. **Business Rules**: `app/Domains/School/Services/*`

---

## 🔄 **Modification Workflow**

### To Add a Field:
```
1. Update: docs/specs/school.txt
2. Create: new migration (add column)
3. Update: app/Models/School.php ($fillable, $casts)
4. Update: app/MoonShine/Resources/SchoolResource.php (add field)
5. Update: Services if business logic needed
```

### To Add Import Validation:
```
1. Update: app/Domains/School/Services/Import/SchoolCsvImportService.php
   (NO changes to MoonShine files!)
```

### To Change UI Layout:
```
1. Update: app/MoonShine/Pages/School/ShowSchoolPage.php (grouping)
2. Update: app/MoonShine/Resources/SchoolResource.php (form fields)
   (NO changes to Services!)