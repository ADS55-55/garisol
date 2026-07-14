You are building GARRISOL — an internal ERP + CRM for a specialty chemicals
trading company in Tamil Nadu, India. Read this file fully before any task.
Every future prompt assumes this context.

== BUSINESS ==
Garrisol sells packed chemicals B2B (textile mills, dyeing units). The system
replaces spreadsheets. It covers: customer onboarding with approvals, sales
orders with credit/price controls, batch-tracked inventory, GST invoicing,
payment collection tracking, a field-sales CRM, and sales targets.

== USERS & ROLES ==
- ADMIN (owner/CEO): sees everything, approves everything, sets targets.
- SALES_HEAD: sees all sales/CRM data, first-level approver, assigns follow-ups.
- IN_HOUSE_SALES: employee. Monthly targets. Owns assigned customers.
- AGENT: third-party commission salesperson. Owns assigned customers. No
  targets in v1. Sees ONLY their own customers/orders/visits/invoices.
- INVENTORY: stock, GRN inward, outward, adjustments.
- ACCOUNTS: invoices, payment receipts, credit/debit notes, receivables.
Data scoping rule (CRITICAL): "own only" access is enforced in Eloquent
queries via global/local scopes and Policies — never just hidden in Blade.

== CORE WORKFLOW (the spine — memorize) ==
1. Agent/in-house meets a NEW prospect → creates a LEAD → logs visits on it.
2. Lead ready → salesperson submits ONBOARDING: KYC (name, GSTIN, PAN, MSME,
   bank, address, contacts) + proposed payment terms + credit limit (₹) +
   credit period (days).
3. Onboarding enters the APPROVALS queue → Sales Head (L1) → Admin (L2)
   (chain configurable to 1-step). Approve / reject / send back /
   approve-with-modification.
4. On approval → CUSTOMER record created (auto customer code), lead's visit
   history transfers, customer assigned to one owner.
5. Salesperson picks a customer → SALES ORDER: lines from product masters.
   Effective price = customer special rate if active, else standard rate.
   Server-side checks:
     a. line rate below effective/floor price → PRICE_VARIANCE approval (hard block)
     b. order total + outstanding > credit limit → CREDIT_BREACH approval (hard block)
     c. requested terms ≠ approved terms → approval
6. Approved order → DISPATCH: FEFO batch allocation, stock DEDUCTED,
   delivery challan, vehicle/e-way details. Partial dispatch allowed.
7. Dispatch → INVOICE: GST tax invoice (HSN per line; CGST+SGST if
   intra-state [company state code 33, Tamil Nadu], else IGST), invoice
   number from an atomic series, due date = invoice date + credit period.
   Cash sale variant: paid immediately with a receipt.
8. ACCOUNTS records PAYMENT RECEIPTS allocated against specific invoices
   (partial + multi-invoice, oldest-first default). On save → database
   notification to the customer's owner: "₹X received against INV#Y via MODE".
9. Billed vs Collected rolls up per customer and per salesperson.
   Ageing buckets: 0-15 / 16-30 / 31-60 / 60+.
10. Every field interaction logged as a VISIT (what the customer said,
    outcome, next action). Sales Head reads the feed and ASSIGNS the
    follow-up owner + date.
11. TARGETS: Admin sets monthly Booked + Collected targets per in-house
    salesperson; daily run-rate derived; performance board compares.

== STACK (fixed — do not substitute) ==
- PHP 8.3, Laravel 11, MySQL 8
- Blade + Livewire 3 + Alpine.js + Tailwind CSS (Vite)
- livewire/volt optional; NO Inertia, NO React/Vue
- Auth: Laravel Breeze (Blade), sessions
- Roles/permissions: spatie/laravel-permission
- Media/files: local storage disk behind a StorageService (S3-swappable);
  spatie/laravel-medialibrary allowed for attachments
- Tables: Livewire-powered tables (build a shared DataTable component) —
  server-side pagination/search/sort
- Charts: Chart.js via Blade component wrappers
- Validation: Form Request classes for EVERY mutation
- Money: DECIMAL(14,2); shared helper format_inr() (₹12,45,600 grouping,
  ₹12.4L / ₹1.24Cr abbreviations) + amount_in_words() (lakh/crore system)
- Notifications: Laravel database notifications (bell UI); mail channel
  stubbed but disabled (v2)
- Queues: database driver; use jobs only where noted
- Timezone: Asia/Kolkata (app.timezone)

== CONVENTIONS ==
- All numbering series (SO/INV/GRN/CN/DN/RECEIPT/CUSTOMER/DISPATCH) come
  from a number_series table read with lockForUpdate() inside
  DB::transaction — atomic, never skipped, never reused, FY-prefixed
  (GAR/INV/26-27/0001). One NumberSeriesService::next(string $key).
- Soft deletes everywhere (SoftDeletes trait) — nothing hard-deletes.
- Every mutation writes audit_logs (user_id, action, entity_type,
  entity_id, before JSON, after JSON, ip, created_at) via a model
  observer + an AuditService for non-model events.
- Status enums as native PHP 8.3 backed enums in app/Enums.
- Business logic lives in app/Services (OrderService, DispatchService,
  InvoiceService, PaymentService, ApprovalService, PricingService,
  CreditService, PerformanceService) — controllers and Livewire
  components stay thin.
- Authorization: Policies per model + Gate::before for ADMIN. Ownership
  scoping via a reusable OwnedByUser local scope.

== V2 PARKING LOT (do NOT build unless asked) ==
Geo-tagging, automated emails, customer portal, commission math, GSTR
export, shared customer ownership, multi-warehouse transfers.

Acknowledge you have read this, then wait for the next instruction.