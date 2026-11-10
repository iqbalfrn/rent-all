export default function dropdown() {
    return {
        open: false,

        toggle() {
            this.open = !this.open;
        },

        close() {
            this.open = false;
        },

        closeAndFocus() {
            this.close();
            this.$nextTick(() => this.$refs.trigger?.focus());
        },

        showAndFocusFirst() {
            this.open = true;
            this.$nextTick(() => this.focusItem(0));
        },

        showAndFocusLast() {
            this.open = true;
            this.$nextTick(() => this.focusItem(-1));
        },

        focusItem(index) {
            const items = this.$refs.menu.querySelectorAll('[role="menuitem"]:not([aria-disabled="true"]):not([disabled])');

            if (items.length === 0) {
                return;
            }

            const targetIndex = index < 0 ? items.length - 1 : index % items.length;
            items[targetIndex].focus();
        },

        handleMenuKeydown(event) {
            const items = [...this.$refs.menu.querySelectorAll('[role="menuitem"]:not([aria-disabled="true"]):not([disabled])')];
            const currentIndex = items.indexOf(document.activeElement);

            if (event.key === 'Escape') {
                event.preventDefault();
                this.closeAndFocus();
            } else if (event.key === 'ArrowDown' && this.open) {
                event.preventDefault();
                this.focusItem(currentIndex + 1);
            } else if (event.key === 'ArrowUp' && this.open) {
                event.preventDefault();
                this.focusItem(currentIndex <= 0 ? -1 : currentIndex - 1);
            } else if (event.key === 'Home' && this.open) {
                event.preventDefault();
                this.focusItem(0);
            } else if (event.key === 'End' && this.open) {
                event.preventDefault();
                this.focusItem(-1);
            }
        },
    };
}