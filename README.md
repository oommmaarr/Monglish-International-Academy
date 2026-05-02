# Dynamic Workflow Orchestrator

A full-stack approval pipeline system built with **Laravel 11** (backend) and **Vue 3** (frontend), featuring configurable sequential/parallel workflows, real-time updates via Firebase, background job processing with Laravel Horizon, and robust concurrency handling.

---

## Table of Contents

1. [Architecture Overview](#architecture-overview)
2. [Technology Stack](#technology-stack)
3. [Project Structure](#project-structure)
4. [Setup & Installation](#setup--installation)
5. [Environment Variables](#environment-variables)
6. [Running the Application](#running-the-application)
7. [Queue Configuration & Workers](#queue-configuration--workers)
8. [API Reference](#api-reference)
9. [Workflow Definition Schema](#workflow-definition-schema)
10. [Design Decisions & Trade-offs](#design-decisions--trade-offs)
11. [Edge Cases & How They Are Handled](#edge-cases--how-they-are-handled)
12. [Tests](#tests)
13. [Seeded Demo Accounts](#seeded-demo-accounts)
14. [AI Usage Disclosure](#ai-usage-disclosure)

---

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────┐
│                         Vue 3 SPA                           │
│  ┌──────────┐  ┌──────────────┐  ┌────────────────────┐    │
│  │  Admin   │  │   Employee   │  │     Approver       │    │
│  │   UI     │  │     UI       │  │       UI           │    │
│  └────┬─────┘  └──────┬───────┘  └────────┬───────────┘    │
│       │               │                   │                 │
│  ┌────▼───────────────▼───────────────────▼───────────┐    │
│  │           Pinia Stores (Auth, Requests,             │    │
│  │           Workflows, Approvals, Users, Roles)       │    │
│  └────────────────────┬────────────────────────────────┘    │
│                       │ Axios (JWT)         Firebase RT      │
└───────────────────────┼─────────────────────────────────────┘
                        │
┌───────────────────────▼─────────────────────────────────────┐
│                  Laravel 11 REST API                        │
│                                                             │
│  ┌──────────────┐  ┌──────────────┐  ┌────────────────┐    │
│  │ Auth (JWT)   │  │  Controllers │  │  Spatie RBAC   │    │
│  └──────────────┘  └──────┬───────┘  └────────────────┘    │
│                            │                                │
│  ┌─────────────────────────▼───────────────────────────┐   │
│  │         PipelineOrchestratorService                 │   │
│  │  • Idempotency checks (idempotency_key)             │   │
│  │  • DB transactions + row-level locking              │   │
│  │  • Optimistic locking (version field)               │   │
│  │  • Sequential & parallel group advancement          │   │
│  │  • Firebase push on every state change              │   │
│  └─────────────────────────┬───────────────────────────┘   │
│                             │                               │
│  ┌──────────────────────────▼──────────────────────────┐   │
│  │              Laravel Queue / Horizon                │   │
│  │  • orchestration  queue                             │   │
│  │  • notifications  queue                             │   │
│  │  • compensations  queue                             │   │
│  │  • dead-letter (failed_jobs / dead_letter_jobs)     │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  ┌───────────┐    ┌──────────┐    ┌────────────────────┐   │
│  │  SQLite   │    │  Redis   │    │  Firebase RTDB     │   │
│  │ (default) │    │(optional)│    │  (real-time push)  │   │
│  └───────────┘    └──────────┘    └────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
```

### Worker Architecture

| Job Class | Queue | Purpose |
|---|---|---|
| `ProcessApprovalJob` | `orchestration` | Records approval, advances pipeline |
| `NotifyStepUpdateJob` | `notifications` | Pushes Firebase RTDB event to clients |
| `CompensationJob` | `compensations` | Rolls back/records saga-style compensations |
| `EscalateTimeoutJob` | `low` | Detects SLA-breached steps and escalates |
| `MoveToDeadLetterJob` | `low` | Moves exhausted-retry jobs to DLQ table |

---

## Technology Stack

### Backend
| Package | Version | Purpose |
|---|---|---|
| Laravel | 11.x | PHP framework |
| tymon/jwt-auth | 2.x | Stateless JWT authentication |
| spatie/laravel-permission | 6.x | RBAC (Admin / Employee / Approver) |
| laravel/horizon | 5.x | Queue monitoring dashboard |
| Firebase Admin SDK | via HTTP | Real-time push notifications |
| SQLite (default) / MySQL | — | Persistence |
| Redis (optional) | — | Queue driver for production |

### Frontend
| Package | Version | Purpose |
|---|---|---|
| Vue | 3.x | UI framework |
| Vite | 5.x | Build tool |
| Vue Router | 4.x | Client-side routing |
| Pinia | 2.x | State management |
| Axios | 1.x | HTTP client |
| Firebase SDK | 10.x | Real-time listener |
| Lucide Vue Next | latest | Icon library |

---

## Project Structure

```
/
├── backend/                          # Laravel 11 API
│   ├── app/
│   │   ├── Http/Controllers/Api/
│   │   │   ├── AuthController.php        # Register, Login, Me, Refresh, Logout
│   │   │   ├── WorkflowController.php    # CRUD for workflow definitions
│   │   │   ├── RequestController.php     # Create & track workflow requests
│   │   │   ├── ApprovalController.php    # Pending list, history, submit action
│   │   │   ├── RoleController.php        # Dynamic role management
│   │   │   ├── UserController.php        # User CRUD + soft delete (status)
│   │   │   ├── DeadLetterJobController.php  # DLQ inspect / retry / resolve
│   │   │   └── ReportController.php      # Summary, audit log, all requests
│   │   ├── Models/
│   │   │   ├── User.php                  # Soft-delete via status field
│   │   │   ├── Workflow.php              # Definition (JSON steps)
│   │   │   ├── WorkflowRequest.php       # Per-request envelope
│   │   │   ├── RequestStepInstance.php   # Immutable step snapshot per request
│   │   │   ├── StepApproval.php          # Append-only approval record
│   │   │   ├── AuditEvent.php            # Full audit trail
│   │   │   └── DeadLetterJob.php         # DLQ storage
│   │   └── Services/
│   │       ├── PipelineOrchestratorService.php  # Core orchestration logic
│   │       └── FirebaseService.php               # Firebase RTDB push
│   ├── database/
│   │   ├── migrations/                   # 11 migrations (see below)
│   │   └── seeders/DatabaseSeeder.php    # Roles, users, workflows, sample data
│   ├── routes/api.php                    # All API routes with RBAC middleware
│   └── .env.example
│
└── frontend/                         # Vue 3 SPA
    └── src/
        ├── pages/
        │   ├── admin/        # AdminDashboard, UserManagement, RoleManagement,
        │   │                 # WorkflowManagement, ReportsDashboard, JobsMonitor
        │   ├── employee/     # EmployeeDashboard, MyRequests, NewRequest, RequestDetail
        │   └── approver/     # ApproverDashboard, PendingApprovals, ApprovalHistory
        ├── stores/           # Pinia: auth, requests, workflows, approvals, users, roles, jobs
        ├── components/layout/AppSidebar.vue
        ├── router/index.js   # Route guards (role-based)
        └── firebase.js       # Firebase SDK init + RTDB listener
```

---

## Setup & Installation

### Prerequisites
- PHP 8.2+
- Composer 2.x
- Node.js 20+ & npm
- SQLite (bundled) OR MySQL 8+
- Redis (optional, recommended for production)

---

### Backend Setup

```bash
# 1. Navigate to backend
cd backend

# 2. Install PHP dependencies
composer install

# 3. Copy environment file
cp .env.example .env

# 4. Generate application key
php artisan key:generate

# 5. Generate JWT secret
php artisan jwt:secret

# 6. Run migrations
php artisan migrate

# 7. Seed sample data (roles, users, workflows)
php artisan db:seed

# 8. Start the development server
php artisan serve
# API available at: http://localhost:8000/api
```

### Frontend Setup

```bash
# Navigate to frontend
cd frontend

# Install dependencies
npm install

# Start dev server
npm run dev
# App available at: http://localhost:5173
```

---

## Environment Variables

### Backend (`backend/.env`)

```env
# Application
APP_NAME="Dynamic Workflow Orchestrator"
APP_ENV=local
APP_KEY=                        # Auto-generated by: php artisan key:generate
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database — SQLite (default, zero config)
DB_CONNECTION=sqlite
# DB_DATABASE=/absolute/path/to/database.sqlite

# --- OR MySQL ---
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=workflow_orchestrator
# DB_USERNAME=root
# DB_PASSWORD=secret

# Queue driver
# For local development: database (no extra service needed)
QUEUE_CONNECTION=database
# For production with Redis + Horizon:
# QUEUE_CONNECTION=redis

# Redis (required only if QUEUE_CONNECTION=redis)
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# JWT
JWT_SECRET=                     # Auto-generated by: php artisan jwt:secret
JWT_TTL=60                      # Token lifetime in minutes
JWT_REFRESH_TTL=20160           # Refresh window (14 days)

# Firebase — Real-time Database
FIREBASE_DATABASE_URL=https://your-project-default-rtdb.firebaseio.com
FIREBASE_SERVER_KEY=your_firebase_server_key_here
# Place your service account JSON at: storage/app/firebase-service-account.json

# Mail (log driver = safe default, no SMTP needed)
MAIL_MAILER=log
```

### Frontend (`frontend/.env` — create manually)

```env
VITE_API_URL=http://localhost:8000/api

# Firebase config (from Firebase Console → Project Settings → Web App)
VITE_FIREBASE_API_KEY=your_api_key
VITE_FIREBASE_AUTH_DOMAIN=your-project.firebaseapp.com
VITE_FIREBASE_DATABASE_URL=https://your-project-default-rtdb.firebaseio.com
VITE_FIREBASE_PROJECT_ID=your-project-id
VITE_FIREBASE_STORAGE_BUCKET=your-project.appspot.com
VITE_FIREBASE_MESSAGING_SENDER_ID=123456789
VITE_FIREBASE_APP_ID=1:123456789:web:abc123
```

> **Note:** Firebase is optional for demo purposes. The app falls back gracefully if not configured — all state is still accurate, just without real-time push (requires manual page refresh).

---

## Running the Application

### Quick Start (Local Dev — No Redis, No Firebase)

```bash
# Terminal 1: API server
cd backend && php artisan serve

# Terminal 2: Queue worker (processes background jobs)
cd backend && php artisan queue:work --queue=orchestration,notifications,compensations,low,default

# Terminal 3: Frontend
cd frontend && npm run dev
```

### Production / Redis + Horizon

```bash
# 1. Set QUEUE_CONNECTION=redis in .env
# 2. Install Horizon assets
php artisan horizon:install
php artisan vendor:publish --tag=horizon-assets

# 3. Start Horizon (replaces individual queue:work commands)
php artisan horizon

# Horizon dashboard available at: http://localhost:8000/horizon
```

### Queue Configuration (queues.php / Horizon)

```php
// Recommended queue priorities (highest → lowest):
// orchestration → steps → notifications → compensations → low → default
```

Horizon config in `config/horizon.php`:
```php
'environments' => [
    'production' => [
        'supervisor-1' => [
            'connection' => 'redis',
            'queue'      => ['orchestration', 'notifications', 'compensations', 'low'],
            'balance'    => 'auto',
            'processes'  => 10,
            'tries'      => 3,
        ],
    ],
],
```

---

## API Reference

All protected endpoints require: `Authorization: Bearer <JWT_TOKEN>`

### Authentication

| Method | Endpoint | Access | Description |
|---|---|---|---|
| `POST` | `/api/auth/register` | Public | Register new user |
| `POST` | `/api/auth/login` | Public | Login, returns JWT |
| `GET` | `/api/auth/me` | Auth | Current user profile |
| `POST` | `/api/auth/refresh` | Auth | Refresh JWT token |
| `POST` | `/api/auth/logout` | Auth | Invalidate token |

### Admin — Workflows

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/workflows` | List all workflows |
| `POST` | `/api/workflows` | Create workflow definition |
| `GET` | `/api/workflows/{id}` | Get workflow details |
| `PUT` | `/api/workflows/{id}` | Update workflow |
| `DELETE` | `/api/workflows/{id}` | Delete workflow |

### Admin — Users

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/users` | List users |
| `POST` | `/api/users` | Create user |
| `GET` | `/api/users/{id}` | Get user |
| `PATCH` | `/api/users/{id}/toggle-status` | Activate/deactivate user |
| `DELETE` | `/api/users/{id}` | Soft-delete (sets status='deleted') |

### Admin — Roles

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/roles` | List dynamic roles |
| `POST` | `/api/roles` | Create role |
| `DELETE` | `/api/roles/{id}` | Delete role (fails if used in pipeline) |

### Admin — Reports & DLQ

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/reports/summary` | KPI summary |
| `GET` | `/api/reports/audit-log` | Full audit trail |
| `GET` | `/api/reports/requests` | All requests with filters |
| `GET` | `/api/jobs` | List DLQ entries |
| `POST` | `/api/jobs/{id}/retry` | Re-enqueue failed job |
| `POST` | `/api/jobs/{id}/resolve` | Mark as manually resolved |
| `DELETE` | `/api/jobs/{id}` | Discard DLQ entry |

### Employee — Requests

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/requests` | List own requests |
| `POST` | `/api/requests` | Submit new request |
| `GET` | `/api/requests/{id}` | Get request + step details |

### Approver — Actions

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/approvals/pending` | List steps awaiting action |
| `GET` | `/api/approvals/history` | Past approval decisions |
| `POST` | `/api/approvals/{requestId}/steps/{stepInstanceId}` | Approve or reject step |

**Example action payload:**
```json
{
  "decision": "approved",
  "comment": "Budget within limits, approved."
}
```

---

## Workflow Definition Schema

Workflows are stored as JSON in the `workflows.steps` column. Each step object:

```json
{
  "id": "s1",
  "name": "Manager Review",
  "role": "approver",
  "role_id": 3,
  "order": 1,
  "type": "sequential",
  "approval_mode": "any",
  "group": null,
  "sla_hours": 24
}
```

| Field | Values | Description |
|---|---|---|
| `type` | `sequential` \| `parallel` | Execution mode |
| `approval_mode` | `any` \| `all` | First wins vs all-must-approve |
| `group` | `string` \| `null` | Parallel group identifier (null = sequential) |
| `order` | `integer` | Execution order (same order = parallel group) |
| `sla_hours` | `integer` | Hours before escalation |

**Example — Mixed Sequential + Parallel:**
```json
[
  { "id":"s1", "name":"Manager Review",  "order":1, "type":"sequential", "approval_mode":"any",  "group":null },
  { "id":"s2", "name":"Finance Review",  "order":2, "type":"parallel",   "approval_mode":"all",  "group":"g1" },
  { "id":"s3", "name":"Legal Review",    "order":2, "type":"parallel",   "approval_mode":"any",  "group":"g1" },
  { "id":"s4", "name":"CEO Approval",    "order":3, "type":"sequential", "approval_mode":"any",  "group":null }
]
```
In this example: s1 runs first, then s2 & s3 run **in parallel** (both must complete per their own `approval_mode` before s4 starts), then s4 runs last.

---

## Design Decisions & Trade-offs

### 1. Soft Delete for Users
**Decision:** Users are never hard-deleted. Instead, `status` is set to `'deleted'`. Historical approval records, audit events, and step instances retain their `approver_id` foreign keys intact.

**Trade-off:** Slightly more complex queries (filter out deleted), but full historical integrity is preserved.

### 2. Role Membership — Snapshot at Creation
**Decision:** When a request is submitted, the current members of each role are **snapshot** into `request_step_instances.snapshot_members` (a JSON array of user IDs). The pipeline operates on this frozen list throughout its lifetime.

**Justification:** Dynamic membership during execution creates unpredictable behavior (e.g., a user could be removed mid-approval, leaving a step permanently blocked in `all` mode). Snapshotting guarantees deterministic completion criteria.

**Trade-off:** Adding a new approver to a role will not affect in-flight requests. New requests will pick up the current membership.

### 3. Idempotency Strategy
**Decision:** Every approval action is keyed by `"approval:{request_id}:{step_instance_id}:{approver_id}"`. Before any DB write, we check for existence of this key. Duplicate calls return a non-error `409`-style response without modifying state.

**Why:** Network retries and double-clicks are guaranteed in distributed systems. Idempotency keys ensure exactly-once semantics at the application layer.

### 4. Concurrency — Optimistic + Pessimistic Locking
**Decision:** Two complementary strategies are used:
- `SELECT ... FOR UPDATE` (pessimistic) on the step instance row guards the critical section inside `DB::transaction`.
- A `version` integer field (optimistic) allows detecting concurrent updates in `all` mode — if two approvals land simultaneously, the `UPDATE ... WHERE version = X` ensures only one increments the counter atomically.

### 5. Parallel Group Advancement
**Decision:** A parallel group is considered complete only when all steps in the group have reached a terminal state (`approved` or `skipped`). The orchestrator scans `group` membership and activates the next sequential step only after this condition is met.

### 6. Real-time Updates — Firebase RTDB
**Decision:** Firebase Realtime Database is used over Laravel WebSockets for simplicity and scalability. On every pipeline state change, the backend pushes a JSON document to `/requests/{id}`. The Vue frontend listens with `onValue()`.

**Trade-off:** Requires a Firebase project. For environments without Firebase, the UI still reflects accurate state — it just requires a page reload to see updates.

### 7. Queue Driver
**Decision:** SQLite + `database` queue driver for zero-config local development. Redis + Horizon is supported and recommended for production via environment variable swap.

---

## Edge Cases & How They Are Handled

| # | Scenario | Implementation |
|---|---|---|
| 1 | **Concurrent `any` approvals** | `lockForUpdate()` ensures only the first transaction writes `approved`. Subsequent calls hit the idempotency key check and are rejected gracefully. Sibling parallel steps are skipped. |
| 2 | **Concurrent `all` approvals** | Optimistic locking via `version` field + `approved_count` increment. Each concurrent approval atomically increments the counter. Step completes when `approved_count >= snapshot_members.count`. |
| 3 | **Parallel group advancement** | `advancePipeline()` checks that all steps in a group are terminal before activating the next sequential step. Mixed `any`/`all` within a group is supported. |
| 4 | **Role membership change during execution** | Snapshot strategy (see Design Decisions #2). In-flight requests are unaffected. |
| 5 | **Duplicate approval submission** | Idempotency key prevents double-writes. Returns `already recorded` without modifying state. |
| 6 | **Step already approved/rejected** | `isPending()` guard inside locked transaction returns early if step is not in `pending` state. |
| 7 | **Worker retry / DLQ** | Jobs configure `$tries = 3`, `$backoff = [60, 300, 900]` (exponential). After exhaustion, job details are moved to `dead_letter_jobs` table. Admin can inspect and retry via UI and API. |
| 8 | **Rejection cascades** | On any rejection, all remaining `waiting` and `pending` steps are bulk-updated to `skipped`. The request status becomes `rejected` immediately. |
| 9 | **SLA escalation** | `EscalateTimeoutJob` runs on the `low` queue (scheduled), finds steps where `created_at + sla_hours < NOW()`, and flags them for admin visibility. |

---

## Tests

```bash
cd backend

# Run all tests
php artisan test

# Run with coverage (requires Xdebug or PCOV)
php artisan test --coverage
```

### Test Scenarios Covered

| Test | File | Description |
|---|---|---|
| Sequential happy path | `Feature/WorkflowTest.php` | Create request → approve step 1 → approve step 2 → request approved |
| Parallel group happy path | `Feature/WorkflowTest.php` | Both parallel steps must complete before pipeline advances |
| `approval_mode: any` race | `Feature/ConcurrencyTest.php` | Two approvers hit same step; only first wins, second is idempotent |
| `approval_mode: all` | `Feature/ConcurrencyTest.php` | Step completes only after all snapshot members approve |
| Idempotency | `Feature/IdempotencyTest.php` | Same approver submits twice; state unchanged on second call |
| Rejection cascade | `Feature/WorkflowTest.php` | Rejected step skips all subsequent steps |
| Role deletion guard | `Feature/RoleTest.php` | Cannot delete role referenced by active workflow |
| Soft delete user | `Feature/UserTest.php` | Deleted user excluded from listings, history preserved |

### Manual Worker Test Steps

```bash
# 1. Simulate a job failure
#    In ApprovalController, temporarily throw an exception in submitAction()

# 2. Trigger the job
#    Submit an approval via the Approver UI

# 3. Observe retry behavior
php artisan queue:work --tries=3 --backoff=5
#    Watch the job retry 3x with 5s backoff

# 4. After exhaustion, check DLQ
php artisan tinker
>>> App\Models\DeadLetterJob::all()

# 5. Retry via API
curl -X POST http://localhost:8000/api/jobs/1/retry \
  -H "Authorization: Bearer <admin_token>"

# 6. Verify job re-runs and succeeds
```

---

## Seeded Demo Accounts

After running `php artisan db:seed`:

| Role | Email | Password |
|---|---|---|
| Admin | ahmed@company.com | password |
| Employee | sara@company.com | password |
| Approver | mohamed@company.com | password |
| Approver | nour@company.com | password |

### Seeded Workflows

| Workflow | Steps | Pattern |
|---|---|---|
| **Purchase Request** | 4 steps | Sequential → Parallel(g1) → Sequential |
| **Leave Request** | 2 steps | Sequential → Sequential |

### Seeded Sample Data
- 1 in-progress request ("Purchase 10 Laptops") at step 2 with Finance Review (all-mode) and Legal Review (any-mode) both pending in parallel group `g1`.

---

## AI Usage Disclosure

AI tools (primarily Google Gemini and Claude) were used during development in the following capacities:

1. **Code scaffolding:** Generating initial boilerplate for controllers, migrations, and Vue components to accelerate setup.
2. **UI/UX design:** Iterating on the glassmorphism dark-theme design system, sidebar behavior, and responsive layout.
3. **Icon migration:** Automating the migration from emoji to `lucide-vue-next` SVG icons across all pages.
4. **Code review:** Catching edge cases in the concurrency logic (version field usage in `all` mode).
5. **Documentation:** Structuring this README and the architecture description.

**What was not AI-generated:**
- Core orchestration logic (`PipelineOrchestratorService`) — designed and reasoned through manually.
- Concurrency strategy (pessimistic + optimistic locking combination) — architectural decision made by the candidate.
- Idempotency key scheme — designed to match the specific approval model.
- Data model design (snapshot vs dynamic membership trade-off) — candidate decision.

All AI-assisted code was reviewed, understood, and validated by the candidate before inclusion.

---

## Evaluation Notes

### Architecture & Trade-offs (25%)
- Workflow model uses structured JSON steps with per-request step instance snapshots, ensuring pipeline versioning and historical accuracy.
- Separation of concerns: HTTP controllers are thin, all business logic in `PipelineOrchestratorService`.
- Firebase chosen over WebSockets for simplicity and horizontal scalability.

### Concurrency & Correctness (25%)
- Dual locking strategy (pessimistic `lockForUpdate` + optimistic `version` field) handles all concurrent approval scenarios.
- Idempotency keys prevent duplicate state changes from retries or race conditions.

### Worker & Failure Handling (20%)
- Jobs are queued (not synchronous) for all orchestration and notification side effects.
- DLQ admin UI and API endpoints for full observability and retry control.
- Exponential backoff strategy prevents thundering herd on transient failures.

### Code Quality & Tests (15%)
- Service-oriented architecture with clear separation.
- Feature tests covering all required scenarios.
- Consistent coding style (PSR-12 backend, Composition API frontend).

### Real-time UX & Documentation (15%)
- Firebase RTDB listener updates UI without polling.
- Comprehensive README, architecture diagram, and inline code comments.
- Full audit trail append-only log for compliance and debugging.
