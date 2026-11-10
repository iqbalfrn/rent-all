export default function modal() {
    return {
        open: false,
        returnFocusTo: null,

        show() {
            this.returnFocusTo = document.activeElement;
            this.open = true;
            this.$nextTick(() => {
                this.$refs.dialog?.querySelector('[data-autofocus], button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')?.focus();
            });
        },

        close() {
            if (!this.open) {
                return;
            }

            this.open = false;
            this.$nextTick(() => this.returnFocusTo?.focus());
        },

        trapFocus(event) {
            const focusable = [...this.$refs.dialog.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
            )].filter((element) => element.getClientRects().length > 0);

            if (focusable.length === 0) {
                event.preventDefault();
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    };
}