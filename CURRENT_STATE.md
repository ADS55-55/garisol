# GARRISOL — current state (handoff)

Internal ERP + CRM for a specialty-chemicals trader in Tamil Nadu (B2B textile mills).
Stack: Laravel 11, Livewire 3, Blade, Alpine, Tailwind, MySQL, Chart.js, Spatie permissions.
Repo: `ADS55-55/garisol` on `main`. Timezone: Asia/Kolkata. Money: INR via `format_inr()`.

This file describes what is **actually in the app today**. It is not a spec of what should be built next.

---

## Three dashboards (three shells)

There are **3 logged-in experiences**. They do not share a sidebar. Staff never land in the buyer app, and buyers never land in the staff console.

| # | Name | Who | Login | After login | Layout |
|---|---|---|---|---|---|
| 1 | **Command console** (staff) | ADMIN, SALES_HEAD, INVENTORY, ACCOUNTS. Also used if a non-field user hits staff routes. | `/login` (staff) | `/command/overview` | Left sidebar + 4 workspace switchers: **CMD, CRM, OPS, CTRL** |
| 2 | **Field portal** | AGENT and IN_HOUSE_SALES only (`Navigation::isPortalUser`) | Same `/login` | `/portal` (Today) | Mobile-first portal shell, not the 4-workspace console |
| 3 | **Buyer portal** | Approved **customers** who were given a buyer password | `/buyer/login` | `/buyer` | Top bar only. No sidebar. Separate auth guard `buyer` (not staff users) |

Demo staff login shown on the staff login page: `admin@garrisol.in` / `admin123`. Agent demo used in seed data: `agent@garrisol.in` / `password`. Buyer login is **not** automatic: staff must create it per customer (see CRM workflow).

Ownership rule: agents and in-house sales see **only their own** customers / orders / visits (Eloquent `ownedBy` + policies). Admin and Sales Head see the book. Admin bypasses gates via `Gate::before`.

---

## Spine (how the business actually moves)

```
Lead (new mill)
  → visits / follow-ups
  → Onboarding (KYC + credit + terms)
  → Approvals queue (L1 Sales Head → L2 Admin; chain can be 1-step)
  → Customer record (auto customer code, owner = submitting agent)
  → Sales order (special rate if active, else standard)
       if rate below floor/effective → PRICE_VARIANCE approval (hard block)
       if order + outstanding > credit limit → CREDIT_BREACH approval (hard block)
  → Dispatch (FEFO batch, stock deducted, challan; partial OK)
  → Invoice (GST: CGST+SGST if state 33, else IGST). Agents do NOT raise invoices. OPS does.
  → Accounts records payment receipts against invoices
  → Owner gets an in-app notification of the receipt
```

Optional side door: once a customer exists, staff can create a **buyer login**. The mill then places orders themselves at `/buyer`. Those orders are owned by the customer’s sales owner and priced at the effective rate (buyer cannot type a custom rate).

---

## Dashboard 1 — Command console (staff)

One shell, four workspaces. Home for non-portal users: **Command → Overview**.

### COMMAND (`/command/...`)

Purpose: CEO / sales-head control room.

| Screen | Route | What it does |
|---|---|---|
| Overview | `/command/overview` | Live KPIs, booked vs billed vs collected chart, receivables ageing. Cached rollups. |
| Approvals | `/command/approvals` | Queue of pending approvals. |
| Approval detail | `/command/approvals/{id}` | Full decision page. **New customer** shows KYC / contact / commercial / bank / documents / visit context (not raw JSON). Admin who can do L2 can approve in one click, create the customer, leave the queue, and land on the CRM customer page. Send back / reject reopens the lead, restores the draft, creates an ONBOARDING follow-up due today, and notifies the agent with a deep link. |
| Set Targets | `/command/targets` | Monthly booked + collected targets for in-house sales. |
| Performance | `/command/performance` | Performance board vs targets. |

Approval types that exist in code (`ApprovalType`):

