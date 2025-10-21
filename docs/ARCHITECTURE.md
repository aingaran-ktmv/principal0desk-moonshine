# ERP System Architecture (MoonShine × DDD)

> **Purpose:** Replace Filament with **MoonShine** while keeping a strict **Domain-Driven Design** (DDD) structure. This file is the single source of truth for setup, folders, and the AI-guided build workflow (from migrations → final polish). No business logic in UI; models and migrations remain the source of data truth.

---

## 1) High‑Level Architecture

**Layers**

- **Presentation (Admin UI):** `app/MoonShine/**`
- **Application/Domain (Logic):** `app/Domains/{Context}/**`
- **Data (Models/Schema):** `app/Models/**`, `database/migrations/**`
- **Integration (Async/Files):** `app/Jobs/**`, `storage/app/**`
- **Documentation (Prompts):** `docs/**`

**Bounded Contexts (initial)**

- **School:** School profile + yearly visions
- **Master:** People & taxonomy (Staff, Students, Subjects, etc.)

---

## 2) System Requirements & Installation (Order of Operations)

> Install in this exact order to avoid dependency drift.

### 2.1 Prerequisites

- **PHP:** ≥ 8.2 with extensions: BCMath, Ctype, Fileinfo, JSON, Mbstring, OpenSSL, PDO, Tokenizer, XML, GD/Imagick (for images), Zip
- **Composer:** latest stable
- **Node.js:** LTS (for asset pipeline if needed)
- **Database:** MySQL/MariaDB (UTF‑8/UTF8MB4, proper collation)
- **Queue:** Redis (recommended) or database queue

### 2.2 Create Laravel App

```bash
composer create-project laravel/laravel erp-ddd
cd erp-ddd
cp .env.example .env
php artisan key:generate
```

- Configure `.env` for DB, cache, queue, mail.
- Run baseline migrations (Laravel users, etc.).

### 2.3 Install MoonShine (Admin)

```bash
composer require moonshine/moonshine
php artisan moonshine:install
```

- Follow installer to publish assets/config.
- Create admin account when prompted (or via seeder later).

### 2.4 Storage & Queues

```bash
php artisan storage:link
php artisan queue:table && php artisan migrate
```

- If using Redis, configure `QUEUE_CONNECTION=redis`.

### 2.5 Local Assets (Fonts & Images)

- **Static:** `public/assets/{fonts,images}`
- **Uploads:** `public/uploads/{schools,staff,students}/...`
- **Report templates:** `resources/views/reports/`

---

## 3) Folder Structure (Authoritative)

```
erp-ddd/
├─ app/
│  ├─ Models/                      # Eloquent (data truth)
│  ├─ MoonShine/                   # Admin UI (no business logic)
│  │  ├─ Resources/
│  │  ├─ Pages/
│  │  ├─ Actions/
│  │  └─ Concerns/
│  ├─ Domains/                     # Pure domain logic
│  │  └─ {School,Master}/
│  │     ├─ Services/
│  │     ├─ Policies/
│  │     ├─ Rules/
│  │     └─ ValueObjects/
│  ├─ Jobs/
│  └─ Providers/
├─ database/
│  ├─ migrations/
│  └─ seeders/
├─ public/
│  ├─ assets/{fonts,images}
│  └─ uploads/{schools,staff,students}
├─ resources/
│  ├─ views/{admin,reports,emails}
│  └─ themes/{admin.css,admin-dark.css}
├─ storage/app/{public,imports,exports,templates}
└─ docs/
   ├─ architecture.md                # this file or canonical link
   ├─ Project_Genesis.md
   ├─ domain_guides/
   │  ├─ domain_01.school.implementation.md
   │  └─ domain_02.master.implementation.md
   ├─ admin_guides/
   │  ├─ moonshine_guide_school.md
   │  └─ moonshine_guide_master.md
   └─ ui_assets.md
```

> **Rule:** Do **not** place Eloquent Models or Migrations in `app/Domains/**` or `app/MoonShine/**`.

---

## 4) AI Build Workflow (From Migration → Final Polish)

> This is the canonical **loop** you (and Copilot/ChatGPT) must follow for *every* entity. Keep each step small and explicit.

### Step A — Submit Schema Spec (Plain Text)

- Create a **minimal schema text file** per entity/group in `docs/specs/`.
- Example: `docs/specs/school.txt`
- Contents (plain text):
  - **Table(s):** `schools`, `school_visions`
  - **Fields:** name, type, nullability, indexes, uniques
  - **Enums:** list choices as strings
  - **Relationships:** `school_visions.school_id → schools.id (cascade)`
  - **Audit:** `created_by, updated_by, deleted_by, timestamps, softDeletes`
  - **UI Grouping Layout:** Sections for Detail View (Identity, Contact, Geo, Audit)

**Why:** Copilot expands clean, short specs reliably. Keep one spec per feature.

### Step B — Generate Migrations

- Use Laravel artisan to create migrations **matching the spec**.
- Add indexes/constraints **explicitly**.
- Keep YEAR-like data as `string/int` if portability is needed.

### Step C — Create Models (Eloquent)

- One model per table, strict `$fillable`, `$casts`.
- Relationships (`hasMany`, `belongsTo`) as per spec.
- No heavy business rules inside models.

### Step D — Create MoonShine Resources (Default Auto‑Creation First)

