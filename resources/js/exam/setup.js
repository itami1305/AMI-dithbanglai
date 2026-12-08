import { $, el, show } from './dom';

const chapterNames = JSON.parse($('chapter-names').textContent);
const checked = (name) => document.querySelector(`input[name="${name}"]:checked`);

export function selection() {
    const input = checked('class');
    return { id: input.value, info: input.dataset, mode: checked('mode').value, filter: $('study-filter').value };
}

// Cập nhật danh sách chuyên đề và phần mô tả theo hạng, hình thức đang chọn.
export function renderSetup() {
    const info = checked('class').dataset;
    const mode = checked('mode').value;
    const filter = $('study-filter');
    const previous = filter.value;

    const options = [['all', `Tất cả ${info.bank} câu`], ['dl', `Câu điểm liệt (${info.critical} câu)`]];
    for (const [chapter, count] of Object.entries(JSON.parse(info.chapters))) {
        options.push([`ch${chapter}`, `${chapterNames[chapter]} (${count} câu)`]);
    }
    filter.replaceChildren(...options.map(([value, text]) => new Option(text, value)));
    if (options.some(([value]) => value === previous)) filter.value = previous;
    show($('study-filter-box'), mode === 'study');

    const parts = mode === 'study'
        ? [el('b', '', `Hạng ${info.name}`), ': ôn bộ ', el('b', '', `${info.bank} câu`), '. Đáp án và mẹo hiện ngay khi bạn chọn.']
        : [el('b', '', `Hạng ${info.name}`), ': đề ', el('b', '', `${info.total} câu`), ` bốc ngẫu nhiên theo chuyên đề từ bộ ${info.bank} câu, làm trong `,
            el('b', '', `${info.minutes} phút`), '. Đạt khi đúng từ ', el('b', '', `${info.pass}/${info.total}`), ' câu và ', el('b', '', 'không sai câu điểm liệt'), '.'];
    $('setup-info').replaceChildren(...parts);
}