- NEW_CUSTOMER, PRICE_VARIANCE, CREDIT_BREACH, CREDIT_PERIOD, SPECIAL_RATE
- CREDIT_NOTE, DEBIT_NOTE
- STOCK_WRITEOFF, STOCK_ADJUSTMENT

There is **no** “terms mismatch” approval type. `OrderService` does not block an order because requested terms differ from approved terms. That line in `PROJECT_CONTEXT.md` is ahead of the code.

Cash sale **does** exist: invoice create can post `InvoiceType::CASH`, which uses the cash-invoice number series and writes a full receipt so the invoice is PAID immediately. Normal tax invoices are `TAX_B2B` (CGST+SGST if customer state is 33, else IGST).

### CRM (`/crm/...`)

Purpose: customers, leads, field activity. Agents do **not** use this shell; they use the portal. Sales head / admin use this.

| Screen | Route | Status |
|---|---|---|
| Customers | `/crm/customers` | **Built.** KPI cards (All / Active / On hold / Blacklisted), chips, search. Table columns: code, name, credit, period, outstanding, status, last order, **Details** (solid green). City / GSTIN / Owner were removed from the list; they live on Details. |
| Customer Details | `/crm/customers/{id}` | **Built.** Hero (code, status, name, chips for city / GSTIN / owner / contact / terms). Overview tab: outstanding, credit available, booked 6m, collected 6m, booked-vs-collected chart, credit doughnut, ageing bars, recent orders, activity. Other tabs still exist: Profile, Commercial, Price list, Orders, Invoices, Payments, Ledger, Visits, Documents, Audit. Actions: Log visit, **Create / manage buyer login**, New order. |
| Buyer login | `/crm/customers/{id}/buyer-login` | **Built.** Set or reset password, disable login. Username is the customer code. Buyer URL is `/buyer/login`. |
| Leads | `/crm/leads` | **Built.** Create lead, search, status. |
| Onboarding | `/crm/onboarding/{lead?}` | **Built.** Wizard: KYC, commercial, documents, review. Submit for approval. Empty optional GSTIN is normalized. Review errors jump to the right step. New customer `owner_id` is always the submitting user. |
| Visit feed | `/crm/visits` | **Built.** KPIs, filters (all people / field / in-house + person), company search, outcome/type/dates. |
| Follow-ups | `/crm/followups` | **Built.** KPIs (open / overdue / due today / due soon), type chips, people bar. |
| Pipeline | `/crm/pipeline` | **Built** as a visit-pipeline board (columns from `PipelineService`). |
| Sales team | `/crm/team` | **Built** as a monthly performance view (needs targets permission). |
| Price lists | `/crm/pricelists` | **Placeholder page only.** The nav item does nothing useful. Special rates are created on the customer Details → Price List tab (goes to SPECIAL_RATE approval). A **read-only** list of those rates also exists under Control → Masters → Customer Price Lists. |

### OPS (`/ops/...`)

Purpose: orders through cash. Inventory and accounts live here too.

| Screen | Route | Status |
|---|---|---|
| Sales orders | `/ops/orders` | **Built.** KPIs (All / Pending approval / Running / Invoiced / Cancelled), search, table. Agent-placed orders show up here. |
| New order | `/ops/orders/create` | **Built.** Customer, lines, effective price, credit check. |
| Order detail | `/ops/orders/{order}` | **Built.** Includes customer credit strip and “Review & decide” link into the approval if the order is waiting. |
| Dispatch queue + create | `/ops/dispatch`, `/ops/dispatch/orders/{order}` | **Built.** FEFO allocation, vehicle, challan print. |
| Invoices | `/ops/invoices` … | **Built.** Raise from a dispatch, GST invoice, print. |
| Inventory | stock / inward GRN / outward / adjustments | **Built** behind `inventory.view`. Adjustments can go through approval. |
| Accounts | receivables, receipts, credit/debit notes | **Built** behind `accounts.view`. Receipts allocate to invoices and notify the customer owner. |

### CONTROL (`/control/...`)

