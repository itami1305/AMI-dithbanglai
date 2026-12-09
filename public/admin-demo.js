document.addEventListener('DOMContentLoaded', () => {
    const side = document.getElementById('side');
    const parent = side?.querySelector('.nav-parent');
    const menu = document.getElementById('admin-menu');
    const mobile = document.querySelector('.mobile-menu');
    if (parent && menu) {
        const collapsed = localStorage.getItem('ami_menu_collapsed') === 'true';
        parent.setAttribute('aria-expanded', String(!collapsed));
        menu.hidden = collapsed;
        parent.addEventListener('click', () => {
            const expanded = parent.getAttribute('aria-expanded') === 'true';
            parent.setAttribute('aria-expanded', String(!expanded));
            menu.hidden = expanded;
            localStorage.setItem('ami_menu_collapsed', String(expanded));
        });
    }
    const examParent = side?.querySelector('.nav-exam-parent');
    const examMenu = document.getElementById('admin-exam-menu');
    examParent?.addEventListener('click', () => {
        const expanded = examParent.getAttribute('aria-expanded') === 'true';
        examParent.setAttribute('aria-expanded', String(!expanded));
        examMenu.hidden = expanded;
    });
    mobile?.addEventListener('click', () => {
        const open = document.body.classList.toggle('menu-open');
        mobile.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            document.body.classList.remove('menu-open');
            mobile?.setAttribute('aria-expanded', 'false');
        }
    });
    document.querySelectorAll('[data-select-filter]').forEach(search => {
        const select = document.querySelector(`select[name="${search.dataset.selectFilter}"]`);
        if (!select) return;
        const options = [...select.options].slice(1);
        search.addEventListener('input', () => {
            const query = search.value.trim().toLocaleLowerCase();
            options.forEach(option => {
                option.hidden = !option.selected && !option.text.toLocaleLowerCase().includes(query);
            });
        });
    });
    document.querySelectorAll('[data-modal-url]').forEach(link => {
        link.addEventListener('click', event => {
            const dialog = document.getElementById('admin-frame-dialog');
            const frame = document.getElementById('admin-frame');
            if (!dialog || !frame || typeof dialog.showModal !== 'function') return;
            event.preventDefault();
            dialog.dataset.changed = 'false';
            frame.src = link.href + (link.href.includes('?') ? '&' : '?') + 'modal=1';
            dialog.showModal();
        });
    });
    document.querySelectorAll('[data-lead-detail]').forEach(button => {
        button.addEventListener('click', () => document.getElementById(`lead-${button.dataset.leadDetail}`)?.showModal());
    });
    document.querySelectorAll('.lead-dialog [data-close]').forEach(button => {
        button.addEventListener('click', () => button.closest('dialog').close());
    });
    const dialog = document.getElementById('admin-frame-dialog');
    document.getElementById('admin-frame')?.addEventListener('load', event => {
        const frame = event.currentTarget;
        if (!frame.getAttribute('src')) return;
        try {
            if (new URL(frame.contentWindow.location.href).searchParams.has('modal')) return;
            dialog.dataset.changed = 'true';
            dialog.close();
        } catch {
            // Keep the direct URL fallback when navigation cannot be inspected.
        }
    });
    dialog?.querySelector('[data-close]')?.addEventListener('click', () => dialog.close());
    dialog?.addEventListener('close', () => {
        const frame = document.getElementById('admin-frame');
        if (frame) frame.removeAttribute('src');
        if (dialog.dataset.changed === 'true') location.reload();
    });
});
