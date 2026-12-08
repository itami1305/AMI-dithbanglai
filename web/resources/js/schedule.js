// Chọn bộ lọc là lọc ngay.
const form = document.getElementById('schedule-filters');
form.addEventListener('change', () => form.requestSubmit());
