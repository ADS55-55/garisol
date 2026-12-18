import './bootstrap';

import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import Chart from 'chart.js/auto';
import { mountDotField } from './dot-field';
import './peak-card';
import {
    Activity,
    ArrowLeft,
    ArrowLeftRight,
    ArrowRight,
    Award,
    BadgeCheck,
    CalendarClock,
    FolderTree,
    Hash,
    ListChecks,
    Network,
    Radar,
    Ruler,
    Tag,
    Warehouse,
    Ban,
    Banknote,
    Barcode,
    Bell,
    BellRing,
    BookOpen,
    Boxes,
    Briefcase,
    Building2,
    CalendarCheck,
    CalendarDays,
    CalendarSync,
    ChartColumn,
    ChevronUp,
    CircleCheck,
    CircleDot,
    CirclePause,
    ClipboardCheck,
    Command,
    Contact,
    createIcons,
    CreditCard,
    Database,
    FileClock,
    FileMinus2,
    FileOutput,
    FilePlus,
    FilePlus2,
    FileSpreadsheet,
    FileText,
    FlaskConical,
    FolderOpen,
    History,
    IdCard,
    Inbox,
    KanbanSquare,
    Landmark,
    Layers,
    LayoutDashboard,
    LayoutGrid,
    ListOrdered,
    Loader2,
    LogOut,
    MapPin,
    Menu,
    MessageCircle,
    Moon,
    Package,
    PackageMinus,
    PackageOpen,
    PackagePlus,
    PanelsTopLeft,
    Plane,
    Plug,
    Plus,
    Receipt,
    RotateCcw,
    Scale,
    ScrollText,
    Search,
    Settings,
    Settings2,
    ShieldAlert,
    ShieldCheck,
    ShieldOff,
    SlidersHorizontal,
    Sparkles,
    Sun,
    Tags,
    Target,
    TriangleAlert,
    TrendingUp,
    Truck,
    UserCheck,
    UserCog,
    UserMinus,
    UserPlus,
    UserRound,
    Users,
    UsersRound,
    Wallet,
    WalletCards,
    X,
    XCircle,
} from 'lucide';

const icons = {
    Activity,
    ArrowLeft,
    ArrowLeftRight,
    ArrowRight,
    Award,
    BadgeCheck,
    CalendarClock,
    FolderTree,
    Hash,
    ListChecks,
    Network,
    Radar,
    Ruler,
    Tag,
    Warehouse,
    Ban,
    Banknote,
    Barcode,
    Bell,
    BellRing,
    BookOpen,
    Boxes,
    Briefcase,
    Building2,
    CalendarCheck,
    CalendarDays,
    CalendarSync,
    ChartColumn,
    ChevronUp,
    CircleCheck,
    CircleDot,
    CirclePause,
    ClipboardCheck,
    Command,
    Contact,
    CreditCard,
    Database,
    FileClock,
    FileMinus2,
    FileOutput,
    FilePlus,
    FilePlus2,
    FileSpreadsheet,
    FileText,
    FlaskConical,
    FolderOpen,
    History,
    IdCard,
    Inbox,
    KanbanSquare,
    Landmark,
    Layers,
    LayoutDashboard,
    LayoutGrid,
    ListOrdered,
    Loader2,
    LogOut,
    MapPin,
    Menu,
    MessageCircle,
    Moon,
    Package,
    PackageMinus,
    PackageOpen,
    PackagePlus,
    PanelsTopLeft,
    Plane,
    Plug,
    Plus,
    Receipt,
    RotateCcw,
    Scale,
    ScrollText,
    Search,
    Settings,
    Settings2,
    ShieldAlert,
    ShieldCheck,
    ShieldOff,
    SlidersHorizontal,
    Sparkles,
    Sun,
    Tags,
    Target,
    TriangleAlert,
    TrendingUp,
    Truck,
    UserCheck,
    UserCog,
    UserMinus,
    UserPlus,
    UserRound,
    Users,
    UsersRound,
    Wallet,
    WalletCards,
    X,
    XCircle,
};

