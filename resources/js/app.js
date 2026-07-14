import './bootstrap';

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import {
    Activity,
    ArrowRight,
    BadgeCheck,
    Banknote,
    Bell,
    BellRing,
    Boxes,
    Building2,
    CalendarDays,
    Command,
    Contact,
    createIcons,
    Database,
    FileMinus2,
    FileText,
    KanbanSquare,
    LayoutDashboard,
    LogOut,
    Menu,
    Moon,
    Package,
    PackageMinus,
    PackagePlus,
    PanelsTopLeft,
    Plus,
    Receipt,
    ScrollText,
    Search,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    Sun,
    Tags,
    Target,
    Truck,
    UserCog,
    Users,
    WalletCards,
    X,
} from 'lucide';

const icons = {
    Activity,
    ArrowRight,
    BadgeCheck,
    Banknote,
    Bell,
    BellRing,
    Boxes,
    Building2,
    CalendarDays,
    Command,
    Contact,
    Database,
    FileMinus2,
    FileText,
    KanbanSquare,
    LayoutDashboard,
    LogOut,
    Menu,
    Moon,
    Package,
    PackageMinus,
    PackagePlus,
    PanelsTopLeft,
    Plus,
    Receipt,
    ScrollText,
    Search,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    Sun,
    Tags,
    Target,
    Truck,
    UserCog,
    Users,
    WalletCards,
    X,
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

Alpine.data('grChart', (config) => ({
    chart: null,
    mount(canvas) {
        if (this.chart) {
            this.chart.destroy();
        }
        this.chart = new Chart(canvas, config);
    },
    destroy() {
        this.chart?.destroy();
        this.chart = null;
    },
}));

Alpine.start();
window.refreshIcons();

const iconObserver = new MutationObserver(() => {
    if (document.querySelector('i[data-lucide]')) {
        window.refreshIcons();
    }
});
iconObserver.observe(document.body, { childList: true, subtree: true });