| Screen | Route | Status |
|---|---|---|
| Masters | `/control/masters` | **Built hub (drawers):** Categories, Products, Customer Price Lists (browse only — create still happens on the customer), Suppliers, Warehouses & Locations, Units of Measure, Payment Terms, Numbering Series. **Lead sources are not in this hub.** |
| Users & Roles | `/control/users` | **Built.** Users table (search, type, role, customer count, last login, active). **New user** opens a create modal (name, email, type, role, phone, password, agent/in-house extra fields). Edit, reset password, deactivate. Roles tab is a permission matrix. Audit tab is mutation history. |
| Audit | `/control/audit` | Redirects to Users & Roles with the audit tab. |
| Settings | `/control/settings` | **Placeholder page only.** |

Legacy routes still mounted, not in the sidebar:

| Screen | Route | Status |
|---|---|---|
| Lead sources | `/masters` | Admin-only. Card grid whose only working drawer is **Lead sources**. This is how lead sources are edited. Workspace label on the page is COMMAND, but it is not the Command overview. |
| Simple users | `/users` | Admin-only thinner “create user” form (name, email, password, type). The full UI is Control → Users & Roles. |
| Profile | `/profile` | Breeze profile edit / password / delete account. |
| Forgot password | `/forgot-password` | Staff password reset email flow exists in routes. Registration is **not** open (no public sign-up). |

Staff login art (right panel of `/login`): DotField background + “Specialty chemicals · Tamil Nadu” + rule + “Command the full trade.” Form is on the left.

---

## Dashboard 2 — Field portal (agents + in-house)

Who: `AGENT`, `IN_HOUSE_SALES`. Same staff login. They are **not** shown CMD/CRM/OPS/CTRL. Home: `/portal` (Today).

Bottom/side nav: Today, Follow-ups, Dashboard, My Customers, Visits, Orders, Targets (in-house only), Notifications.

There are **two** home-like screens. Do not merge them.

- **Today** (`/portal`) is only a fork: “Meet a new person” or “Existing customer”. After onboarding submit, the agent lands here with a flash. It is not a metrics dashboard.
- **Dashboard** (`/portal/dashboard`) is the numbers page: follow-ups due today or overdue, that agent’s pending approvals, latest notifications, and (in-house only) month target progress.

### Workflow

1. **Today** (`/portal`) — the fork above. Not KPIs.
2. **Meet new** (`/portal/meet-new`) — create a lead (company, contact, products discussed, source).
3. **Log a visit on a lead** (`/portal/meet/{lead}/visit`) — what they said, outcome, next action. Creates a typed follow-up.
4. **Onboarding** (`/portal/onboarding/{lead}`) — same wizard as CRM. Submit → approval queue. If sent back, agent gets a follow-up + link to resume.
5. **My customers** (`/portal/customers`) — only customers they own. Open a customer:
   - **New order** → portal order form (reuses OPS order logic). Order appears on OPS Sales Orders and portal Orders.
   - **Collect payment** → **stub.** Pick/search an order. Does **not** record a receipt or hit Accounts.
   - **Relationship visit** → log a check-in (`VisitType::RECURRING`) on an existing customer.
6. **Follow-ups** (`/portal/follow-ups`) — their open follow-ups. Types: **VISIT**, **BILLING**, **ONBOARDING** (send-back from approval uses ONBOARDING). Sales head assigns owner + next date from the **CRM visit feed**, not from this portal list.
7. **Visits** (`/portal/visits`) — their visit list.
8. **Orders** (`/portal/orders`, create, show) — their orders only.
9. **Targets** (`/portal/targets`) — in-house only.
10. **Notifications** — bell items (e.g. payment received on their customer).

Agents do not dispatch, invoice, or post receipts. They book orders and log field work.

---

## Dashboard 3 — Buyer portal (the mill)

Who: a **Customer** row with `buyer_login_enabled` and a hashed `buyer_password`. Not a staff `users` row. Guard: `buyer`. Inactive or non-ACTIVE customers cannot stay signed in.

### How a login is created

Staff: CRM → Customers → Details → **Create customer login** → `/crm/customers/{id}/buyer-login`.
Set password (min 6, confirmed). Username = `customer_code`. Optional disable. Last login is stored.

