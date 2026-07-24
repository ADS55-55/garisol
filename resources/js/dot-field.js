/**
 * Vanilla port of React Bits DotField (JS-CSS).
 * Interactive dot grid with cursor bulge + glow.
 */

const TWO_PI = Math.PI * 2;

export function mountDotField(container, options = {}) {
    if (!container) return () => {};

    const {
        dotRadius = 1.4,
        dotSpacing = 16,
        cursorRadius = 420,
        bulgeStrength = 55,
        glowRadius = 180,
        waveAmplitude = 0.6,
        gradientFrom = 'rgba(74, 222, 128, 0.38)',
        gradientTo = 'rgba(31, 122, 76, 0.22)',
        glowColor = '#1f7a4c',
    } = options;

    const canvas = document.createElement('canvas');
    canvas.className = 'gr-dot-field-canvas';
    Object.assign(canvas.style, {
        position: 'absolute',
        inset: '0',
        width: '100%',
        height: '100%',
        pointerEvents: 'none',
    });

    const glowId = `dot-field-glow-${Math.random().toString(36).slice(2, 9)}`;
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('aria-hidden', 'true');
    Object.assign(svg.style, {
        position: 'absolute',
        inset: '0',
        width: '100%',
        height: '100%',
        pointerEvents: 'none',
    });
    svg.innerHTML = `
        <defs>
            <radialGradient id="${glowId}" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="${glowColor}" stop-opacity="0.55"/>
                <stop offset="100%" stop-color="${glowColor}" stop-opacity="0"/>
            </radialGradient>
        </defs>
        <circle cx="-9999" cy="-9999" r="${glowRadius}" fill="url(#${glowId})" style="opacity:0;will-change:opacity"></circle>
    `;

    container.appendChild(canvas);
    container.appendChild(svg);

    const glowEl = svg.querySelector('circle');
    const ctx = canvas.getContext('2d', { alpha: true });
    const dpr = Math.min(window.devicePixelRatio || 1, 2);

    let dots = [];
    let size = { w: 0, h: 0, offsetX: 0, offsetY: 0 };
    const mouse = { x: -9999, y: -9999, prevX: -9999, prevY: -9999, speed: 0 };
    let raf = null;
    let resizeTimer = null;
    let frameCount = 0;
    let glowOpacity = 0;
    let engagement = 0;

    function buildDots(w, h) {
        const step = dotRadius + dotSpacing;
        const cols = Math.floor(w / step);
        const rows = Math.floor(h / step);
        const padX = (w % step) / 2;
        const padY = (h % step) / 2;
        const next = new Array(rows * cols);
        let idx = 0;

        for (let row = 0; row < rows; row++) {
            for (let col = 0; col < cols; col++) {
                const ax = padX + col * step + step / 2;
                const ay = padY + row * step + step / 2;
                next[idx++] = { ax, ay, sx: ax, sy: ay };
            }
        }

        dots = next;
    }

    function doResize() {
        const rect = container.getBoundingClientRect();
        const w = rect.width;
        const h = rect.height;

        canvas.width = w * dpr;
        canvas.height = h * dpr;
        canvas.style.width = `${w}px`;
        canvas.style.height = `${h}px`;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        size = {
            w,
            h,
            offsetX: rect.left + window.scrollX,
            offsetY: rect.top + window.scrollY,
        };

        buildDots(w, h);
    }

    function resize() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(doResize, 100);
    }

    function onMouseMove(e) {
        mouse.x = e.pageX - size.offsetX;
        mouse.y = e.pageY - size.offsetY;
    }

    function onMouseLeave() {
        mouse.x = -9999;
        mouse.y = -9999;
    }

    function updateMouseSpeed() {
        const dx = mouse.prevX - mouse.x;
        const dy = mouse.prevY - mouse.y;
        const dist = Math.sqrt(dx * dx + dy * dy);
        mouse.speed += (dist - mouse.speed) * 0.5;
        if (mouse.speed < 0.001) mouse.speed = 0;
        mouse.prevX = mouse.x;
        mouse.prevY = mouse.y;
    }

    const speedInterval = setInterval(updateMouseSpeed, 20);

    function tick() {
        frameCount++;
        const { w, h } = size;
        const t = frameCount * 0.02;
        const len = dots.length;

        const targetEngagement = Math.min(mouse.speed / 5, 1);
        engagement += (targetEngagement - engagement) * 0.06;
        if (engagement < 0.001) engagement = 0;

        glowOpacity += (engagement - glowOpacity) * 0.08;

        if (glowEl) {
            glowEl.setAttribute('cx', String(mouse.x));
            glowEl.setAttribute('cy', String(mouse.y));
            glowEl.style.opacity = String(glowOpacity);
        }

        ctx.clearRect(0, 0, w, h);

        const grad = ctx.createLinearGradient(0, 0, w, h);
        grad.addColorStop(0, gradientFrom);
        grad.addColorStop(1, gradientTo);
        ctx.fillStyle = grad;

        const cr = cursorRadius;
        const crSq = cr * cr;
        const rad = dotRadius / 2;

        ctx.beginPath();

        for (let i = 0; i < len; i++) {
            const d = dots[i];
            const dx = mouse.x - d.ax;
            const dy = mouse.y - d.ay;
            const distSq = dx * dx + dy * dy;

            if (distSq < crSq && engagement > 0.01) {
                const dist = Math.sqrt(distSq);
                const falloff = 1 - dist / cr;
                const push = falloff * falloff * bulgeStrength * engagement;
                const angle = Math.atan2(dy, dx);
                d.sx += (d.ax - Math.cos(angle) * push - d.sx) * 0.15;
                d.sy += (d.ay - Math.sin(angle) * push - d.sy) * 0.15;
            } else {
                d.sx += (d.ax - d.sx) * 0.1;
                d.sy += (d.ay - d.sy) * 0.1;
            }

            let drawX = d.sx;
            let drawY = d.sy;
            if (waveAmplitude > 0) {
                drawY += Math.sin(d.ax * 0.03 + t) * waveAmplitude;
                drawX += Math.cos(d.ay * 0.03 + t * 0.7) * waveAmplitude * 0.5;
            }

            ctx.moveTo(drawX + rad, drawY);
            ctx.arc(drawX, drawY, rad, 0, TWO_PI);
        }

        ctx.fill();
        raf = requestAnimationFrame(tick);
    }

    doResize();
    window.addEventListener('resize', resize);
    window.addEventListener('mousemove', onMouseMove, { passive: true });
    container.addEventListener('mouseleave', onMouseLeave);
    raf = requestAnimationFrame(tick);

    return () => {
        cancelAnimationFrame(raf);
        clearInterval(speedInterval);
        clearTimeout(resizeTimer);
        window.removeEventListener('resize', resize);
        window.removeEventListener('mousemove', onMouseMove);
        container.removeEventListener('mouseleave', onMouseLeave);
        canvas.remove();
        svg.remove();
    };
}
