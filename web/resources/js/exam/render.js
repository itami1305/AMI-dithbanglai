import { $, el, icon, show } from './dom';

const BASE = 'w-full text-left p-4 rounded-xl border-2 transition font-medium text-sm sm:text-base flex items-center justify-between gap-3';

export function renderQuestion(state, onSelect) {
    const item = state.cache[state.index];
    const chosen = state.answers[state.index];
    const revealed = state.mode === 'study' && item?.correct !== undefined;

    $('question-number').textContent = `Câu hỏi ${state.index + 1} / ${state.total}`;
    $('question-id').textContent = item ? `Câu số ${item.number}/600` : '';
    $('question-text').textContent = item ? item.text : 'Đang tải câu hỏi…';
    show($('critical-badge'), Boolean(item?.critical));

    const image = $('question-image');
    if (item?.image) {
        if (image.getAttribute('src') !== item.image) image.src = item.image;
    } else {
        image.removeAttribute('src');
    }
    show(image, Boolean(item?.image));

    $('options-list').replaceChildren(...(item?.options ?? []).map((option, i) => {
        let style = 'border-gray-200 hover:border-red-300 hover:bg-gray-50 text-gray-800';
        let mark = null;
        if (revealed && i === item.correct) {
            [style, mark] = ['border-green-600 bg-green-50 text-green-900 font-bold', 'correct'];
        } else if (i === chosen) {
            [style, mark] = ['border-red-600 bg-red-50 text-red-900 font-bold', revealed ? 'wrong' : 'selected'];
        }
        const button = el('button', `${BASE} ${style}`);
        button.type = 'button';
        button.append(el('span', '', option));
        if (mark) button.append(icon(mark));
        button.addEventListener('click', () => onSelect(i));
        return button;
    }));

    show($('explanation-box'), revealed);
    $('explanation-text').textContent = revealed ? item.tip : '';

    const last = state.total - 1;
    $('btn-prev').disabled = state.index === 0;
    show($('btn-next'), state.index !== last);
    // Nút nộp bài chỉ hiện khi đang ở câu cuối và đã trả lời câu cuối.
    show($('btn-submit'), state.mode === 'exam' && state.index === last && state.answers[last] !== null);
}

export function renderGrid(state, onJump) {
    const grid = $('question-grid');

    if (grid.childElementCount !== state.total) {
        grid.replaceChildren(...Array.from({ length: state.total }, (_, i) => {
            const button = el('button', '', String(i + 1));
            button.type = 'button';
            button.addEventListener('click', () => onJump(i));
            return button;
        }));
    }

    [...grid.children].forEach((button, i) => {
        const answer = state.answers[i];
        let style = 'bg-gray-100 text-gray-600';
        if (answer !== null) {
            style = state.mode === 'exam' ? 'bg-gray-800 text-white'
                : answer === state.cache[i]?.correct ? 'bg-green-500 text-white' : 'bg-red-500 text-white';
        }
        button.className = `w-9 h-9 rounded-lg text-xs font-bold ${style}${i === state.index ? ' ring-2 ring-red-600 ring-offset-1' : ''}`;
    });
}
