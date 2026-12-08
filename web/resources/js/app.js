// Dùng chung mọi trang: đóng/mở hộp thoại và chống bấm gửi form hai lần.
const closeModals = () => document.querySelectorAll('[data-modal]').forEach((modal) => modal.classList.add('hidden'));

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open-modal]');
    if (opener) {
        const modal = document.getElementById(opener.dataset.openModal);
        if (!modal) return; // không có hộp thoại thì để liên kết hoạt động bình thường
        event.preventDefault();
        if (opener.dataset.package) modal.querySelector('[name="package"]').value = opener.dataset.package;
        modal.classList.remove('hidden');
        modal.querySelector('input[name="name"]')?.focus();
        return;
    }
    if (event.target.closest('[data-close-modal]') || event.target.matches('[data-modal]')) closeModals();
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeModals();
});

document.addEventListener('submit', (event) => {
    if (event.target.method === 'post') {
        const button = event.target.querySelector('[type="submit"]');
        if (button) button.disabled = true;
    }
});
