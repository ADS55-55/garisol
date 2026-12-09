# GARRISOL — what is built today

This file is an inventory of the work that is **already in the application**. It is written so it can be compared against a statement of work.

It describes the product as it runs now. It is not a plan of what to build next.

Related files, and how they differ:

| File | What it is |
|---|---|
| `WORK_DONE.md` (this file) | Plain-language inventory of finished screens, workflows, and rules. |
| `PROJECT_CONTEXT.md` | Original product brief. A few lines in it are **ahead of the code** (called out below). |
| `CURRENT_STATE.md` | Shorter technical handoff of the same app. |
| `HARDENING.md` | Permission, lock, validation, and audit checklist. |
| `README.md` | How to install, seed, and walk the golden path. |

**Product.** Internal ERP + CRM for a specialty-chemicals trader in Tamil Nadu. Customers are B2B textile mills. The system replaces spreadsheets for onboarding, sales orders, batch stock, GST invoices, collections, field sales, and targets.

**Stack.** PHP 8.3, Laravel 11, Livewire 3, Blade, Alpine.js, Tailwind (Vite), MySQL 8, Chart.js, Spatie roles/permissions, Laravel Breeze (staff sessions). Timezone `Asia/Kolkata`. Money is `DECIMAL(14,2)` and shown with `format_inr()` (Indian grouping, lakh/crore).

---

## 1. Three separate dashboards

There are three logged-in products. They do not share a sidebar. Staff never land in the buyer app. Buyers never land in the staff console.

| # | Dashboard | Who uses it | Login | Lands on | Shell |
|---|---|---|---|---|---|
| 1 | **Command console** | Admin, Sales Head, Inventory, Accounts | `/login` | `/command/overview` | Left sidebar. Four workspaces: **CMD, CRM, OPS, CTRL** |
| 2 | **Field portal** | Agent and In-house sales only | Same `/login` | `/portal` (Today) | Mobile-first portal. No CMD/CRM/OPS/CTRL switcher |
| 3 | **Buyer portal** | An approved **customer** who was given a password | `/buyer/login` | `/buyer` | Top bar only. Separate auth guard. Not a staff user |

Who goes where is decided in `app/Support/Navigation.php`. Agents and in-house sales are portal users. Everyone else is console users.

**Ownership.** Agents and in-house sales see only customers, orders, and visits they own. Admin and Sales Head see the whole book. Admin bypasses permission gates.

Demo staff passwords (after `migrate:fresh --seed`):

| Role | Email | Password | Lands on |
|---|---|---|---|
| Admin | `admin@garrisol.in` | `admin123` | Command Overview |
| Sales Head | `head@garrisol.in` | `password` | Command Overview |
| In-house sales | `sales1@garrisol.in`, `sales2@…` | `password` | Field portal |
| Agent | `agent@garrisol.in` | `password` | Field portal |
| Inventory | `inventory@garrisol.in` | `password` | OPS inventory |
| Accounts | `accounts@garrisol.in` | `password` | OPS accounts |

Buyer login is not seeded as a ready account. Staff create it per customer (see CRM below). Username is the customer code.

Seeded demo data: 10 customers, 10 products, 15 batches (3 near expiry), 25 orders, about 30 invoices, about 20 receipts, 40 visits, monthly targets for the two in-house sales users.

---

## 2. The business workflow that is actually wired

This is the path a mill takes from first meeting to cash in the bank.

```
Lead (new mill)
  → visits and follow-ups
  → Onboarding wizard (KYC + credit + terms + documents)
  → Approvals queue (Sales Head L1, then Admin L2; the chain can be one step)
  → Customer record (auto customer code; owner = the person who submitted)
  → Sales order
       rate below floor or effective price → Price variance approval (order is blocked)
       order + outstanding above credit limit → Credit breach approval (order is blocked)
  → Dispatch (FEFO batch pick, stock deducted, delivery challan; partial dispatch allowed)
  → Invoice (CGST+SGST if the customer state is 33 Tamil Nadu, otherwise IGST)
  → Accounts records a receipt against invoices
  → The customer’s owner gets an in-app notification of the receipt
```

