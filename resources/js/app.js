document.documentElement.classList.add('js');

// Dùng chung mọi trang: đóng/mở hộp thoại và chống bấm gửi form hai lần.
const closeModals = () => {
    document.querySelectorAll('[data-modal]').forEach((modal) => modal.classList.add('hidden'));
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

// Khung phát video (partials/video-player): khung cố định, chọn video từ danh sách bên dưới.
// Tự chuyển video như slide show khi chưa phát và người dùng chưa tương tác; dừng hẳn khi đã chọn/phát.
// Một trang có thể có nhiều khung (video giới thiệu, video mẹo thi); phát khung này thì dừng khung kia.
const videoPlayers = [];
document.querySelectorAll('[data-video-player]').forEach((player) => {
    const items = [...player.querySelectorAll('[data-video-index]')];
    const list = player.querySelector('[data-video-list]');
    const box = player.querySelector('.ami-vplayer');
    const cover = player.querySelector('[data-video-cover]');
    const coverImg = player.querySelector('[data-video-cover-img]');
    const frame = player.querySelector('[data-video-frame]');
    const titleEl = player.querySelector('[data-video-current-title]');
    const indexEl = player.querySelector('[data-video-current-index]');
    let current = 0;
    let autoplayStopped = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let hovering = false;

    const stopVideo = () => {
        frame.replaceChildren();
        box.classList.remove('is-playing');
    };
    videoPlayers.push(stopVideo);

    const play = () => {
        const id = items[current]?.dataset.videoId;
        if (!id) return;
        autoplayStopped = true;
        videoPlayers.forEach((stop) => stop());
        const iframe = document.createElement('iframe');
        iframe.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}?autoplay=1&rel=0`;
        iframe.title = items[current].dataset.videoTitle;
        iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        iframe.allowFullscreen = true;
        frame.replaceChildren(iframe);
        box.classList.add('is-playing');
    };

    // Cuộn danh sách (chỉ theo chiều ngang) để thấy video đang chọn, không kéo cả trang.
    const reveal = (item) => {
        const li = item.parentElement;
        const left = li.offsetLeft - list.offsetLeft;
        if (left < list.scrollLeft || left + li.offsetWidth > list.scrollLeft + list.clientWidth) {
            list.scrollTo({ left: left - 2, behavior: 'smooth' });
        }
    };

    const select = (index, { autoPlay = false } = {}) => {
        current = (index + items.length) % items.length;
        const item = items[current];
        stopVideo();
        items.forEach((el, i) => {
            el.classList.toggle('is-active', i === current);
            if (i === current) el.setAttribute('aria-current', 'true');
            else el.removeAttribute('aria-current');
        });
        const hasVideo = Boolean(item.dataset.videoId);
        coverImg.src = item.dataset.videoThumb;
        cover.disabled = !hasVideo;
        cover.setAttribute('aria-label', `Phát video: ${item.dataset.videoTitle}`);
        player.querySelector('[data-video-cover-play]').hidden = !hasVideo;
        player.querySelector('[data-video-cover-soon]').hidden = hasVideo;
        titleEl.textContent = item.dataset.videoTitle;
        if (indexEl) indexEl.textContent = current + 1;
        reveal(item);
        if (autoPlay) play();
    };

    cover.addEventListener('click', play);
    items.forEach((item, i) => item.addEventListener('click', () => {
        autoplayStopped = true;
        select(i, { autoPlay: true });
    }));
    player.querySelector('[data-video-prev]')?.addEventListener('click', () => { autoplayStopped = true; select(current - 1); });
    player.querySelector('[data-video-next]')?.addEventListener('click', () => { autoplayStopped = true; select(current + 1); });
    player.addEventListener('pointerenter', () => { hovering = true; });
    player.addEventListener('pointerleave', () => { hovering = false; });
    player.addEventListener('focusin', () => { hovering = true; });
    player.addEventListener('focusout', () => { hovering = false; });

    if (items.length > 1) {
        setInterval(() => {
            if (!autoplayStopped && !hovering && !document.hidden) select(current + 1);
        }, 5000);
    }
});
