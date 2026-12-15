<button
    type="button"
    class="gr-btn"
    onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = @js($fallback ?? route('control.masters')); }"
>← Back</button>
