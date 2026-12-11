document.documentElement.classList.add('js');

// Dùng chung mọi trang: đóng/mở hộp thoại và chống bấm gửi form hai lần.
const closeModals = () => {
    document.querySelectorAll('[data-modal]').forEach((modal) => modal.classList.add('hidden'));
    document.querySelectorAll('[data-video-frame]').forEach((frame) => frame.replaceChildren()); // dừng video đang phát
};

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
    const video = event.target.closest('[data-video-id]');
    if (video) {
        const modal = document.getElementById('video-modal');
        const iframe = document.createElement('iframe');
        iframe.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(video.dataset.videoId)}?autoplay=1&rel=0`;
        iframe.title = video.dataset.videoTitle;
        iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        iframe.className = 'h-full w-full';
        modal.querySelector('[data-video-frame]').replaceChildren(iframe);
        modal.querySelector('#video-modal-title').textContent = video.dataset.videoTitle;
        modal.classList.remove('hidden');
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

// Hiện dần các khối khi cuộn tới (.ami-reveal). Không hỗ trợ IntersectionObserver thì hiện luôn.
const revealables = document.querySelectorAll('.ami-reveal');
if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        }
    }), { threshold: 0.15 });
    revealables.forEach((el) => observer.observe(el));
} else {
    revealables.forEach((el) => el.classList.add('is-visible'));
}

// Danh sách video tự trượt; dừng khi người dùng chạm/rê chuột hoặc bật chế độ giảm chuyển động.
const track = document.querySelector('[data-video-track]');
if (track) {
    const step = (dir) => {
        const card = track.firstElementChild;
        const width = card ? card.getBoundingClientRect().width + 16 : track.clientWidth;
        const atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
        track.scrollTo({ left: dir > 0 && atEnd ? 0 : track.scrollLeft + dir * width, behavior: 'smooth' });
    };
    document.querySelector('[data-video-prev]')?.addEventListener('click', () => step(-1));
    document.querySelector('[data-video-next]')?.addEventListener('click', () => step(1));
    let paused = false;
    ['pointerenter', 'touchstart', 'focusin'].forEach((type) => track.addEventListener(type, () => { paused = true; }, { passive: true }));
    ['pointerleave', 'focusout'].forEach((type) => track.addEventListener(type, () => { paused = false; }));
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        setInterval(() => { if (!paused && !document.hidden) step(1); }, 4000);
    }
}
