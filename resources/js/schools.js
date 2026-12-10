// Chọn tỉnh là lọc ngay.
const filters = document.getElementById('school-filters');
filters.addEventListener('change', () => filters.requestSubmit());

// Nút "Đăng ký học tại trường này": điền trường vào popup; app.js mở popup.
const modal = document.getElementById('school-lead-modal');
document.querySelectorAll('[data-school-id]').forEach((button) => {
    button.addEventListener('click', () => {
        modal.querySelector('[name="exam_school_id"]').value = button.dataset.schoolId;
        modal.querySelector('#school-lead-school').value = button.dataset.schoolName;
    });
});

// Form đối tác: chọn tỉnh/thành thì tải danh sách xã/phường từ bộ dữ liệu địa chỉ.
const province = document.getElementById('partner-province');
const ward = document.getElementById('partner-ward');
let request = 0;
const resetWard = (text) => ward.replaceChildren(new Option(text, ''));

province.addEventListener('change', async () => {
    const current = ++request;
    ward.disabled = true;
    resetWard(province.value ? 'Đang tải...' : 'Chọn tỉnh/thành trước');
    if (!province.value) return;
    try {
        const response = await fetch(`${province.dataset.wardUrl}?province=${encodeURIComponent(province.value)}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error(response.statusText);
        const wards = await response.json();
        if (current !== request) return;
        resetWard('Chọn xã/phường');
        wards.forEach(([code, name]) => ward.add(new Option(name, code)));
        ward.disabled = false;
    } catch {
        if (current === request) resetWard('Không tải được xã/phường, chọn lại tỉnh/thành');
    }
});
