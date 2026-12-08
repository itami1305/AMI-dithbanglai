const token = document.querySelector('meta[name="csrf-token"]').content;

export async function post(url, body) {
    let response;
    try {
        response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(body),
        });
    } catch {
        throw new Error('Mất kết nối. Vui lòng kiểm tra mạng và thử lại.');
    }

    if (response.status === 419) throw new Error('Phiên làm việc đã hết hạn. Vui lòng tải lại trang.');

    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.message || 'Có lỗi xảy ra, vui lòng thử lại.');

    return data;
}
