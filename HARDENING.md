# HARDENING.md — AuthZ & production checklist

Verified against the Garrisol codebase (Laravel 11 + Livewire 3 + Spatie permission).  
**Rule:** route middleware `permission:*` + Policy/`authorize()` on Livewire actions + `ownedBy()` / Policy ownership for AGENT / IN_HOUSE. ADMIN bypasses via `Gate::before`.

Legend: **P** = Spatie permission middleware · **Pol** = Policy `authorize()` · **Own** = ownership scope/policy · **Portal** = `portal` middleware (AGENT/IN_HOUSE only)

---

## Auth endpoints

| Endpoint | Method | Permission / guard | Verified |
|----------|--------|--------------------|----------|
| `/login` | GET/POST | guest | ✅ |
| `/logout` | POST | auth | ✅ |
| `/forgot-password` … `/reset-password` | * | guest | ✅ |
| `/profile` | GET/PATCH/DELETE | auth | ✅ |

---

## Command

| Endpoint | Permission | Livewire / notes | Verified |
|----------|------------|------------------|----------|
| `command.overview` | auth + not portal; ADMIN / SALES_HEAD / ACCOUNTS / `targets.view` / `approvals.approve` | `OverviewPage@mount` | ✅ |
| `command.approvals` | `approvals.view` | `ApprovalPolicy` on act | ✅ |
| `command.targets` | `targets.view` | `TargetPolicy`; mutate needs `targets.create/edit` | ✅ |
| `command.performance` | `targets.view` | read-only | ✅ |

---

## CRM

| Endpoint | Permission | Ownership | Verified |
|----------|------------|-----------|----------|
| `crm.customers` | `customers.view` | `CustomerPolicy` + `ownedBy` | ✅ |
| `crm.customers.show` | `customers.view` | `CustomerPolicy@view` | ✅ |
| `crm.leads` | `customers.view` | `LeadPolicy` | ✅ |
| `crm.onboarding` | `customers.create` | Form Request + approvals | ✅ |
| `crm.visits` | `visits.view` | `VisitPolicy` | ✅ |
| `crm.followups` | `visits.view` | assign via policy | ✅ |
| `crm.pipeline` | `visits.view` | scoped feed | ✅ |
| `crm.team` | `targets.view` | read board | ✅ |
| `crm.pricelists` | `customers.view` | placeholder | ✅ |
| `customers.show` | `customers.view` | `CustomerPolicy` | ✅ |

---

## OPS — Sales / Dispatch / Invoices

| Endpoint | Permission | Policy | Verified |
|----------|------------|--------|----------|
| `ops.orders` | `orders.view` | `SalesOrderPolicy` | ✅ |
| `ops.orders.create` | `orders.create` | create + owned customer | ✅ |
| `ops.orders.show` | `orders.view` | view/update/cancel | ✅ |
| `ops.dispatch` | `dispatch.view` | `DispatchPolicy` | ✅ |
| `ops.dispatch.create` | `dispatch.create` | create | ✅ |
| `ops.dispatch.challan` | `dispatch.view` | controller authorize | ✅ |
| `ops.invoices` | `invoices.view` | `InvoicePolicy` | ✅ |
| `ops.invoices.create` | `invoices.create` | create | ✅ |
| `ops.invoices.show` | `invoices.view` | view + ownership via customer | ✅ |
| `ops.invoices.print` | `invoices.view` | print | ✅ |

---

## OPS — Inventory / Accounts

| Endpoint | Permission | Notes | Verified |
|----------|------------|-------|----------|
| `ops.inventory.stock` | `inventory.view` | mutations check `inventory.*` | ✅ |
| `ops.inventory.inward` | `inventory.view` | save → `inventory.create` | ✅ |
| `ops.inventory.outward` | `inventory.view` | save → `inventory.create` | ✅ |
| `ops.inventory.adjustments` | `inventory.view` | save → `inventory.create/edit` | ✅ |
| `ops.accounts.receivables` | `accounts.view` | read | ✅ |
| `ops.accounts.receipts` | `accounts.view` | save → `accounts.create` | ✅ |
| `ops.accounts.notes` | `accounts.view` | save → `accounts.create` | ✅ |

---

## Control

| Endpoint | Permission | Verified |
|----------|------------|----------|
| `control.masters` | `masters.view` | ✅ `MasterPolicy` |
| `control.users` | `users.view` | ✅ mutate `users.edit` + audit on role sync |
| `control.audit` | `audit.view` | ✅ redirect |
| `control.settings` | `settings.view` | ✅ placeholder |

---

## Portal (AGENT / IN_HOUSE)

| Endpoint | Middleware | Permission | Ownership | Verified |
|----------|------------|------------|-----------|----------|
| `portal.home` | portal | — | self | ✅ |
| `portal.customers` | portal | `customers.view` | ownedBy + Policy | ✅ |
| `portal.customers.show` | portal | `customers.view` | Policy every tab | ✅ |
| `portal.visits` | portal | `visits.view` | Policy | ✅ |
| `portal.orders` | portal | `orders.view` | ownedBy + Policy | ✅ |
| `portal.orders.create` | portal | `orders.create` | owned customers | ✅ |
| `portal.orders.show` | portal | `orders.view` | Policy | ✅ |
| `portal.targets` | portal | `targets.view` | IN_HOUSE only | ✅ |
| `portal.notifications` | portal | — | self notifications | ✅ |

---

## Transaction locks (contended rows)

| Flow | `DB::transaction` | `lockForUpdate` | Verified |
|------|-------------------|-----------------|----------|
| Number series | ✅ | series row | ✅ |
| GRN save | ✅ | via StockService batch | ✅ |
| Dispatch allocation | ✅ | SO + each batch | ✅ |
| Invoice from dispatch | ✅ | dispatch | ✅ |
| Payment allocation | ✅ | customer + invoices | ✅ |
| Approval resolve | ✅ | approval row | ✅ |

---

## Validation (mutations)

| Area | Form Request | Hard rules |
|------|--------------|------------|
| Sales order | `StoreSalesOrderRequest` | qty/rate `gt:0` |
| GRN | `StoreGrnRequest` | qty/rate `gt:0`; expiry not past |
| Onboarding | `SubmitOnboardingRequest` | GSTIN regex; PAN regex |
| Payments / notes / dispatch / visits / targets | dedicated requests | present |

---

## Audit coverage

Observer on commercial models (prices, SO, GRN, dispatch, invoice, payments, visits, targets, approvals, users).  
Manual: `payment.recorded` / PDC clear / bounce; `role.permissions_synced`.

---

## Scheduler (`routes/console.php`)

| Command | When |
|---------|------|
| `garrisol:sweep-expired` | daily 01:15 |
| `garrisol:mark-overdue-invoices` | daily 01:30 |