Side door, after the customer exists: staff can create a **buyer login**. The mill then places its own orders at `/buyer`. Those orders are owned by the customer’s salesperson and priced at the effective rate. The buyer cannot type a custom rate.

**What the original brief says that the code does not do**

- There is **no** “terms mismatch” approval. An order is not blocked because the requested payment terms differ from the approved terms. `PROJECT_CONTEXT.md` step 5c is ahead of the code.
- The brief parked a customer portal as “v2”. **That portal is built** (Dashboard 3). Commission math, geo-tagging, email, GSTR export, shared ownership, and multi-warehouse transfers are still not built.

---

## 3. Dashboard 1 — Command console (staff)

One shell, four workspaces. Home for non-portal users is **Command → Overview**.

### 3.1 COMMAND — control room

| Screen | Route | What it does |
|---|---|---|
| Overview | `/command/overview` | Live KPIs, booked vs billed vs collected chart, receivables ageing. Rollups are cached. |
| Approvals | `/command/approvals` | Queue of pending approvals. |
| Approval detail | `/command/approvals/{id}` | The decision page. |
| Set Targets | `/command/targets` | Monthly booked and collected targets for in-house sales. |
| Performance | `/command/performance` | Performance board against those targets. |

**New-customer approval detail** shows KYC, contact, commercial terms, bank, documents, and visit context. It does not dump raw JSON.

- **Approve (Admin, when they can do L2):** creates the customer in one click, leaves the queue, and opens the CRM customer page. The owner is the user who submitted onboarding.
- **Send back or reject:** reopens the lead, restores the draft, creates an Onboarding follow-up due today, and notifies the agent with a link back into the wizard.

Approval types that exist:

| Type | When it is raised |
|---|---|
| New customer | Onboarding is submitted |
| Price variance | A line rate is below the effective or floor price |
| Credit breach | Order total plus outstanding exceeds the credit limit |
| Credit period | A credit-period change is requested from the customer |
| Special rate | A customer-specific price is requested |
| Credit note / Debit note | A note is raised and needs approval |
| Stock write-off / Stock adjustment | Inventory adjustment needs approval |

### 3.2 CRM — customers, leads, field activity

Sales Head and Admin use this. Agents do not; they use the field portal.

| Screen | Route | What it does |
|---|---|---|
| Customers | `/crm/customers` | List with KPI cards: All, Active, On hold, Blacklisted. Search. Columns: code, name, credit, period, outstanding, status, last order, Details. City, GSTIN, and owner are on the detail page, not the list. |
| Customer details | `/crm/customers/{id}` | Full customer file. See tabs below. |
| Buyer login | `/crm/customers/{id}/buyer-login` | Set or reset the mill’s password. Disable login. Username is the customer code. |
| Leads | `/crm/leads` | Create a lead, search, filter by status. |
| Onboarding | `/crm/onboarding/{lead?}` | Four-step wizard: KYC, Commercial, Documents, Review. Submit sends it to approvals. |
| Visit feed | `/crm/visits` | All visits. KPIs and filters: all people / field / in-house, person, company, outcome, type, dates. Sales Head assigns the follow-up owner and next date from here. |
| Follow-ups | `/crm/followups` | Open, overdue, due today, due soon. Filter by type and person. |
| Pipeline | `/crm/pipeline` | Visit pipeline board. Columns come from the pipeline service. |
| Sales team | `/crm/team` | Monthly performance of the sales team. Needs the targets permission. |
| Price lists | `/crm/pricelists` | **Placeholder.** The nav item does not manage prices. |

**Customer details tabs:** Overview, Profile, Commercial, Price list, Orders, Invoices, Payments, Ledger, Visits, Documents, Audit.

Overview shows outstanding, credit available, booked (6 months), collected (6 months), a booked-vs-collected chart, a credit doughnut, ageing bars, recent orders, and activity.

