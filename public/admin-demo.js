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
    // Searchable select: <select data-select-filter="Placeholder ô tìm"> becomes a dropdown with a search box.
    // The native select stays in the form (visually hidden) so submission and validation are unchanged.
    // Lowercase and strip Vietnamese diacritics so "ha noi" matches "Hà Nội".
    const fold = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLocaleLowerCase();
    document.querySelectorAll('select[data-select-filter]').forEach((select, index) => {
        const wrap = document.createElement('div');
        wrap.className = 'sf';
        select.before(wrap);
        wrap.append(select);
        select.classList.add('sf-native');
        select.tabIndex = -1;

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'sf-toggle';
        toggle.setAttribute('aria-haspopup', 'listbox');
        toggle.setAttribute('aria-expanded', 'false');
        const label = select.closest('label')?.firstChild?.textContent?.trim();
        if (label) toggle.setAttribute('aria-label', label);

        const panel = document.createElement('div');
        panel.className = 'sf-panel';
        panel.hidden = true;
        const search = document.createElement('input');
        search.type = 'search';
        search.className = 'sf-search';
        search.placeholder = select.dataset.selectFilter || 'Tìm kiếm';
        search.setAttribute('aria-label', search.placeholder);
        const list = document.createElement('ul');
        list.className = 'sf-list';
        list.id = `sf-list-${index}`;
        list.setAttribute('role', 'listbox');
        search.setAttribute('aria-controls', list.id);
        panel.append(search, list);
        // Toggle goes first so a click on the surrounding <label> text activates it, not the hidden select.
        select.before(toggle, panel);

        let visible = [];
        let active = -1;
        const sync = () => {
            const option = select.selectedOptions[0];
            toggle.textContent = option ? option.text : '';
            toggle.classList.toggle('is-placeholder', !option || option.value === '');
            toggle.disabled = select.disabled;
            if (select.disabled) close(false);
        };
        const highlight = next => {
            active = Math.max(0, Math.min(next, visible.length - 1));
            list.querySelectorAll('[role=option]').forEach((item, i) => item.classList.toggle('is-active', i === active));
            const item = list.children[active];
            if (item) {
                search.setAttribute('aria-activedescendant', item.id);
                item.scrollIntoView({ block: 'nearest' });
            }
        };
        const render = () => {
            const query = fold(search.value.trim());
            visible = [...select.options].filter(option => !query || fold(option.text).includes(query));
            list.replaceChildren(...visible.map((option, i) => {
                const item = document.createElement('li');
                item.id = `${list.id}-${i}`;
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(option.selected));
                item.textContent = option.text;
                return item;
            }));
            if (!visible.length) {
                const empty = document.createElement('li');
                empty.className = 'sf-empty';
                empty.textContent = 'Không tìm thấy';
                list.append(empty);
            }
            highlight(Math.max(0, visible.findIndex(option => option.selected)));
        };
        const close = focus => {
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            if (focus) toggle.focus();
        };
        const open = () => {
            panel.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
            search.value = '';
            render();
            search.focus();
        };
        const choose = option => {
            if (!option) return;
            select.value = option.value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            sync();
            close(true);
        };

        toggle.addEventListener('click', event => {
            event.preventDefault();
            panel.hidden ? open() : close(false);
        });
        toggle.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                open();
            }
        });
        // Clicks inside the panel must not trigger the surrounding <label>, which would re-toggle the button.
        panel.addEventListener('click', event => {
            event.preventDefault();
            const item = event.target.closest('[role=option]');
            if (item) choose(visible[[...list.children].indexOf(item)]);
        });
        search.addEventListener('input', render);
        search.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                highlight(active + (event.key === 'ArrowDown' ? 1 : -1));
            } else if (event.key === 'Enter') {
                event.preventDefault();
                choose(visible[active]);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                close(true);
            } else if (event.key === 'Tab') {
                close(false);
            }
        });
        document.addEventListener('click', event => {
            if (!wrap.contains(event.target)) close(false);
        });
        select.addEventListener('invalid', () => toggle.classList.add('is-invalid'));
        // Other scripts replace the options or toggle `disabled`, then fire "change" to refresh the button.
        select.addEventListener('change', () => {
            toggle.classList.remove('is-invalid');
            sync();
        });
        select.form?.addEventListener('reset', () => setTimeout(sync));
        sync();
    });
    // Province → ward cascade: <select data-ward-target="ward_id" data-ward-url="..."> reloads the ward list.
    document.querySelectorAll('select[data-ward-target]').forEach(province => {
        const ward = province.form?.querySelector(`select[name="${province.dataset.wardTarget}"]`);
        if (!ward) return;
        let request = 0;
        const reset = text => {
            ward.replaceChildren(new Option(text, ''));
        };
        province.addEventListener('change', async () => {
            const current = ++request;
            ward.disabled = true;
            reset(province.value ? 'Đang tải...' : 'Chọn tỉnh/thành trước');
            ward.dispatchEvent(new Event('change'));
            if (!province.value) return;
            try {
                const response = await fetch(`${province.dataset.wardUrl}?province=${encodeURIComponent(province.value)}`, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error(response.statusText);
                const wards = await response.json();
                if (current !== request) return;
                reset('Chưa chọn');
                wards.forEach(([code, name]) => ward.add(new Option(name, code)));
                ward.disabled = false;
            } catch {
                if (current !== request) return;
                reset('Không tải được xã/phường, chọn lại tỉnh/thành');
            }
            ward.dispatchEvent(new Event('change'));
        });
    });
    // Searchable multi-select: <select multiple data-multiselect-filter="Placeholder"> shows chosen items as chips
    // and a panel with a search box; the native select stays in the form for submission.
    document.querySelectorAll('select[multiple][data-multiselect-filter]').forEach((select, index) => {
        const wrap = document.createElement('div');
        wrap.className = 'sf msf';
        select.before(wrap);
        wrap.append(select);
        select.classList.add('sf-native');
        select.tabIndex = -1;

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'sf-toggle msf-toggle';
        toggle.setAttribute('aria-haspopup', 'listbox');
        toggle.setAttribute('aria-expanded', 'false');
        const label = select.closest('label')?.firstChild?.textContent?.trim();
        if (label) toggle.setAttribute('aria-label', label);

        const panel = document.createElement('div');
        panel.className = 'sf-panel';
        panel.hidden = true;
        const search = document.createElement('input');
        search.type = 'search';
        search.className = 'sf-search';
        search.placeholder = select.dataset.multiselectFilter || 'Tìm kiếm';
        search.setAttribute('aria-label', search.placeholder);
        const list = document.createElement('ul');
        list.className = 'sf-list';
        list.id = `msf-list-${index}`;
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-multiselectable', 'true');
        panel.append(search, list);
        select.before(toggle, panel);

        let visible = [];
        let active = 0;
        const sync = () => {
            const chosen = [...select.selectedOptions];
            toggle.replaceChildren(...(chosen.length ? chosen.map(option => {
                const chip = document.createElement('span');
                chip.className = 'msf-chip';
                chip.textContent = option.text.split(' — ')[0];
                chip.title = option.text;
                return chip;
            }) : [document.createTextNode('Chưa chọn')]));
            toggle.classList.toggle('is-placeholder', !chosen.length);
        };
        const highlight = next => {
            active = Math.max(0, Math.min(next, visible.length - 1));
            [...list.querySelectorAll('[role=option]')].forEach((item, i) => item.classList.toggle('is-active', i === active));
            const item = list.children[active];
            if (item?.id) {
                search.setAttribute('aria-activedescendant', item.id);
                item.scrollIntoView({ block: 'nearest' });
            }
        };
        const render = () => {
            const query = fold(search.value.trim());
            visible = [...select.options].filter(option => !query || fold(option.text).includes(query));
            list.replaceChildren(...visible.map((option, i) => {
                const item = document.createElement('li');
                item.id = `${list.id}-${i}`;
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(option.selected));
                item.className = 'msf-option';
                item.textContent = option.text;
                return item;
            }));
            if (!visible.length) {
                const empty = document.createElement('li');
                empty.className = 'sf-empty';
                empty.textContent = 'Không tìm thấy';
                list.append(empty);
            }
            highlight(active);
        };
        const close = focus => {
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
            if (focus) toggle.focus();
        };
        const open = () => {
            panel.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
            search.value = '';
            active = 0;
            render();
            search.focus();
        };
        const flip = option => {
            if (!option) return;
            option.selected = !option.selected;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            render();
        };

        toggle.addEventListener('click', event => {
            event.preventDefault();
            panel.hidden ? open() : close(false);
        });
        toggle.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                open();
            }
        });
        panel.addEventListener('click', event => {
            event.preventDefault();
            const item = event.target.closest('[role=option]');
            if (!item) return;
            active = [...list.children].indexOf(item);
            flip(visible[active]);
        });
        search.addEventListener('input', () => {
            active = 0;
            render();
        });
        search.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                highlight(active + (event.key === 'ArrowDown' ? 1 : -1));
            } else if (event.key === 'Enter' || (event.key === ' ' && !search.value)) {
                event.preventDefault();
                flip(visible[active]);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                close(true);
            } else if (event.key === 'Tab') {
                close(false);
            }
        });
        document.addEventListener('click', event => {
            if (!wrap.contains(event.target)) close(false);
        });
        select.addEventListener('change', sync);
        select.form?.addEventListener('reset', () => setTimeout(sync));
        sync();
    });
    // File upload (uploadfile): shows the chosen file name and highlights the zone while a file is dragged over it.
    document.querySelectorAll('[data-uploadfile]').forEach(box => {
        const input = box.querySelector('input[type=file]');
        const text = box.querySelector('[data-uploadfile-text]');
        const zone = box.querySelector('.uploadfile-zone');
        if (!input || !text || !zone) return;
        const initial = text.textContent;
        const show = () => {
            const file = input.files?.[0];
            text.textContent = file ? `${file.name} (${(file.size / 1048576).toFixed(file.size < 1048576 ? 2 : 1)} MB)` : initial;
            box.classList.toggle('has-file', Boolean(file));
        };
        input.addEventListener('change', show);
        ['dragenter', 'dragover'].forEach(name => zone.addEventListener(name, () => box.classList.add('is-dragging')));
        ['dragleave', 'drop'].forEach(name => zone.addEventListener(name, () => box.classList.remove('is-dragging')));
        input.form?.addEventListener('reset', () => setTimeout(show));
    });
    // Package benefits: add/remove benefit groups from a <template>; at least one group always stays.
    document.querySelectorAll('[data-benefit-groups]').forEach(box => {
        const list = box.querySelector('[data-benefit-list]');
        const template = box.querySelector('[data-benefit-template]');
        const add = box.querySelector('[data-benefit-add]');
        const max = Number(box.dataset.max) || 5;
        if (!list || !template || !add) return;
        let next = list.children.length;
        const refresh = () => {
            const groups = list.querySelectorAll('[data-benefit-group]');
            groups.forEach((group, i) => {
                group.querySelector('legend').textContent = `Nhóm quyền lợi ${i + 1}`;
                group.querySelector('[data-benefit-remove]').hidden = groups.length === 1;
            });
            add.hidden = groups.length >= max;
        };
        add.addEventListener('click', () => {
            const html = template.innerHTML.replaceAll('__INDEX__', `n${next++}`);
            list.insertAdjacentHTML('beforeend', html);
            refresh();
            list.lastElementChild?.querySelector('input')?.focus();
        });
        list.addEventListener('click', event => {
            const remove = event.target.closest('[data-benefit-remove]');
            if (!remove || list.children.length === 1) return;
            remove.closest('[data-benefit-group]')?.remove();
            refresh();
        });
        refresh();
    });
    // Site setting form: only the value control of the chosen type is shown and submitted.
    document.querySelectorAll('select[data-setting-type]').forEach(type => {
        const blocks = type.form?.querySelectorAll('[data-setting-value]') ?? [];
        const apply = () => blocks.forEach(block => {
            const on = block.dataset.settingValue === type.value;
            block.hidden = !on;
            block.querySelectorAll('input, select, textarea').forEach(control => { control.disabled = !on; });
        });
        type.addEventListener('change', apply);
        apply();
    });
    // Colour setting: keep the native picker and the #RRGGBB text box in step.
    document.querySelectorAll('[data-color-picker]').forEach(picker => {
        const text = picker.parentElement?.querySelector('[data-color-text]');
        if (!text) return;
        picker.addEventListener('input', () => { text.value = picker.value; });
        text.addEventListener('input', () => { if (/^#[0-9a-f]{6}$/i.test(text.value)) picker.value = text.value; });
    });
    // Image upload: preview the chosen image before saving.
    document.querySelectorAll('[data-uploadfile] input[type=file][accept*=".png"]').forEach(input => {
        input.addEventListener('change', () => {
            const file = input.files?.[0];
            const box = input.closest('[data-setting-value]') ?? input.closest('[data-uploadfile]');
            if (!box || !file || !file.type.startsWith('image/')) return;
            let img = box.querySelector('[data-uploadfile-preview-for]');
            if (!img) {
                const wrap = document.createElement('div');
                wrap.className = 'setting-current';
                img = document.createElement('img');
                img.alt = 'Ảnh sắp tải lên';
                img.dataset.uploadfilePreviewFor = input.name;
                wrap.append(img);
                box.prepend(wrap);
            }
            img.src = URL.createObjectURL(file);
        });
    });
    // School form: show the training-licence and exam-centre sections that match the chosen type.
    document.querySelectorAll('select[data-school-type]').forEach(type => {
        const sections = type.form?.querySelectorAll('[data-school-section]') ?? [];
        const apply = () => sections.forEach(section => {
            section.hidden = !(type.value === 'both' || (section.dataset.schoolSection === 'training' ? type.value === 'training' : type.value === 'exam_center'));
        });
        type.addEventListener('change', apply);
        apply();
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
    const dialog = document.getElementById('admin-frame-dialog');
    document.getElementById('admin-frame')?.addEventListener('load', event => {
        const frame = event.currentTarget;
        if (!frame.getAttribute('src')) return;
        try {
            const url = new URL(frame.contentWindow.location.href);
            if (url.searchParams.has('modal')) {
                if (url.searchParams.has('saved')) dialog.dataset.changed = 'true';
                return;
            }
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

// Trình soạn HTML đơn giản cho textarea[data-html-editor]: in đậm, nghiêng, gạch chân, danh sách.
// Không có JS thì textarea vẫn dùng được; máy chủ (SafeHtml) luôn lọc lại HTML khi lưu.
document.querySelectorAll('textarea[data-html-editor]').forEach(textarea => {
    const tools = [
        ['bold', 'B', 'In đậm'], ['italic', 'I', 'In nghiêng'], ['underline', 'U', 'Gạch chân'],
        ['insertUnorderedList', '• Danh sách', 'Danh sách gạch đầu dòng'], ['insertOrderedList', '1. Danh sách', 'Danh sách đánh số'],
        ['removeFormat', 'Xóa định dạng', 'Xóa định dạng'],
    ];
    const wrap = document.createElement('div');
    wrap.className = 'html-editor';
    const bar = document.createElement('div');
    bar.className = 'html-editor-bar';
    bar.setAttribute('role', 'toolbar');
    bar.setAttribute('aria-label', 'Định dạng nội dung');
    const area = document.createElement('div');
    area.className = 'html-editor-area';
    area.contentEditable = 'true';
    area.setAttribute('role', 'textbox');
    area.setAttribute('aria-multiline', 'true');
    if (textarea.getAttribute('aria-labelledby')) area.setAttribute('aria-labelledby', textarea.getAttribute('aria-labelledby'));
    area.innerHTML = textarea.value;
    tools.forEach(([command, text, label]) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn gh sm';
        button.textContent = text;
        button.title = label;
        button.setAttribute('aria-label', label);
        button.addEventListener('mousedown', event => event.preventDefault()); // giữ vùng chọn trong khung soạn
        button.addEventListener('click', () => {
            area.focus();
            document.execCommand(command, false);
            sync();
        });
        bar.appendChild(button);
    });
    const sync = () => { textarea.value = area.innerHTML; };
    area.addEventListener('input', sync);
    // Dán vào thì chỉ lấy chữ, tránh kéo theo định dạng/màu từ Word hay trang web.
    area.addEventListener('paste', event => {
        event.preventDefault();
        document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
    });
    textarea.form?.addEventListener('submit', sync);
    textarea.hidden = true;
    textarea.required = false;
    textarea.before(wrap);
    wrap.append(bar, area);
});