- Start with MoonShine’s **default** resource scaffolding.
- **Do not** customize UI yet. Ensure list/create/edit/show work end‑to‑end.
- Include basic columns, search, and soft‑delete awareness.

### Step E — Wire Policies & Permissions

- Map `Policies` in `AuthServiceProvider`.
- Enforce domain rules in `app/Domains/**/Policies` and `Services`.

### Step F — Add Import/Export (If Applicable)

- Add **Pages** + **Actions** in MoonShine for Import/Export.
- Real parsing/validation **lives in** `app/Domains/{Context}/Services/Import|Export`.
- Use Jobs for long-running tasks; place files under `storage/app/{imports,exports}`.

### Step G — Final UI Polish

- Now apply **UI grouping layout** from the spec (e.g., `school.txt`).
- Reuse small Concerns (e.g., `WithAuditColumns`, `WithGeoColumns`).
- Ensure **Detail (Show) pages** present read‑only sections (Info‑view equivalent).
- Apply theme tokens via `resources/themes/admin.css`.

### Step H — Documentation & Samples

- Update `docs/admin_guides/*` with field groups, filters, bulk actions.
- Include **sample CSV** headers under `storage/app/templates/`.

---

## 5) UI Grouping Layout Specs (Submitted with the Schema)

> For each entity, include a grouping block at the end of the `*.txt` spec. Example for `school.txt`:

```
[UI_GROUPS]
1) Identity
   - school_no, school_census_no, school_name_en, school_name_ta, school_name_si
   - school_type, school_category

2) Contact & Location
   - division, zone, district, province, address, phone, email, website
   - geo_lat, geo_lng, school_map_url

3) Audit
   - created_by, updated_by, created_at, updated_at, deleted_at
```

**Detail View (Info equivalent)** uses these groups to render sections.

---

## 6) Relationship Selects (Load Options)

> Relationship options in selects should load **all** relevant records by default, with sensible constraints when needed.

- **School‑scoped selects:** When an entity belongs to a school, restrict options to the current school context (if the panel/user is scoped). Otherwise, load all schools alphabetically.
- **Global catalogs (e.g., Subjects):** Load all active subjects; provide search + status filter.
- **Cascading selections:** For Class → Grade → Section chains, load parent first, then child options filtered by parent.
- **Performance guardrails:** If options exceed 1k rows, switch to searchable/async loading.

Document the select behavior per entity in `docs/admin_guides/*`.

---

## 7) Deliverables Checklist (Per Entity)

- [ ] `docs/specs/{entity}.txt` (schema + UI groups)
- [ ] `database/migrations/*create_{table}.php` (all tables from spec, with indexes & FKs)
- [ ] `app/Models/{Model}.php` (one per table, casts, fillable, relations)
- [ ] `app/MoonShine/Resources/{Model}Resource.php` (default list/create/edit/show)
- [ ] `app/MoonShine/Pages/{Model}/Index{Plural}Page.php` (optional index page)
- [ ] `app/MoonShine/Pages/{Model}/Show{Model}Page.php` (detail view; Info equivalent)
- [ ] `app/MoonShine/Actions/{Context}/Bulk/Import{Plural}Action.php` (if applicable)
- [ ] `app/MoonShine/Actions/{Context}/Bulk/Export{Plural}Action.php` (if applicable)
- [ ] `app/Domains/{Context}/Services/{Model}Service.php` (rules/orchestration)
- [ ] `app/Domains/{Context}/Services/Import/{Model}CsvImportService.php` (if applicable)
- [ ] `app/Domains/{Context}/Services/Export/{Model}CsvExportService.php` (if applicable)
- [ ] `app/Jobs/{Context}/Import{Plural}Job.php` & `Export{Plural}Job.php` (if long-running)
- [ ] `app/Providers/AuthServiceProvider.php` (policies mapped)
- [ ] `docs/admin_guides/moonshine_guide_{context}.md` (fields, filters, actions, selects)
- [ ] `storage/app/templates/{context}/{entity}_sample.csv` (sample headers)

---

## 8) School & Master: First Targets

- **School:** `schools`, `school_visions` + default MoonShine resources; import/export for Schools.
- **Master:** `staff`, `students`, `departments`, `subjects`, `sections`, `subsections`, `grades`, `classes`, `posts`.

> Implement School first, confirm end‑to‑end flow, then proceed with Master.

---

## 9) Rules of Engagement (Do/Don’t)

**Do**

- Keep migrations and models minimal, explicit, and index‑rich.
- Start UI with MoonShine defaults; polish later.
- Put all real rules and parsing in `app/Domains/**/Services`.
- Document UI groups in the `*.txt` spec.

**Don’t**

- Don’t place Eloquent or migrations in `app/Domains/**`.
- Don’t over‑customize UI before data flows work.
- Don’t hardcode business logic in MoonShine resources.

---

## 10) Change Management

- Track this file in PRs when adding entities.
- Keep `docs/specs/` specs short (≤ 80 lines) for better AI generation.
- Record exceptions/edge cases in domain services, not in UI.

---

**Status:** MoonShine baseline approved. Proceed with `docs/specs/school.txt` → migrations → models → default resources → import/export → final polish.


---

## 11) Notes

- AI generation prompts have been **moved to a separate document** to keep this system architecture file clean and focused.
- See: `docs/ai/AI_Prompt_Guide.md` for copy‑paste prompts that take **only a single input**: the path to your `*.txt` schema specification.

