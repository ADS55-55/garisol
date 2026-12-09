<?php

namespace App\Services\Reports;

class ReportCatalog
{
    /**
     * @return array<string, array{label:string,icon:string,source:string,who:string,route:string}>
     */
    public static function groups(): array
    {
        return [
            'sales' => ['label' => 'Sales', 'icon' => 'trending-up', 'source' => 'OPS + CRM', 'who' => 'Management, Sales Head', 'route' => 'reports.sales'],
            'collections' => ['label' => 'Collections & receivables', 'icon' => 'wallet', 'source' => 'ACCTS', 'who' => 'Management, Accounts', 'route' => 'reports.collections'],
            'inventory' => ['label' => 'Inventory, samples & trials', 'icon' => 'boxes', 'source' => 'INV', 'who' => 'Management, Inventory', 'route' => 'reports.inventory'],
            'ops' => ['label' => 'Invoicing & dispatch', 'icon' => 'truck', 'source' => 'OPS', 'who' => 'Management, Invoicing, Dispatch', 'route' => 'reports.invoicing'],
            'hr' => ['label' => 'HR', 'icon' => 'id-card', 'source' => 'HR', 'who' => 'Management, HR', 'route' => 'reports.hr'],
            'management' => ['label' => 'Management', 'icon' => 'briefcase', 'source' => 'All modules', 'who' => 'Management', 'route' => 'reports.management'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        $c = fn (string $key, string $label, string $type = 'text') => compact('key', 'label', 'type');

        return [
            self::r('s1', 'sales', 'Daily activity per salesperson', 'What did each salesperson do in this period — visits, orders and collections?', 'CRM visits · OPS orders · ACCTS receipts', ['salesperson'], [$c('name', 'Salesperson'), $c('visits', 'Visits', 'number'), $c('orders', 'Orders', 'number'), $c('booked', 'Booked', 'money'), $c('collected', 'Collections', 'money')]),
            self::r('s2', 'sales', 'Visit-report compliance (48h)', 'Who is submitting visit reports on time, and who is late?', 'CRM visit reports', ['salesperson'], [$c('name', 'Salesperson'), $c('visits', 'Visits', 'number'), $c('on_time', 'On time', 'number'), $c('late', 'Late', 'number'), $c('compliance', 'Compliance', 'percent')]),
            self::r('s3', 'sales', 'Daily sales summary', 'How much did we book in this period, and on which orders?', 'OPS orders', ['salesperson'], [$c('order', 'Order'), $c('customer', 'Customer'), $c('salesperson', 'Salesperson'), $c('value', 'Value', 'money'), $c('status', 'Status')], true),
            self::r('s4', 'sales', 'Weekly sales summary', 'How did each week compare with the one before?', 'OPS orders', [], [$c('week', 'Week'), $c('orders', 'Orders', 'number'), $c('booked', 'Booked', 'money'), $c('billed', 'Billed', 'money'), $c('change', 'vs previous week', 'percent')]),
            self::r('s5', 'sales', 'Month-to-date sales performance', 'Where are we this month against last month and the booked target?', 'OPS + CMD targets', [], [$c('measure', 'Measure'), $c('mtd', 'MTD', 'money'), $c('last', 'Same days last month', 'money'), $c('target', 'Target', 'money')]),
            self::r('s6', 'sales', 'Sales register', 'Every billed line, by product, customer and salesperson.', 'OPS invoices', ['salesperson'], [$c('date', 'Date', 'date'), $c('invoice', 'Invoice'), $c('customer', 'Customer'), $c('product', 'Product'), $c('qty', 'Qty', 'number'), $c('value', 'Value', 'money'), $c('salesperson', 'Salesperson')], true),
            self::r('s7', 'sales', 'Order status & pending orders', 'Which orders are still open, and for how much?', 'OPS orders', ['salesperson'], [$c('order', 'Order'), $c('customer', 'Customer'), $c('date', 'Date', 'date'), $c('status', 'Status'), $c('value', 'Value', 'money')], true),
            self::r('s8', 'sales', 'Target vs achievement', 'How close is each in-house salesperson to this month’s target?', 'CMD targets · OPS · ACCTS', [], [$c('name', 'Salesperson'), $c('booked_target', 'Booked target', 'money'), $c('booked', 'Booked', 'money'), $c('booked_pct', '%', 'percent'), $c('collected_target', 'Collected target', 'money'), $c('collected', 'Collected', 'money'), $c('collected_pct', 'Collected %', 'percent')]),
            self::r('s9', 'sales', 'Team performance & leaderboard', 'Who is leading the team this month?', 'CRM · OPS · ACCTS', [], [$c('rank', '#', 'number'), $c('name', 'Salesperson'), $c('booked', 'Booked', 'money'), $c('collected', 'Collected', 'money'), $c('visits', 'Visits', 'number'), $c('new_customers', 'New customers', 'number'), $c('conversion', 'Conversion', 'percent')]),

            self::r('c1', 'collections', 'Daily collection summary', 'What came in during this period, from whom, and how?', 'ACCTS receipts', [], [$c('receipt', 'Receipt'), $c('customer', 'Customer'), $c('mode', 'Mode'), $c('reference', 'Reference'), $c('amount', 'Amount', 'money')], true),
            self::r('c2', 'collections', 'Outstanding position', 'How much is owed to us right now, by whom?', 'ACCTS ledger', [], [$c('customer', 'Customer'), $c('salesperson', 'Salesperson'), $c('limit', 'Credit limit', 'money'), $c('outstanding', 'Outstanding', 'money'), $c('overdue', 'Overdue', 'money'), $c('available', 'Available credit', 'money')], true),
            self::r('c3', 'collections', 'Receivables ageing', 'How old is the money owed — 0–15, 16–30, 31–60 and 60+ days?', 'ACCTS ledger', [], [$c('customer', 'Customer'), $c('b0', '0–15', 'money'), $c('b1', '16–30', 'money'), $c('b2', '31–60', 'money'), $c('b3', '60+', 'money'), $c('total', 'Total', 'money')], true),
            self::r('c4', 'collections', 'Customer-wise outstanding statement', 'A statement for one customer, with a running balance.', 'ACCTS ledger', ['customer'], [$c('date', 'Date', 'date'), $c('type', 'Type'), $c('reference', 'Reference'), $c('debit', 'Debit', 'money'), $c('credit', 'Credit', 'money'), $c('balance', 'Balance', 'money')]),
            self::r('c5', 'collections', 'Salesperson-wise collection performance', 'How much has each salesperson collected against what they billed?', 'ACCTS + OPS', [], [$c('name', 'Salesperson'), $c('billed', 'Billed', 'money'), $c('collected', 'Collected', 'money'), $c('efficiency', 'Efficiency', 'percent'), $c('overdue', 'Overdue in book', 'money')]),
            self::r('c6', 'collections', 'Overdue & escalation', 'Who must be chased — oldest invoice, days and amount?', 'ACCTS ledger', [], [$c('customer', 'Customer'), $c('invoice', 'Oldest invoice'), $c('days', 'Days', 'number'), $c('overdue', 'Overdue', 'money'), $c('salesperson', 'Salesperson')]),
            self::r('c7', 'collections', 'Payment mode analysis', 'How do customers pay — cash, UPI, NEFT, cheque, PDC?', 'ACCTS receipts', [], [$c('mode', 'Mode'), $c('receipts', 'Receipts', 'number'), $c('amount', 'Amount', 'money'), $c('share', 'Share', 'percent')], true),

            self::r('i1', 'inventory', 'Current stock position', 'What do we have, in which batch and location, and what is it worth?', 'INV stock ledger', [], [$c('product', 'Product'), $c('batch', 'Batch'), $c('location', 'Warehouse · zone'), $c('qty', 'Qty', 'number'), $c('value', 'Value', 'money'), $c('expiry', 'Expiry', 'date')], true),
            self::r('i2', 'inventory', 'Stock movement', 'What came in and what went out for each product?', 'INV stock ledger', [], [$c('product', 'Product'), $c('inward', 'Inward', 'number'), $c('outward', 'Outward', 'number'), $c('adjust', 'Adjust', 'number'), $c('closing', 'Closing', 'number')]),
            self::r('i3', 'inventory', 'Batch traceability', 'Where did each batch move, and which document moved it?', 'INV ledger · OPS dispatch', [], [$c('date', 'Date', 'date'), $c('batch', 'Batch'), $c('product', 'Product'), $c('event', 'Event'), $c('qty', 'Qty', 'number')]),
            self::r('i4', 'inventory', 'Near-expiry & expired stock', 'What will expire soon, and what already has?', 'INV batches', [], [$c('product', 'Product'), $c('batch', 'Batch'), $c('expiry', 'Expiry', 'date'), $c('days', 'Days left', 'number'), $c('qty', 'Qty', 'number'), $c('value', 'Value', 'money'), $c('status', 'Status')]),
            self::r('i5', 'inventory', 'Below reorder level', 'What needs to be reordered?', 'INV stock · CTRL products', [], [$c('product', 'Product'), $c('available', 'Available', 'number'), $c('reorder', 'Reorder level', 'number'), $c('short', 'Short by', 'number')]),
            self::r('i6', 'inventory', 'Sample issue report', 'Which samples went out, to whom, and for how much quantity?', 'INV samples', [], [$c('date', 'Date', 'date'), $c('sample', 'Issue'), $c('product', 'Product'), $c('qty', 'Qty', 'number'), $c('customer', 'Customer / lead'), $c('salesperson', 'Salesperson')]),
            self::r('i7', 'inventory', 'Sample received / trial pending', 'Which samples are still open and waiting?', 'INV samples', [], [$c('sample', 'Sample'), $c('product', 'Product'), $c('customer', 'Customer / lead'), $c('days', 'Days waiting', 'number'), $c('salesperson', 'Salesperson'), $c('status', 'Status')]),
            self::r('i8', 'inventory', 'Trial history (version-wise)', 'What happened in each trial version of a sample?', 'INV trials', [], [$c('sample', 'Sample'), $c('version', 'Version'), $c('party', 'Party'), $c('result', 'Result'), $c('note', 'What changed')]),
            self::r('i9', 'inventory', 'Trial result / score', 'How do open and closed samples stand, by product?', 'INV samples', [], [$c('product', 'Product'), $c('samples', 'Samples', 'number'), $c('open', 'Open', 'number'), $c('closed', 'Closed', 'number')]),
            self::r('i10', 'inventory', 'Third-party trial report', 'Which samples name an outside party?', 'INV samples', [], [$c('sample', 'Sample'), $c('product', 'Product'), $c('party', 'Party'), $c('status', 'Status'), $c('result', 'Result')]),
            self::r('i11', 'inventory', 'Retrial / pending action', 'Which samples are still open and need a decision?', 'INV samples', [], [$c('sample', 'Sample'), $c('product', 'Product'), $c('customer', 'Customer'), $c('status', 'Status'), $c('salesperson', 'Owner')]),
            self::r('i12', 'inventory', 'Stock variance & adjustment', 'Where did stock move as an adjustment or write-off?', 'INV movements', [], [$c('date', 'Date', 'date'), $c('product', 'Product'), $c('batch', 'Batch'), $c('type', 'Type'), $c('qty', 'Qty', 'number'), $c('note', 'Note')]),

            self::r('o1', 'ops', 'Daily invoicing summary', 'What did we bill in this period?', 'OPS invoices', [], [$c('invoice', 'Invoice'), $c('customer', 'Customer'), $c('taxable', 'Taxable', 'money'), $c('gst', 'GST', 'money'), $c('total', 'Total', 'money')], true),
            self::r('o2', 'ops', 'Pending invoice balance', 'Which orders still have value that is not the same as a later invoice check?', 'OPS orders', [], [$c('order', 'Order'), $c('customer', 'Customer'), $c('ordered', 'Ordered', 'money'), $c('status', 'Status'), $c('age', 'Age', 'number')]),
            self::r('o3', 'ops', 'Dispatch register', 'Everything that left on a delivery challan.', 'OPS dispatch', [], [$c('challan', 'Challan'), $c('date', 'Date', 'date'), $c('customer', 'Customer'), $c('qty', 'Qty', 'number'), $c('vehicle', 'Vehicle'), $c('status', 'Delivery')]),
            self::r('o4', 'ops', 'Pending dispatch', 'Which challans are not yet completed?', 'OPS dispatch queue', [], [$c('challan', 'Challan'), $c('customer', 'Customer'), $c('date', 'Date', 'date'), $c('vehicle', 'Vehicle'), $c('driver', 'Delivery person'), $c('status', 'Status')]),
            self::r('o5', 'ops', 'Delivery completion & proof of delivery', 'Which deliveries are done, and who drove them?', 'OPS deliveries', [], [$c('challan', 'Challan'), $c('customer', 'Customer'), $c('driver', 'Delivery person'), $c('date', 'Date', 'date'), $c('status', 'Status'), $c('vehicle', 'Vehicle')]),

            self::r('h1', 'hr', 'Employee master & headcount', 'Who works here, and how many are active?', 'HR employees', [], [$c('code', 'Code'), $c('name', 'Employee'), $c('department', 'Department'), $c('designation', 'Designation'), $c('branch', 'Branch'), $c('joined', 'Joined', 'date'), $c('status', 'Status')]),
            self::r('h2', 'hr', 'Daily / monthly attendance', 'Who was present, absent, late or on leave?', 'HR attendance', [], [$c('name', 'Employee'), $c('present', 'Present', 'number'), $c('leave', 'Leave', 'number'), $c('absent', 'Absent', 'number'), $c('late', 'Late', 'number'), $c('half', 'Half days', 'number')]),
            self::r('h3', 'hr', 'Leave balance & utilisation', 'How much leave has each person used, and what is left?', 'HR leave', [], [$c('name', 'Employee'), $c('type', 'Type'), $c('entitled', 'Entitled', 'number'), $c('used', 'Used', 'number'), $c('left', 'Left', 'number')]),
            self::r('h4', 'hr', 'Leave requests', 'What leave was asked for, and what was decided?', 'HR leave · CMD approvals', [], [$c('name', 'Employee'), $c('type', 'Type'), $c('from', 'From', 'date'), $c('to', 'To', 'date'), $c('days', 'Days', 'number'), $c('status', 'Status')]),
            self::r('h5', 'hr', 'Payslip status (month-wise)', 'Has a payroll run been calculated and published?', 'HR payroll', [], [$c('month', 'Month'), $c('employees', 'Employees', 'number'), $c('status', 'Status'), $c('net', 'Net pay', 'money')], false, true),
            self::r('h6', 'hr', 'PF & ESI summary', 'What PF and ESI was calculated on the latest payroll runs?', 'HR payroll', [], [$c('month', 'Month'), $c('pf_members', 'PF members', 'number'), $c('pf', 'PF EE + ER', 'money'), $c('esi_members', 'ESI members', 'number'), $c('esi', 'ESI EE + ER', 'money')], false, true),
            self::r('h7', 'hr', 'New joiners', 'Who joined in this period?', 'HR employees', [], [$c('code', 'Code'), $c('name', 'Employee'), $c('department', 'Department'), $c('designation', 'Designation'), $c('joined', 'Joined', 'date')]),
            self::r('h8', 'hr', 'Exits & attrition', 'Who left, why, and what is the attrition rate?', 'HR exits', [], [$c('name', 'Employee'), $c('department', 'Department'), $c('last', 'Last day', 'date'), $c('reason', 'Reason'), $c('status', 'Type')]),
            self::r('h9', 'hr', 'Department-wise movement', 'How does headcount sit in each department right now?', 'HR employees', [], [$c('department', 'Department'), $c('active', 'Active', 'number'), $c('notice', 'On notice', 'number'), $c('exited', 'Exited', 'number'), $c('closing', 'Closing', 'number')]),

            self::r('m1', 'management', 'Consolidated MIS', 'One page: sales, collections, outstanding, stock and headcount.', 'OPS · ACCTS · INV · HR', [], [$c('area', 'Area'), $c('measure', 'Measure'), $c('value', 'This period', 'money')]),
            self::r('m2', 'management', 'Booked vs billed vs collected', 'How much of what we sell do we bill and collect, month by month?', 'OPS · ACCTS', [], [$c('month', 'Month'), $c('booked', 'Booked', 'money'), $c('billed', 'Billed', 'money'), $c('collected', 'Collected', 'money'), $c('billed_pct', 'Billed %', 'percent'), $c('collected_pct', 'Collected %', 'percent')]),
            self::r('m3', 'management', 'Customer grade distribution', 'How many customers sit in each grade, and what have they been billed?', 'CRM · CTRL grading', [], [$c('grade', 'Grade'), $c('customers', 'Customers', 'number'), $c('billed', 'Billed', 'money')]),
            self::r('m4', 'management', 'Dormant customers', 'Who has not been billed for at least the dormant-days setting?', 'OPS invoices · CRM', [], [$c('customer', 'Customer'), $c('last', 'Last invoice', 'date'), $c('days', 'Days', 'number'), $c('owner', 'Owner')]),
            self::r('m5', 'management', 'Approval history & audit', 'What was approved, sent back or rejected, and when?', 'CMD approvals · CTRL audit', [], [$c('id', 'Request'), $c('type', 'Type'), $c('status', 'Decision'), $c('by', 'By'), $c('when', 'When', 'date')]),
            self::r('m6', 'management', 'Sampling / trial ageing & outcome', 'How many samples are open or closed?', 'INV samples', [], [$c('status', 'Status'), $c('samples', 'Samples', 'number')]),
            self::r('m7', 'management', 'Visit-reporting compliance summary', 'Are in-house staff and agents logging visits on time?', 'CRM visit reports', [], [$c('team', 'Team'), $c('visits', 'Visits', 'number'), $c('on_time', 'On time', 'number'), $c('late', 'Late', 'number'), $c('compliance', 'Compliance', 'percent')]),
        ];
    }

    public static function find(string $key): ?array
    {
        foreach (self::all() as $report) {
            if ($report['key'] === $key) {
                return $report;
            }
        }

        return null;
    }

    /**
     * @param  list<array{key:string,label:string,type:string}>  $columns
     * @param  list<string>  $filters
     * @return array<string, mixed>
     */
    private static function r(string $key, string $group, string $title, string $question, string $source, array $filters, array $columns, bool $total = false, bool $salary = false): array
    {
        return compact('key', 'group', 'title', 'question', 'source', 'filters', 'columns', 'total', 'salary');
    }
}