Actions on the customer: log a visit, create or manage buyer login, place a new order, request a credit change (goes to approval), request a special rate (goes to approval), export the ledger as CSV.

**Onboarding wizard (also used inside the field portal):**

1. KYC — name, GSTIN, PAN, MSME, bank, address, contacts. Empty optional GSTIN is cleaned up. GSTIN and PAN are validated.
2. Commercial — payment terms, credit limit (₹), credit period (days).
3. Documents — attachments stored on the local disk (swappable later).
4. Review — submit for approval. If review fails, the wizard jumps to the step that has the error.

Progress is saved on the lead (`onboarding_resume_step`), so a send-back can resume mid-wizard. A follow-up can be scheduled before the final submit.

### 3.3 OPS — orders through cash

| Screen | Route | What it does |
|---|---|---|
| Sales orders | `/ops/orders` | KPIs: All, Pending approval, Running, Invoiced, Cancelled. Search. Agent-placed and buyer-placed orders show up here. |
| New order | `/ops/orders/create` | Pick customer and lines. Price defaults to the effective rate. Server checks price and credit. |
| Order detail | `/ops/orders/{order}` | Lines, status, customer credit strip. If the order is waiting, a link opens the approval. |
| Dispatch queue | `/ops/dispatch` | Orders ready to ship. |
| Create dispatch | `/ops/dispatch/orders/{order}` | FEFO batch allocation, vehicle / e-way details. Partial dispatch is allowed. Stock is deducted inside a transaction. |
| Delivery challan | `/ops/dispatch/{dispatch}/challan` | Printable challan. |
| Invoices | `/ops/invoices` | Invoice list. |
| Raise invoice | `/ops/invoices/create/{dispatch}` | Invoice from a dispatch. Number comes from the atomic series. Due date = invoice date + credit period. |
| Invoice detail | `/ops/invoices/{invoice}` | Invoice file. |
| Print | `/ops/invoices/{invoice}/print` | Tax invoice print. |
| Current stock | `/ops/inventory/stock` | On-hand by batch. |
| Inward (GRN) | `/ops/inventory/inward` | Goods receipt. Quantity and rate must be above zero. Expiry cannot be in the past. |
| Outward / issue | `/ops/inventory/outward` | Issue stock out. |
| Adjustments | `/ops/inventory/adjustments` | Stock adjustment. Can raise a stock-adjustment or write-off approval. |
| Receivables | `/ops/accounts/receivables` | Who owes what. Ageing buckets: 0–15, 16–30, 31–60, 60+. |
| Payment receipts | `/ops/accounts/receipts` | Record a receipt and allocate it to invoices (partial, multi-invoice, oldest-first default). Saving notifies the customer’s owner. |
| Credit / debit notes | `/ops/accounts/notes` | Raise a credit or debit note. Goes through approval. |

**GST.** Intra-state (customer state code 33) is CGST + SGST. Any other state is IGST. HSN sits on the product line.

**Cash sale.** Invoice create can post a cash invoice. That uses the cash-invoice number series and writes a full receipt so the invoice is paid immediately. A normal tax invoice is the B2B type.

**Who does what.** Agents do not dispatch, raise invoices, or post receipts. Inventory runs stock and dispatch. Accounts runs invoices, receipts, notes, and receivables. Admin can do all of it.

### 3.4 CONTROL — masters, people, audit

| Screen | Route | What it does |
|---|---|---|
| Masters | `/control/masters` | Hub of drawers. See the list below. |
| Users & Roles | `/control/users` | Users, roles, audit. The real user-admin screen. |
| Audit | `/control/audit` | Redirects into Users & Roles, audit tab. |
| Settings | `/control/settings` | **Placeholder.** |

**Masters drawers (create and edit, except prices):**

- Categories
- Products (including CSV import)
- Customer price lists — **browse only**. A special rate is created on the customer and approved. This drawer only lists them.
- Suppliers
- Warehouses and storage locations
- Units of measure
- Payment terms
- Numbering series

