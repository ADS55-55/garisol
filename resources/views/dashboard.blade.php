@php
    $deals = [
        ['Kongu Fabrics', '₹3.2L', 'Lead', 'VA', ['Soda Ash Dense'], 3],
        ['Sakthi Enterprises', '₹1.85L', 'Lead', 'SB', ['Citric Acid Mono'], 6],
        ['Bannari Dyeworks', '₹8.6L', 'Contacted', 'RK', ['H₂O₂ 50%', 'Acetic Acid'], 9],
        ['KPR Fabrics', '₹12.46L', 'Quoted', 'PM', ['NaOH Flakes', 'Soda Ash'], 11],
        ['Anand Processors', '₹4.2L', 'Quoted', 'RK', ['HCl 33%'], 5],
        ['Vardhman Textile', '₹9.3L', 'Negotiating', 'VA', ['Sulphuric Acid 98%'], 34],
        ['Coimbatore Dyeing Mills', '₹7.8L', 'Order Placed', 'RK', ['Caustic Soda Lye'], 4],
        ['KPR Fabrics', '₹11.2L', 'Invoiced', 'VA', ['NaOH Flakes'], 15],
        ['Sri Venkateshwara Textiles', '₹14.5L', 'Collected', 'PM', ['H₂O₂ 50%'], 2],
    ];
    $stages = ['Lead', 'Contacted', 'Quoted', 'Negotiating', 'Order Placed', 'Invoiced', 'Collected'];
    $customers = [
        ['GAR-C-012','Sri Venkateshwara Textiles','Tirupur','Priya M','₹50L',60,'₹42.3L',85,'₹0','Active'],
        ['GAR-C-008','Coimbatore Dyeing Mills','Coimbatore','Suresh B','₹30L',45,'₹28.7L',96,'₹4.2L','Active'],
        ['GAR-C-021','Anand Processors Pvt Ltd','Karur','Rajesh K','₹25L',45,'₹11.8L',47,'₹0','Active'],
        ['GAR-C-003','KPR Fabrics','Coimbatore','Priya M','₹40L',60,'₹38.2L',96,'₹6.4L','Active'],
        ['GAR-C-017','Lakshmi Chemicals & Co','Erode','Vignesh A','₹15L',30,'₹14.7L',98,'₹3.9L','Limit Breached'],
        ['GAR-C-025','Sakthi Enterprises','Salem','Suresh B','₹20L',30,'₹19.3L',97,'₹7.2L','On Hold'],
        ['GAR-C-014','Bannari Dyeworks','Sathyamangalam','Rajesh K','₹25L',45,'₹6.4L',26,'₹0','Active'],
        ['GAR-C-031','Kongu Fabrics','Perundurai','Vignesh A','₹12L',30,'₹0',0,'₹0','New'],
    ];
    $leads = [
        ['Rathna Textiles','Ramesh Kumar','Tirupur','Hot',['NaOH Flakes','Soda Ash'],'Vignesh A','4'],
        ['Green Valley Dyers','S. Anand','Erode','Warm',['H₂O₂ 50%'],'Suresh B','2'],
        ['Cauvery Processing','Meena R','Karur','Hot',['Caustic Soda Lye','HCl 33%'],'Priya M','3'],
        ['Sri Murugan Mills','K. Palanisamy','Salem','Warm',['Acetic Acid'],'Rajesh K','1'],
        ['Deepam Fabrics','Vijay S','Coimbatore','Cold',['Sodium Sulphate'],'Vignesh A','1'],
        ['Sri Sakthi Dyeing','Bala G','Tirupur','Hot',['Sulphuric Acid 98%','Soda Ash'],'Suresh B','5'],
    ];
    $visits = [
        ['Vignesh A','VA','Today · 10:24 AM','Rathna Textiles','NEW','We are shifting two units to a new bleaching line next month. If your peroxide grade holds concentration, we can move ₹8–10L a month to you.','Needs Quote','Send formal quote with volume slab'],
        ['Priya M','PM','Today · 9:10 AM','Sri Venkateshwara Textiles','RECURRING','Payment for the last two invoices will clear by Friday. Please do not hold the next dispatch; caustic stock is running low.','Order Placed','Confirm dispatch and follow payment'],
        ['Suresh B','SB','Yesterday · 4:45 PM','Sakthi Enterprises','FOLLOW-UP','Your rate is ₹200 higher than SPIC. Match it and I will give you the full monthly order.','Negotiating','Escalate price variance'],
        ['Rajesh K','RK','Yesterday · 2:30 PM','Bannari Dyeworks','RECURRING','All good with the last batch. Send the same acetic acid grade and quantity.','Order Placed','Book repeat order'],
    ];
    $followups = [
        ['Sakthi Enterprises','Escalate ₹200 price variance','Karthik R','Overdue · 2d','Overdue'],
        ['Lakshmi Chemicals','Credit-period override decision','Karthik R','Overdue · 1d','Overdue'],
        ['Sri Venkateshwara','Confirm dispatch + payment','Priya M','Today · 2 PM','Today'],
        ['Cauvery Processing','Arrange sample dispatch','Manoj T','Today · 4 PM','Today'],
        ['Rathna Textiles','Send formal volume quote','Priya M','Tomorrow','This Week'],
        ['Coimbatore Dyeing','Follow quote decision','Suresh B','12 Jul','This Week'],
        ['Sri Murugan Mills','September reminder','Rajesh K','01 Sep','Later'],
    ];
    $team = [
        ['Priya M','PM','In-House','₹60L','₹65.4L','₹51.2L',109],
        ['Rajesh K','RK','In-House','₹50L','₹43.8L','₹39.6L',88],
        ['Karthik R','KR','Sales Head','₹80L','₹78.2L','₹72.4L',98],
        ['Vignesh A','VA','Agent','—','₹52.1L','₹34.8L',67],
        ['Suresh B','SB','Agent','—','₹39.6L','₹26.4L',67],
    ];
    $prices = [
        ['Sri Venkateshwara Textiles','Sodium Hydroxide Flakes','₹4,200','₹3,980','-5.2%','Active'],
        ['Coimbatore Dyeing Mills','Hydrogen Peroxide 50%','₹3,600','₹3,420','-5.0%','Active'],
        ['KPR Fabrics','Soda Ash Dense','₹2,800','₹2,650','-5.4%','Active'],
        ['Sakthi Enterprises','Citric Acid Monohydrate','₹9,800','₹9,500','-3.1%','Pending'],
        ['Vardhman Textile','Sulphuric Acid 98%','₹2,200','₹1,980','-10.0%','Below Floor'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>GARRISOL · Admin Console</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div
    x-data="{
        theme: localStorage.getItem('garrisol-theme') || 'dark',
        workspace: 'CRM',
        screen: 'pipeline',
        sidebar: false,
        modal: null,
        screens: {
            overview: 'Overview', approvals: 'Approvals', targets: 'Targets & Performance',
            pipeline: 'Pipeline', customers: 'Customers', leads: 'Leads', visits: 'Visit Feed',
            followups: 'Follow-Ups', team: 'Sales Team', pricelists: 'Price Lists',
            orders: 'Sales Orders', dispatch: 'Dispatch', invoices: 'Invoices',
            stock: 'Current Stock', inward: 'Inward (GRN)', outward: 'Outward / Issue',
            receivables: 'Receivables', receipts: 'Payment Receipts', notes: 'Credit / Debit Notes',
            masters: 'Masters', users: 'Users & Roles', audit: 'Audit Log', settings: 'Settings'
        },
        go(workspace, screen) { this.workspace = workspace; this.screen = screen; this.sidebar = false; this.$nextTick(() => window.refreshIcons()) },
        toggleTheme() { this.theme = this.theme === 'dark' ? 'light' : 'dark'; localStorage.setItem('garrisol-theme', this.theme) }
    }"
    x-bind:data-theme="theme"
    class="gr-shell"
>
    <aside class="gr-sidebar" x-bind:class="{ 'open': sidebar }">
        <div class="gr-brand">
            <span class="gr-logo">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none"><path d="M12 2 21 7v10l-9 5-9-5V7l9-5Z" stroke="currentColor" stroke-width="1.6" fill="rgba(31,122,76,.15)"/><path d="m12 7 4.5 2.5v5L12 17l-4.5-2.5v-5L12 7Z" fill="#1f7a4c"/></svg>
            </span>
            GARRISOL
        </div>
        <div class="gr-workspaces">
            <button class="gr-workspace" x-bind:class="{active: workspace === 'COMMAND'}" x-on:click="go('COMMAND','overview')"><i data-lucide="command"></i><span>CMD</span></button>
            <button class="gr-workspace" x-bind:class="{active: workspace === 'CRM'}" x-on:click="go('CRM','pipeline')"><i data-lucide="contact"></i><span>CRM</span></button>
            <button class="gr-workspace" x-bind:class="{active: workspace === 'OPS'}" x-on:click="go('OPS','orders')"><i data-lucide="package"></i><span>OPS</span></button>
            <button class="gr-workspace" x-bind:class="{active: workspace === 'CONTROL'}" x-on:click="go('CONTROL','masters')"><i data-lucide="shield-check"></i><span>CTRL</span></button>
        </div>
        <nav class="gr-nav">
            <div class="gr-nav-label">Workspace · <span x-text="workspace"></span></div>
            <template x-if="workspace === 'COMMAND'"><div>
                <button class="gr-nav-item" x-bind:class="{active:screen==='overview'}" x-on:click="screen='overview'"><i data-lucide="layout-dashboard"></i><span>Overview</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='approvals'}" x-on:click="screen='approvals'"><i data-lucide="badge-check"></i><span>Approvals</span><span class="gr-badge">7</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='targets'}" x-on:click="screen='targets'"><i data-lucide="target"></i><span>Targets & Performance</span></button>
            </div></template>
            <template x-if="workspace === 'CRM'"><div>
                <button class="gr-nav-item" x-bind:class="{active:screen==='pipeline'}" x-on:click="screen='pipeline'"><i data-lucide="kanban-square"></i><span>Pipeline</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='customers'}" x-on:click="screen='customers'"><i data-lucide="building-2"></i><span>Customers</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='leads'}" x-on:click="screen='leads'"><i data-lucide="sparkles"></i><span>Leads</span><span class="gr-badge">12</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='visits'}" x-on:click="screen='visits'"><i data-lucide="activity"></i><span>Visit Feed</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='followups'}" x-on:click="screen='followups'"><i data-lucide="bell-ring"></i><span>Follow-Ups</span><span class="gr-badge danger">3</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='team'}" x-on:click="screen='team'"><i data-lucide="users"></i><span>Sales Team</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='pricelists'}" x-on:click="screen='pricelists'"><i data-lucide="tags"></i><span>Price Lists</span></button>
            </div></template>
            <template x-if="workspace === 'OPS'"><div>
                <div class="gr-nav-label">Sales</div>
                <button class="gr-nav-item" x-bind:class="{active:screen==='orders'}" x-on:click="screen='orders'"><i data-lucide="file-text"></i><span>Sales Orders</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='dispatch'}" x-on:click="screen='dispatch'"><i data-lucide="truck"></i><span>Dispatch</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='invoices'}" x-on:click="screen='invoices'"><i data-lucide="receipt"></i><span>Invoices</span></button>
                <div class="gr-nav-label">Inventory</div>
                <button class="gr-nav-item" x-bind:class="{active:screen==='stock'}" x-on:click="screen='stock'"><i data-lucide="boxes"></i><span>Current Stock</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='inward'}" x-on:click="screen='inward'"><i data-lucide="package-plus"></i><span>Inward (GRN)</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='outward'}" x-on:click="screen='outward'"><i data-lucide="package-minus"></i><span>Outward / Issue</span></button>
                <div class="gr-nav-label">Accounts</div>
                <button class="gr-nav-item" x-bind:class="{active:screen==='receivables'}" x-on:click="screen='receivables'"><i data-lucide="wallet-cards"></i><span>Receivables</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='receipts'}" x-on:click="screen='receipts'"><i data-lucide="banknote"></i><span>Payment Receipts</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='notes'}" x-on:click="screen='notes'"><i data-lucide="file-minus-2"></i><span>Credit / Debit Notes</span></button>
            </div></template>
            <template x-if="workspace === 'CONTROL'"><div>
                <button class="gr-nav-item" x-bind:class="{active:screen==='masters'}" x-on:click="screen='masters'"><i data-lucide="database"></i><span>Masters</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='users'}" x-on:click="screen='users'"><i data-lucide="user-cog"></i><span>Users & Roles</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='audit'}" x-on:click="screen='audit'"><i data-lucide="scroll-text"></i><span>Audit Log</span></button>
                <button class="gr-nav-item" x-bind:class="{active:screen==='settings'}" x-on:click="screen='settings'"><i data-lucide="settings"></i><span>Settings</span></button>
            </div></template>
        </nav>
        <div class="gr-user">
            <span class="gr-avatar">AD</span>
            <div style="min-width:0;flex:1">
                <div style="font-size:13px;font-weight:600">{{ auth()->user()->name }}</div>
                <div class="gr-quiet" style="font-size:11px">CEO · Admin</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="gr-icon-btn" type="submit" title="Log out"><i data-lucide="log-out"></i></button></form>
        </div>
    </aside>

    <div class="gr-page">
        <header class="gr-topbar">
            <button class="gr-icon-btn gr-mobile-toggle" x-on:click="sidebar = !sidebar" aria-label="Toggle sidebar"><i data-lucide="menu"></i></button>
            <div class="gr-breadcrumb"><span x-text="workspace"></span><span class="gr-quiet">›</span><strong style="color:var(--text)" x-text="screens[screen]"></strong></div>
            <div class="gr-spacer"></div>
            <button class="gr-search" x-on:click="modal='search'"><i data-lucide="search"></i><span style="flex:1;text-align:left">Search anything…</span><kbd class="gr-mono">⌘K</kbd></button>
            <button class="gr-btn"><i data-lucide="calendar-days"></i><span>Jul 2026</span></button>
            <button class="gr-icon-btn" title="Notifications" style="position:relative"><i data-lucide="bell"></i><span style="position:absolute;right:7px;top:7px;width:6px;height:6px;border-radius:50%;background:var(--danger)"></span></button>
            <button class="gr-icon-btn" x-on:click="toggleTheme()" title="Toggle theme"><i data-lucide="sun" x-show="theme === 'dark'"></i><i data-lucide="moon" x-show="theme === 'light'"></i></button>
            <span class="gr-avatar">AD</span>
        </header>

        <main>
            <section x-show="screen === 'pipeline'" class="gr-content">
                <div class="gr-between" style="align-items:flex-end;margin-bottom:22px">
                    <div><h1 class="gr-heading">Pipeline</h1><p class="gr-subheading" style="margin-bottom:0">Every live opportunity — from first handshake to money in the bank.</p></div>
                    <div class="gr-row"><button class="gr-btn"><i data-lucide="sliders-horizontal"></i><span>Filters</span></button><button class="gr-btn primary"><i data-lucide="plus"></i><span>New Deal</span></button></div>
                </div>
                <div class="gr-card" style="margin-bottom:20px">
                    <div class="gr-kpi-label" style="margin-bottom:18px">Value funnel · where deals convert</div>
                    <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:5px;align-items:end;min-width:720px;overflow:auto">
                        @foreach ($stages as $index => $stage)
                            <div style="text-align:center"><div style="height:{{ 55 + ($index * 8) }}px;background:color-mix(in srgb,var(--green) {{ 42 + $index * 7 }}%,var(--sunken));border-radius:5px 5px 0 0"></div><div class="gr-quiet" style="padding-top:8px;border-top:1px solid var(--border);font-size:9px;text-transform:uppercase">{{ $stage }}</div></div>
                        @endforeach
                    </div>
                </div>
                <div class="gr-kanban">
                    @foreach ($stages as $stage)
                        <div class="gr-column">
                            <div class="gr-column-title"><span>{{ $stage }}</span><span class="{{ $stage === 'Collected' ? 'gr-positive' : 'gr-muted' }}">{{ collect($deals)->where(2, $stage)->count() }}</span></div>
                            @foreach ($deals as $deal)
                                @if ($deal[2] === $stage)
                                    <article class="gr-deal">
                                        <div class="gr-between"><strong style="font-size:13px">{{ $deal[0] }}</strong><span class="{{ $deal[5] > 14 ? 'gr-warning' : 'gr-quiet' }}" style="font-size:10px">{{ $deal[5] }}d</span></div>
                                        <div class="gr-deal-value {{ $stage === 'Collected' ? 'gr-positive' : '' }}">{{ $deal[1] }}</div>
                                        <div>@foreach($deal[4] as $product)<span class="gr-tag">{{ $product }}</span>@endforeach</div>
                                        <div class="gr-between" style="margin-top:12px"><span class="gr-avatar" style="width:22px;height:22px;font-size:9px">{{ $deal[3] }}</span><span class="gr-pill">{{ $stage }}</span></div>
                                    </article>
                                @endif
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </section>

            <section x-show="screen === 'overview'" x-cloak class="gr-content">
                <h1 class="gr-heading">Good morning, {{ explode(' ', auth()->user()->name)[0] }}.</h1>
                <p class="gr-subheading">Here is where the business stands this morning — Wednesday, 15 July 2026.</p>
                <div class="gr-grid-3" style="margin-bottom:16px">
                    @foreach ([['Sales Booked · MTD','₹1.86Cr','▲ 12.4%','positive'],['Billed · MTD','₹1.64Cr','▲ 8.1%','positive'],['Collected · MTD','₹1.21Cr','▲ 5.6%','positive'],['Outstanding Receivables','₹2.33Cr','▲ 3.2%','negative'],['Pending Approvals','7','3 over 24h','warning'],['Target Achievement','82%','▲ 4.0%','positive']] as $kpi)
                        <div class="gr-card"><div class="gr-kpi-label">{{ $kpi[0] }}</div><div class="gr-kpi-value">{{ $kpi[1] }}</div><div class="gr-{{ $kpi[3] }}" style="margin-top:4px;font-size:12px;font-weight:600">{{ $kpi[2] }}</div></div>
                    @endforeach
                </div>
                <div class="gr-grid-2-1" style="margin-bottom:16px">
                    <div class="gr-card">
                        <div class="gr-between"><h2 class="gr-section-title">Booked vs Billed vs Collected</h2><span class="gr-quiet" style="font-size:11px">Last 90 days</span></div>
                        <svg viewBox="0 0 760 210" style="width:100%;display:block"><defs><linearGradient id="dashArea" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#4ade80" stop-opacity=".25"/><stop offset="1" stop-color="#4ade80" stop-opacity="0"/></linearGradient></defs><path d="M0 210 L0 168 L63 160 L126 171 L190 145 L253 130 L316 138 L380 112 L443 102 L506 109 L570 80 L633 67 L696 73 L760 50 L760 210Z" fill="url(#dashArea)"/><path d="M0 145 L63 135 L126 148 L190 118 L253 110 L316 118 L380 89 L443 78 L506 88 L570 61 L633 51 L696 58 L760 34" fill="none" stroke="#1f7a4c" stroke-width="2"/><path d="M0 168 L63 160 L126 171 L190 145 L253 130 L316 138 L380 112 L443 102 L506 109 L570 80 L633 67 L696 73 L760 50" fill="none" stroke="#4ade80" stroke-width="3"/></svg>
                    </div>
                    <div class="gr-card"><h2 class="gr-section-title">Receivables Ageing</h2>
                        @foreach ([['0–15 days','₹97.8L',42,'green'],['16–30 days','₹65.2L',28,'green'],['31–60 days','₹44.3L',19,'warning'],['60+ days','₹25.6L',11,'danger']] as $age)
                            <div style="margin-bottom:17px"><div class="gr-between" style="margin-bottom:6px;font-size:12px"><span class="gr-muted">{{ $age[0] }}</span><strong>{{ $age[1] }}</strong></div><div class="gr-progress"><span style="width:{{ $age[2] }}%;background:var(--{{ $age[3] }})"></span></div></div>
                        @endforeach
                    </div>
                </div>
                <div class="gr-grid-3">
                    <div class="gr-card"><h2 class="gr-section-title">Action Inbox</h2>@foreach(['3 follow-ups overdue','₹18.6L in invoices past due','3 approvals waiting > 24h','4 stock items near expiry'] as $item)<div class="gr-between" style="padding:10px 0;border-bottom:1px solid var(--border);font-size:12px"><span>{{ $item }}</span><span class="gr-positive">Resolve →</span></div>@endforeach</div>
                    <div class="gr-card"><h2 class="gr-section-title">Top Customers</h2>@foreach(array_slice($customers,0,5) as $customer)<div class="gr-between" style="padding:8px 0;border-bottom:1px solid var(--border);font-size:12px"><span class="gr-muted">{{ $customer[1] }}</span><strong>{{ $customer[6] }}</strong></div>@endforeach</div>
                    <div class="gr-card"><h2 class="gr-section-title">Top Products</h2>@foreach([['NaOH Flakes','₹34.2L'],['Hydrogen Peroxide 50%','₹28.6L'],['Caustic Soda Lye','₹21.4L'],['Soda Ash Dense','₹18.9L'],['Acetic Acid','₹14.2L']] as $product)<div class="gr-between" style="padding:8px 0;border-bottom:1px solid var(--border);font-size:12px"><span class="gr-muted">{{ $product[0] }}</span><strong>{{ $product[1] }}</strong></div>@endforeach</div>
                </div>
            </section>

            <section x-show="screen === 'customers'" x-cloak class="gr-content">
                <div class="gr-between" style="align-items:flex-end;margin-bottom:18px"><div><h1 class="gr-heading">Customers</h1><p class="gr-subheading" style="margin:6px 0 0">{{ count($customers) }} accounts · credit utilisation shown inline.</p></div><button class="gr-btn primary" x-on:click="modal='customer'"><i data-lucide="plus"></i><span>New Customer</span></button></div>
                <div class="gr-row" style="margin-bottom:16px;flex-wrap:wrap"><span class="gr-pill">Owner: All</span><span class="gr-pill warn">Overdue only</span><span class="gr-pill danger">Limit breached</span></div>
                <div class="gr-table-wrap"><table class="gr-table"><thead><tr><th>Code</th><th>Customer</th><th>Owner</th><th>Limit</th><th>Period</th><th>Outstanding</th><th>Overdue</th><th>Status</th></tr></thead><tbody>
                    @foreach ($customers as $customer)<tr><td class="gr-mono gr-muted">{{ $customer[0] }}</td><td><strong>{{ $customer[1] }}</strong><div class="gr-quiet" style="font-size:11px">{{ $customer[2] }}</div></td><td>{{ $customer[3] }}</td><td>{{ $customer[4] }}</td><td>{{ $customer[5] }}d</td><td style="min-width:145px"><div class="gr-between" style="margin-bottom:5px"><strong>{{ $customer[6] }}</strong><span class="{{ $customer[7] > 90 ? 'gr-negative' : 'gr-muted' }}">{{ $customer[7] }}%</span></div><div class="gr-progress"><span style="width:{{ min(100,$customer[7]) }}%;background:{{ $customer[7] > 90 ? 'var(--danger)' : 'var(--green)' }}"></span></div></td><td class="{{ $customer[8] !== '₹0' ? 'gr-negative' : 'gr-quiet' }}">{{ $customer[8] }}</td><td><span class="gr-pill {{ in_array($customer[9], ['On Hold']) ? 'warn' : ($customer[9] === 'Limit Breached' ? 'danger' : '') }}">{{ $customer[9] }}</span></td></tr>@endforeach
                </tbody></table></div>
            </section>

            <section x-show="screen === 'leads'" x-cloak class="gr-content">
                <h1 class="gr-heading">Leads</h1><p class="gr-subheading">{{ count($leads) }} prospects met in the field, not yet onboarded. Visit history transfers on conversion.</p>
                <div class="gr-grid-3">@foreach($leads as $lead)<article class="gr-card"><div class="gr-between" style="align-items:flex-start"><div><strong>{{ $lead[0] }}</strong><div class="gr-muted" style="font-size:12px;margin-top:4px">{{ $lead[1] }} · {{ $lead[2] }}</div></div><span class="gr-pill {{ $lead[3] === 'Hot' ? 'danger' : ($lead[3] === 'Warm' ? 'warn' : 'info') }}">{{ $lead[3] }}</span></div><div style="margin:14px 0">@foreach($lead[4] as $product)<span class="gr-tag">{{ $product }}</span>@endforeach</div><div class="gr-muted" style="padding-top:12px;border-top:1px solid var(--border);font-size:12px">Met by {{ $lead[5] }}</div><button class="gr-btn" style="width:100%;margin-top:14px;color:var(--green-light)" x-on:click="modal='customer'">Convert → Onboarding · {{ $lead[6] }} visits</button></article>@endforeach</div>
            </section>

            <section x-show="screen === 'visits'" x-cloak class="gr-content">
                <h1 class="gr-heading">Visit Feed</h1><p class="gr-subheading">The heartbeat of the field operation. Read what came back, assign who chases it.</p>
                <div style="display:grid;grid-template-columns:minmax(0,1fr) 280px;gap:24px">
                    <div>@foreach($visits as $visit)<article class="gr-card" style="margin-bottom:14px"><div class="gr-between"><div class="gr-row"><span class="gr-avatar">{{ $visit[1] }}</span><div><strong style="font-size:13px">{{ $visit[0] }}</strong><div class="gr-quiet" style="font-size:11px">{{ $visit[2] }}</div></div></div><span class="gr-pill info">{{ $visit[4] }}</span></div><h3 style="margin:14px 0 0;font-size:14px">{{ $visit[3] }}</h3><div class="gr-quote">“{{ $visit[5] }}”</div><div class="gr-between" style="font-size:12px"><span class="gr-pill warn">{{ $visit[6] }}</span><span class="gr-muted">Next: {{ $visit[7] }}</span></div></article>@endforeach</div>
                    <aside><div class="gr-card"><div class="gr-kpi-label">Visits this week</div><div class="gr-kpi-value">{{ count($visits) }}</div></div><div class="gr-card" style="margin-top:14px;border-color:rgba(217,146,43,.35)"><strong class="gr-warning">4 unassigned follow-ups</strong><p class="gr-muted" style="font-size:12px;margin-bottom:0">Waiting on the Sales Head to route.</p></div></aside>
                </div>
            </section>

            <section x-show="screen === 'followups'" x-cloak class="gr-content">
                <h1 class="gr-heading">Follow-Ups</h1><p class="gr-subheading"><span class="gr-negative">2 overdue</span> · 2 due today</p>
                <div class="gr-grid-4">@foreach(['Overdue','Today','This Week','Later'] as $bucket)<div><div class="gr-between" style="padding:0 4px 12px"><strong class="{{ $bucket === 'Overdue' ? 'gr-negative' : 'gr-muted' }}" style="font-size:12px">{{ $bucket }}</strong><span class="gr-pill">{{ collect($followups)->where(4,$bucket)->count() }}</span></div>@foreach($followups as $followup)@if($followup[4] === $bucket)<article class="gr-card" style="margin-bottom:10px;{{ $bucket === 'Overdue' ? 'border-color:var(--danger)' : '' }}"><strong style="font-size:13px">{{ $followup[0] }}</strong><p class="gr-muted" style="font-size:12px">{{ $followup[1] }}</p><div class="gr-between" style="font-size:11px"><span class="gr-quiet">{{ $followup[2] }}</span><span class="{{ $bucket === 'Overdue' ? 'gr-negative' : 'gr-muted' }}">{{ $followup[3] }}</span></div></article>@endif @endforeach</div>@endforeach</div>
            </section>

            <section x-show="screen === 'team'" x-cloak class="gr-content">
                <h1 class="gr-heading">Sales Team</h1><p class="gr-subheading">In-house and agents, side by side — ranked by what came back, not what was booked.</p>
                <div class="gr-grid-3">@foreach($team as $member)<article class="gr-card"><div class="gr-row"><span class="gr-avatar" style="width:42px;height:42px">{{ $member[1] }}</span><div><strong>{{ $member[0] }}</strong><div class="gr-muted" style="font-size:11px">{{ $member[2] }}</div></div></div><div class="gr-grid-3" style="margin:18px 0"><div><div class="gr-kpi-label">Target</div><strong>{{ $member[3] }}</strong></div><div><div class="gr-kpi-label">Booked</div><strong>{{ $member[4] }}</strong></div><div><div class="gr-kpi-label">Collected</div><strong class="gr-positive">{{ $member[5] }}</strong></div></div><div class="gr-between" style="font-size:11px"><span class="gr-muted">Achievement</span><strong>{{ $member[6] }}%</strong></div><div class="gr-progress" style="margin-top:6px"><span style="width:{{ min(100,$member[6]) }}%"></span></div></article>@endforeach</div>
            </section>

            <section x-show="screen === 'pricelists'" x-cloak class="gr-content">
                <div class="gr-between" style="align-items:flex-end;margin-bottom:18px"><div><h1 class="gr-heading">Price Lists</h1><p class="gr-subheading" style="margin-bottom:0">Customer-specific rates. Below-floor rows route to approval.</p></div><button class="gr-btn primary"><i data-lucide="plus"></i><span>New Rate</span></button></div>
                <div class="gr-table-wrap"><table class="gr-table"><thead><tr><th>Customer</th><th>Product</th><th>Master</th><th>Special</th><th>Variance</th><th>Status</th></tr></thead><tbody>@foreach($prices as $price)<tr style="{{ $price[5] === 'Below Floor' ? 'background:rgba(220,90,90,.08)' : '' }}"><td><strong>{{ $price[0] }}</strong></td><td>{{ $price[1] }}</td><td>{{ $price[2] }}</td><td><strong>{{ $price[3] }}</strong></td><td class="gr-negative">{{ $price[4] }}</td><td><span class="gr-pill {{ $price[5] === 'Below Floor' ? 'danger' : ($price[5] === 'Pending' ? 'warn' : '') }}">{{ $price[5] }}</span></td></tr>@endforeach</tbody></table></div>
            </section>

            <section x-show="!['pipeline','overview','customers','leads','visits','followups','team','pricelists'].includes(screen)" x-cloak class="gr-content">
                <div style="min-height:65vh;display:grid;place-items:center;text-align:center"><div><div class="gr-avatar" style="width:64px;height:64px;margin:0 auto 18px"><i data-lucide="panels-top-left" style="width:26px;height:26px"></i></div><h1 class="gr-heading" x-text="screens[screen]"></h1><p class="gr-subheading">The design shell is ready. This module will connect to its business workflow and data next.</p><span class="gr-pill warn">UI READY · WORKFLOW PENDING</span></div></div>
            </section>
        </main>
    </div>

    <div class="gr-modal-backdrop" x-show="modal === 'search'" x-cloak x-on:click.self="modal=null">
        <div class="gr-modal" style="width:min(580px,100%)"><div class="gr-modal-head"><strong>Search GARRISOL</strong><button class="gr-icon-btn" x-on:click="modal=null" aria-label="Close"><i data-lucide="x"></i></button></div><div style="padding:20px"><input class="gr-input" placeholder="Search customers, orders, invoices…" autofocus><div class="gr-quiet" style="padding:28px;text-align:center;font-size:12px">Start typing to search across the command console.</div></div></div>
    </div>
    <div class="gr-modal-backdrop" x-show="modal === 'customer'" x-cloak x-on:click.self="modal=null">
        <div class="gr-modal"><div class="gr-modal-head"><div><strong>New Customer Onboarding</strong><div class="gr-muted" style="font-size:11px;margin-top:3px">KYC · Commercial · Documents · Review</div></div><button class="gr-icon-btn" x-on:click="modal=null" aria-label="Close"><i data-lucide="x"></i></button></div><div style="padding:22px"><div class="gr-grid-3"><label><span class="gr-label">Business name</span><input class="gr-input" placeholder="Rathna Textiles"></label><label><span class="gr-label">GSTIN</span><input class="gr-input gr-mono" placeholder="33AAAAA0000A1Z5"></label><label><span class="gr-label">City</span><input class="gr-input" placeholder="Tirupur"></label></div><div class="gr-grid-3" style="margin-top:16px"><label><span class="gr-label">Credit limit</span><input class="gr-input" placeholder="₹10,00,000"></label><label><span class="gr-label">Credit period</span><input class="gr-input" placeholder="30 days"></label><label><span class="gr-label">Owner</span><input class="gr-input" value="Priya M"></label></div></div><div class="gr-between" style="padding:18px 22px;border-top:1px solid var(--border);justify-content:flex-end"><button class="gr-btn" x-on:click="modal=null">Cancel</button><button class="gr-btn primary" x-on:click="modal=null"><span>Continue</span><i data-lucide="arrow-right"></i></button></div></div>
    </div>
</div>
</body>
</html>