### Screens (all under `/buyer`)

| Screen | Route | What it does |
|---|---|---|
| Login | `/buyer/login` | Customer code + password. Full page reload after success (not Livewire navigate). |
| Home | `/buyer` | Full-width dashboard: open orders, outstanding, credit available, booked 6 months, booked-vs-collected chart, credit doughnut, recent orders, open invoices. |
| Orders | `/buyer/orders` | Their sales orders only. |
| Place order | `/buyer/orders/create` | Pick products + qty. **Rate is locked** to effective price (special if active, else standard). Order is placed via `OrderService::placeForBuyer` and attributed to the customer’s **owner** (the agent). Same credit / price-variance gates as staff orders. |
| Outstanding | `/buyer/outstanding` | Open invoices + ledger slice + credit snapshot. Read only. |
| Products | `/buyer/products` | Active products with that customer’s effective rate. |

Buyer cannot see other customers, cannot change price, cannot approve, cannot pay inside the portal.

---

## Built vs not finished

**Working end to end (UI + server rules):**

- Lead → visit → onboarding → approval → customer (owner = submitter).
- Approve / send back / reject on new-customer approvals, including agent follow-up to resume.
- Sales order with price and credit gates; pending orders visible in OPS and on approval detail.
- Dispatch, GST invoice, receipts, receivables ageing, notifications to owner.
- Inventory GRN / outward / adjustments.
- CRM customers list + Details analytics.
- Optional buyer credentials + `/buyer` login, dashboard, catalog, self-serve order.
- Users & Roles create/edit/reset/deactivate + permission matrix.
- Masters listed above.
- Command overview, targets, performance.
- Field portal today / meet-new / visits / follow-ups / orders / relationship visit.

**Screens that exist but are thin or not the real process:**

- **CRM Price Lists** (`/crm/pricelists`) — placeholder. Creating a special rate is on the customer (approval). Browsing all of them is Control → Masters → Customer Price Lists (read-only list).
- **Lead sources** are edited at `/masters`, not inside Control → Masters.
- **`/users`** is a second, thinner user form. Control → Users & Roles is the one with roles, reset password, and audit.
- **Control Settings** (`/control/settings`) — placeholder.
- **Portal Collect payment** — UI to pick an order only. No amount, mode, or receipt. Real collection is OPS → Accounts → Payment receipts.
- **Global search** in the staff top bar is not a working cross-entity search.
- Buyer cannot pay, download a full statement beyond the outstanding page, or see dispatch/challan.
- PROJECT_CONTEXT v2 parking lot (do not assume these exist): geo-tagging, email, commission math, GSTR export, shared ownership, multi-warehouse transfers.

---

## Roles (short)

| Role | Lands in | Sees |
|---|---|---|
| ADMIN | Command console | Everything. Can finish a 2-step approval alone when they are allowed L2. |
| SALES_HEAD | Command console | Sales/CRM broadly. First approver. Assigns follow-ups. |
| IN_HOUSE_SALES | Field portal | Own book + monthly targets. |
| AGENT | Field portal | Own book only. No targets in v1. |
| INVENTORY | Command console (OPS inventory) | Stock movements. |
| ACCOUNTS | Command console (OPS accounts) | Invoices, receipts, notes, receivables. |
| Buyer (customer) | `/buyer` only | Own orders, outstanding, products, place order. |

---

## Key files if you need to change behavior

- Routes: `routes/web.php`
- Who sees which shell: `app/Support/Navigation.php`
- Approvals: `app/Livewire/Command/ApprovalDetailPage.php`, `app/Services/ApprovalService.php`, resolvers in `app/Services/ApprovalResolvers/` (new customer owner = requester: `NewCustomerResolver`)
- Orders: `app/Services/OrderService.php` (`place` for staff, `placeForBuyer` for mills)
- Credit: `app/Services/CreditService.php`
- Buyer auth: `config/auth.php` guard `buyer`, model `app/Models/Buyer.php` (same `customers` table)
- Staff users UI: `app/Livewire/Control/UsersRolesPage.php`