**Lead sources are not in this hub.** They are edited at `/masters` (admin only). That page is a card grid whose only working drawer is lead sources (cold, referral, ads, and so on). It is used when an agent logs “how we met this mill”.

**Users & Roles:**

- Users table: search, type, role, customer count, last login, active flag.
- New user: name, email, type, role, phone, password, plus extra fields for agent / in-house.
- Edit, reset password, deactivate.
- Roles tab: permission matrix (view / create / edit / delete / approve, per module).
- Audit tab: mutation history.

A thinner create-user form still exists at `/users` (name, email, password, type). The full screen is Control → Users & Roles.

Staff can also edit their own profile at `/profile` (Breeze: name, email, password, delete account). Forgot-password email reset exists. Public registration is closed.

Staff login page (`/login`): form on the left, art panel on the right (“Specialty chemicals · Tamil Nadu”, “Command the full trade”).

---

## 4. Dashboard 2 — Field portal (agents and in-house sales)

Same staff login. These two roles never see CMD / CRM / OPS / CTRL.

Nav: **Today, Follow-ups, Dashboard, My Customers, Visits, Orders, Targets (in-house only), Notifications.**

There are two home-like screens. They are not the same page.

| Screen | Route | What it is |
|---|---|---|
| Today | `/portal` | A fork only: “Meet a new person” or “Existing customer”. Not a metrics page. After onboarding is submitted, the agent lands here. |
| Dashboard | `/portal/dashboard` | The numbers page: follow-ups due today or overdue, this person’s pending approvals, latest notifications, and (in-house only) month target progress. |

### Field workflow

1. **Today** — choose new person or existing customer.
2. **Meet new** (`/portal/meet-new`) — create a lead: company, contact, products discussed, source.
3. **Log the visit** (`/portal/meet/{lead}/visit`) — what they said, outcome, next action. This creates a typed follow-up.
4. **Onboarding** (`/portal/onboarding/{lead}`) — the same four-step wizard as CRM. Submit puts it on the approvals queue. If it is sent back, the agent gets an Onboarding follow-up and a link to resume.
5. **My customers** (`/portal/customers`) — only customers they own. Opening one offers:
   - **New order** — same order rules as OPS. The order appears on OPS Sales Orders and on the portal Orders list.
   - **Collect payment** — **not finished.** The screen lets them pick or search an order. It does not take an amount, a mode, or write a receipt. Real collection is OPS → Accounts → Payment receipts.
   - **Relationship visit** — a check-in on an existing customer (visit type Recurring).
6. **Follow-ups** (`/portal/follow-ups`) — their open items. Types: Visit, Billing, Onboarding.
7. **Visits** (`/portal/visits`) — their visit list.
8. **Orders** (`/portal/orders`, create, show) — their orders only.
9. **Targets** (`/portal/targets`) — in-house sales only. Agents have no targets screen.
10. **Notifications** — bell items, for example “payment received” on their customer, with a link to the invoice.

Visit types in the system: New, Recurring, Follow-up, Call.

Follow-up types: Visit (prospect chase), Billing (collections chase), Onboarding (KYC / docs / send-back).

---

## 5. Dashboard 3 — Buyer portal (the mill)

This is a customer, not a staff user. The row must have buyer login enabled and a hashed password. Inactive customers, and customers who are not Active, cannot stay signed in.

### How the login is created

CRM → Customers → Details → **Create customer login** → `/crm/customers/{id}/buyer-login`.

Password minimum 6 characters, confirmed. Username = customer code. Login can be disabled. Last login is stored.

### Screens