window.Alpine = Alpine;
window.Chart = Chart;
window.refreshIcons = () => {
    window.requestAnimationFrame(() => {
        createIcons({
            icons,
            attrs: {
                'aria-hidden': 'true',
                'stroke-width': 1.8,
            },
        });
    });
};

const chartTokens = {
    '#1f7a4c': '--chart-booked',
    '#4ade80': '--chart-booked',
    '#2e9e63': '--chart-booked',
    '#e8ff1f': '--chart-booked',
    '#c9a227': '--chart-billed',
    '#ffb37a': '--chart-billed',
    '#4a90d9': '--chart-collected',
    '#a9b2ff': '--chart-collected',
    '#8fa098': '--muted',
    '#7a8794': '--quiet',
};

function cssVar(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

function paintChartColor(value) {
    if (typeof value !== 'string') {
        return value;
    }
    const token = chartTokens[value.toLowerCase()];
    return token ? cssVar(token) || value : value;
}

function themeChart(config) {
    const next = JSON.parse(JSON.stringify(config));
    next.data?.datasets?.forEach((dataset) => {
        ['borderColor', 'backgroundColor', 'pointBackgroundColor'].forEach((key) => {
            if (dataset[key]) {
                dataset[key] = paintChartColor(dataset[key]);
            }
        });
    });
    const legend = next.options?.plugins?.legend?.labels;
    if (legend) {
        legend.color = cssVar('--muted') || legend.color;
    }
    ['x', 'y'].forEach((axis) => {
        const scale = next.options?.scales?.[axis];
        if (!scale) {
            return;
        }
        if (scale.ticks) {
            scale.ticks.color = cssVar('--quiet') || scale.ticks.color;
        }
        if (scale.grid?.color) {
            scale.grid.color = 'color-mix(in srgb, var(--text) 12%, transparent)';
        }
    });
    return next;
}

Alpine.data('peakKpi', (series, opt) => ({
    value: Number(opt?.value) || 0,
    card: null,
    fmt(n) {
        const raw = Number(n) || 0;
        const neg = raw < 0;
        const [rupees, paise] = Math.abs(raw).toFixed(2).split('.');
        let grouped = rupees;
        if (rupees.length > 3) {
            grouped = rupees.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + rupees.slice(-3);
        }
        return (neg ? '-₹' : '₹') + grouped + '.' + paise;
    },
    boot() {
        this.card = window.PeakCard?.mount(this.$el, {
            accent: opt?.accent,
            data: series || [],
            labels: opt?.labels || [],
            value: this.value,
            fmt: (n) => this.fmt(n),
        });
    },
    destroy() {
        this.card?.destroy?.();
        this.card = null;
    },
}));

Alpine.data('grChart', (config) => ({
    chart: null,
    mount(canvas) {
        this.canvas = canvas;
        this.render();
        this._onTheme = () => this.render();
        window.addEventListener('garrisol-theme', this._onTheme);
    },
    render() {
        if (!this.canvas) {
            return;
        }
        this.chart?.destroy();
        this.chart = new Chart(this.canvas, themeChart(config));
    },
    destroy() {
        window.removeEventListener('garrisol-theme', this._onTheme);
        this.chart?.destroy();
        this.chart = null;
    },
}));

if (window.livewireScriptConfig) {
    Livewire.start();
} else {
    Alpine.start();
}

document.addEventListener('livewire:init', () => {
    window.refreshIcons();
});

document.addEventListener('DOMContentLoaded', () => {
    window.refreshIcons();

    document.querySelectorAll('[data-dot-field]').forEach((el) => {
        mountDotField(el);
    });
});

const iconObserver = new MutationObserver(() => {
    if (document.querySelector('i[data-lucide]')) {
        window.refreshIcons();
    }
});

if (document.body) {
    iconObserver.observe(document.body, { childList: true, subtree: true });
} else {
    document.addEventListener('DOMContentLoaded', () => {
        iconObserver.observe(document.body, { childList: true, subtree: true });
    });
}
