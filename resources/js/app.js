import './bootstrap';

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { mountDotField } from './dot-field';
import {
    Activity,
    ArrowLeft,
    ArrowRight,
    BadgeCheck,
    Ban,
    Banknote,
    Bell,
    BellRing,
    Boxes,
    Building2,
    CalendarDays,
    CircleDot,
    CirclePause,
    Command,
    Contact,
    createIcons,
    Database,
    FileMinus2,
    FileText,
    KanbanSquare,
    Layers,
    LayoutDashboard,
    Loader2,
    LogOut,
    MapPin,
    Menu,
    MessageCircle,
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
    ShieldOff,
    SlidersHorizontal,
    Sparkles,
    Sun,
    Tags,
    Target,
    Truck,
    UserCog,
    UserPlus,
    Users,
    WalletCards,
    X,
    XCircle,
} from 'lucide';

const icons = {
    Activity,
    ArrowLeft,
    ArrowRight,
    BadgeCheck,
    Ban,
    Banknote,
    Bell,
    BellRing,
    Boxes,
    Building2,
    CalendarDays,
    CircleDot,
    CirclePause,
    Command,
    Contact,
    Database,
    FileMinus2,
    FileText,
    KanbanSquare,
    Layers,
    LayoutDashboard,
    Loader2,
    LogOut,
    MapPin,
    Menu,
    MessageCircle,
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
    ShieldOff,
    SlidersHorizontal,
    Sparkles,
    Sun,
    Tags,
    Target,
    Truck,
    UserCog,
    UserPlus,
    Users,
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

// Livewire 3 starts Alpine. Calling Alpine.start() here breaks wire:click.
document.addEventListener('livewire:init', () => {
    window.refreshIcons();
});

document.addEventListener('DOMContentLoaded', () => {
    if (!window.Livewire) {
        Alpine.start();
    }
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