| Screen | Route | What it does |
|---|---|---|
| Login | `/buyer/login` | Customer code + password. Full page reload after success. |
| Home | `/buyer` | Open orders, outstanding, credit available, booked 6 months, booked-vs-collected chart, credit doughnut, recent orders, open invoices. |
| Orders | `/buyer/orders` | That mill’s sales orders only. |
| Place order | `/buyer/orders/create` | Products and quantity. Rate is locked to the effective price (special rate if one is active, otherwise the standard rate). Same credit and price-variance gates as a staff order. The order is attributed to the customer’s owner. |
| Outstanding | `/buyer/outstanding` | Open invoices, a ledger slice, and the credit snapshot. Read only. |
| Products | `/buyer/products` | Active products with that customer’s effective rate. |

The buyer cannot see other customers, change a price, approve anything, dispatch, or pay inside the portal. They also cannot download a full statement beyond the outstanding page, and they cannot see the delivery challan.

---

## 6. Roles

Permissions are `module.action` (view, create, edit, delete, approve) on: masters, users, customers, approvals, visits, orders, dispatch, invoices, inventory, accounts, targets, settings, audit.

| Role | Lands in | What they can do |
|---|---|---|
| Admin | Command console | Everything. Can finish a two-step approval alone when they are the L2 approver. |
| Sales Head | Command console | Customers, visits, orders, approvals (first approver), dispatch and invoices as read, targets as read, audit as read. Assigns follow-ups from the visit feed. |
| In-house sales | Field portal | Own book. Creates customers, visits, orders. Sees own targets. |
| Agent | Field portal | Own book only. Creates customers, visits, orders. No targets. Cannot edit customers beyond create. |
| Inventory | Command console, OPS inventory | Stock, GRN, outward, adjustments, dispatch create, orders as read, masters as read. |
| Accounts | Command console, OPS accounts | Invoices, receipts, credit/debit notes, receivables. Orders and dispatch as read. |
| Buyer (customer) | `/buyer` only | Own orders, outstanding, products, place order. |

Route middleware checks the permission. Livewire actions check policies. “Own only” is enforced in queries and policies, not only by hiding buttons.

---

## 7. Rules that run under every screen

These are implemented in services, not only in the UI.

**Number series.** Every commercial number is taken inside a database transaction with a row lock, so two people cannot get the same number. Format is financial-year prefixed, for example `GAR/INV/26-27/0001`. Series that exist:

| Key | Example prefix | Used for |
|---|---|---|
| SO | `GAR/SO/…` | Sales orders |
| INVOICE | `GAR/INV/…` | Tax invoices |
| CASH_INVOICE | `GAR/CINV/…` | Cash invoices |
| GRN | `GAR/GRN/…` | Goods receipts |
| DISPATCH | `GAR/DSP/…` | Dispatches |
| RECEIPT | `GAR/RCP/…` | Payment receipts |
| CN / DN | `GAR/CN/…`, `GAR/DN/…` | Credit and debit notes |
| CUSTOMER | `GAR/CUST/…` | Customer codes |

**Pricing.** Effective price = the customer’s active special rate, otherwise the standard rate. A line below that price (or the floor) opens a price-variance approval and the order stays pending. Floor and effective checks are server-side.

**Credit.** Available credit = limit minus outstanding. Order total + outstanding above the limit opens a credit-breach approval and the order stays pending. The customer page and the buyer home both show this snapshot.

**Dispatch.** FEFO (first expiry, first out). The sales order and each batch are locked during allocation so a batch cannot be oversold. Partial dispatch is allowed.

**Payments.** A receipt can be split across invoices, including partial amounts. Default allocation is oldest invoice first. On save, the owner is notified in the app: amount, invoice, mode. Payment modes exist as an enum (cash, bank, and related modes used by the receipt screen).

**Approvals.** Resolve (approve, send back, reject, approve with modification where the resolver supports it) locks the approval row. Each type has a resolver: new customer, order (price / credit), special rate, credit period, credit/debit note, stock adjustment, stock write-off.

**Audit.** Commercial models write an audit log on change (who, action, entity, before JSON, after JSON, IP). Payment recorded, PDC clear/bounce, and role-permission sync are written by hand. Soft deletes are used; records are not hard-deleted.

**Notifications.** In-app bell (database notifications). Mail is stubbed and off. Examples that work: approval sent back to the agent, payment received for the owner.

