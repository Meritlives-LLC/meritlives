{{-- Filament 3 places an extra sortable grid inside the repeater list.
     Choices renders selected chips outside the listbox. Repair after each redraw. --}}
<div x-data="{
    observer: null,
    syncFields() {
        this.$el.querySelectorAll('.fi-fo-repeater > ul > [x-sortable]').forEach(grid => {
            grid.parentElement.setAttribute('role', 'presentation')
            grid.setAttribute('role', 'list')
        })
        this.$el.querySelectorAll('.choices__list--multiple > [data-item][aria-selected]').forEach(chip => {
            chip.removeAttribute('aria-selected')
        })
    },
    init() {
        this.observer = new MutationObserver(() => this.syncFields())
        this.observer.observe(this.$el, {childList:true, subtree:true})
        this.syncFields()
    },
    destroy() { this.observer.disconnect() }
}">
    {{ $this->form }}
</div>
