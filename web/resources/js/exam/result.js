import { $, el, icon } from './dom';

const ICON_BOX = 'w-20 h-20 mx-auto rounded-full flex items-center justify-center text-4xl';

export function renderResult(result, timeUp) {
    const head = `${result.score}/${result.total} câu đúng`;
    let view;

    if (result.passed) {
        view = ['trophy', 'green', `ĐẠT – ${head}`, `Bạn đạt yêu cầu hạng ${result.className} (tối thiểu ${result.pass}/${result.total}) và không sai câu điểm liệt.`];
    } else if (result.failedCritical) {
        view = ['ban', 'red', `BỊ LOẠI – SAI CÂU ĐIỂM LIỆT (${head})`, 'Bạn đã trả lời sai (hoặc bỏ trống) câu điểm liệt nên bị đánh trượt ngay, dù tổng điểm có đủ hay không. Xem lại các câu sai bên dưới.'];
    } else if (result.late) {
        view = ['fail', 'red', `QUÁ GIỜ – ${head}`, 'Bài được nộp sau khi hết thời gian làm bài nên không được tính đạt.'];
    } else {
        view = ['fail', 'red', `TRƯỢT – ${head}`, `Hạng ${result.className} cần đúng tối thiểu ${result.pass}/${result.total} câu. Bạn còn thiếu ${result.pass - result.score} câu.${timeUp ? ' (Hết giờ, hệ thống tự nộp bài.)' : ''}`];
    }

    const [name, color, title, description] = view;
    $('result-icon').className = `${ICON_BOX} ${color === 'green' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'}`;
    $('result-icon').replaceChildren(icon(name));
    $('result-title').className = `text-2xl font-extrabold ${color === 'green' ? 'text-green-600' : 'text-red-600'}`;
    $('result-title').textContent = title;
    $('result-desc').textContent = description;

    // Sau khi nộp mới công bố đáp án và mẹo cho các câu sai.
    const review = $('result-review');
    review.replaceChildren();
    if (result.wrong.length) review.append(el('h3', 'font-bold text-gray-900', `Các câu sai / bỏ trống (${result.wrong.length})`));

    for (const q of result.wrong) {
        const box = el('div', `p-4 rounded-xl border text-sm space-y-2 ${q.critical ? 'border-red-300 bg-red-50' : 'border-gray-200 bg-gray-50'}`);
        box.append(el('p', 'font-bold text-gray-900', `Câu ${q.position} (số ${q.number})${q.critical ? ' – ĐIỂM LIỆT' : ''}: ${q.text}`));
        if (q.image) {
            const image = el('img', 'max-h-48 rounded border');
            image.loading = 'lazy';
            image.alt = 'Hình minh họa câu hỏi';
            image.src = q.image;
            box.append(image);
        }
        box.append(
            el('p', 'text-red-700', `Bạn chọn: ${q.chosen ?? '(bỏ trống)'}`),
            el('p', 'text-green-700 font-semibold', `Đáp án đúng: ${q.answer}`),
            el('p', 'text-amber-800', q.tip),
        );
        review.append(box);
    }
}