**Files.** Documents sit on the local disk behind a storage service so they can move to S3 later. Media library tables are migrated.

**Scheduler** (needs `php artisan schedule:work` or cron):

| Job | When |
|---|---|
| Sweep expired batches | Daily 01:15 |
| Mark overdue invoices | Daily 01:30 |

**Charts.** Chart.js on Command overview, customer overview, buyer home, and performance / targets.

**Search.** The staff top-bar global search is **not** a working cross-entity search. Each list has its own search.

---

## 8. Finished, thin, and not built

### Working end to end

- Lead → visit → onboarding → approval → customer, with the submitter as owner.
- Approve, send back, and reject on a new customer, including the agent’s follow-up to resume.
- Sales order with price and credit gates. Pending orders show in OPS and on the approval.
- Dispatch, GST invoice (including cash sale), receipts, receivables ageing, owner notification.
- Inventory: current stock, GRN, outward, adjustments (with approval).
- CRM customer list and the full customer file, including analytics and ledger CSV.
- Buyer credentials, buyer login, buyer dashboard, catalog, and self-serve order.
- Users and roles: create, edit, reset password, deactivate, permission matrix, audit tab.
- Masters listed in section 3.4, plus lead sources at `/masters`.
- Command overview, targets, and performance.
- Field portal: today, meet-new, visit, onboarding, follow-ups, orders, relationship visit, notifications, in-house targets.
- Permission hardening and a PHPUnit suite (see below).

### Screens that exist but are not the real process

| Item | Reality |
|---|---|
| CRM → Price Lists | Empty placeholder. Create a special rate on the customer. Browse them under Control → Masters → Customer Price Lists. |
| Lead sources | Edited at `/masters`, not inside Control → Masters. |
| `/users` | A second, thinner user form. Use Control → Users & Roles. |
| Control → Settings | Placeholder page. |
| Portal → Collect payment | Pick an order only. No amount, mode, or receipt. |
| Staff top-bar search | Not a working global search. |
| Buyer portal | Cannot pay, download a full statement, or open a challan. |

### In the original brief, not in the app

- Terms-mismatch approval on an order.
- Geo-tagging of visits.
- Outbound email (channel is stubbed).
- Commission calculation for agents.
- GSTR export.
- Shared ownership of a customer (one owner only).
- Transfers between warehouses.
- Open self-registration.

---

## 9. Tests that exist

`php artisan test`

The hardening suite (`tests/Feature/Hardening/HardeningSuiteTest.php`) covers:

- Number-series uniqueness when two requests contend for the next number.
- Order price-variance and credit-breach controls.
- Payment allocation math.
- An agent receiving 403 outside their own book.
- A batch cannot be oversold when two dispatches run together.

`tests/Feature/PortalMeetFlowTest.php` covers the field meet / visit flow. Auth, password, and profile tests from Breeze are still in the suite.

Pest is not installed. The suite is PHPUnit.

---

## 10. Golden path (about five minutes)

This is the story the README uses to prove the spine.

1. Login `agent@garrisol.in` / `password` → Portal.
2. New lead and onboarding. Example GSTIN `33AAAAA0000A1Z5`, credit limit ₹2,00,000, 30 days. Submit.
3. Login `head@garrisol.in` → Command → Approvals → approve L1.
4. Login `admin@garrisol.in` / `admin123` → Approvals → approve L2. Customer is created.
5. Login as the agent → Orders → New. Pick the customer, add a line at the standard rate, place the order. A rate under the floor waits for a price-variance approval.
6. Login as inventory (or admin) → OPS → Dispatch → open the approved order → FEFO allocate → post.
7. Accounts or admin → Invoices → create from that dispatch.
8. Accounts → Payment receipts → record and allocate to the invoice.
9. Agent portal → Notifications. “Payment received” links to the invoice.

Optional: Command Overview (KPIs, about 60 seconds of cache), Set Targets, and Performance for `sales1` / `sales2`.
