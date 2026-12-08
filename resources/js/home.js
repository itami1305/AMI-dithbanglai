const form = document.getElementById('home-search');
const province = document.getElementById('home-province');
const other = document.getElementById('home-province-other');

province.addEventListener('change', () => {
    const isOther = province.value === 'other';
    other.disabled = !isOther;
    other.classList.toggle('hidden', !isOther);
    if (!isOther) other.value = '';
});

form.addEventListener('submit', (event) => {
    event.preventDefault();
    const place = province.value === 'other' ? other.value.trim() : province.value;
    if (!place) return;
    document.getElementById('home-choices-summary').textContent =
        `Bạn ở ${place}. Hãy chọn hạng bằng trong các thẻ trên hoặc xem khóa học; địa điểm học và thi cần được xác nhận riêng.`;
    const choices = document.getElementById('home-choices');
    choices.classList.remove('hidden');
    choices.scrollIntoView({ behavior: 'smooth', block: 'start' });
});
