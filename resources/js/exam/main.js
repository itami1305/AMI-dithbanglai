// Điều khiển ôn thi / thi thử. Đề và đáp án nằm trên server, ở đây chỉ giữ những câu đã mở.
import { post } from './api';
import { $, show, showError } from './dom';
import { renderGrid, renderQuestion } from './render';
import { renderResult } from './result';
import { renderSetup, selection } from './setup';

const urls = $('exam-app').dataset;
const setupTitle = { badge: $('exam-badge').textContent, title: $('exam-title').textContent };
let state = null;
let timerId = null;

function screen(name) {
    for (const id of ['exam-setup', 'quiz-container', 'exam-result']) show($(id), id === name);
}

function draw() {
    renderQuestion(state, select);
    renderGrid(state, goTo);
}

async function start() {
    const { id, info, mode, filter } = selection();
    $('btn-start').disabled = true;
    showError();

    try {
        const data = await post(urls.start, { class: id, mode, filter });
        clearInterval(timerId);
        state = {
            quiz: data.quiz, mode, total: data.total, index: 0, busy: false, submitted: false,
            cache: new Array(data.total), answers: new Array(data.total).fill(null),
        };
        $('exam-badge').textContent = `Hạng ${info.name} · ${mode === 'exam' ? 'Thi thử' : 'Ôn thi'}`;
        $('exam-title').textContent = mode === 'exam' ? `Đề thi thử ${info.total} câu – ${info.minutes} phút` : 'Ôn tập có đáp án & mẹo';
        $('question-grid').replaceChildren();
        screen('quiz-container');
        startTimer(data.seconds);
        window.gtag?.('event', 'quiz_start', { license_class: id, mode });
        await goTo(0);
    } catch (error) {
        showError(error.message);
    } finally {
        $('btn-start').disabled = false;
    }
}

async function goTo(index) {
    const session = state;
    if (index < 0 || index >= session.total) return;
    session.index = index;
    showError();
    draw();
    if (session.cache[index]) return;

    try {
        const item = await post(urls.question, { quiz: session.quiz, index });
        if (session !== state) return;
        session.cache[index] = item;
        if (item.choice !== undefined) session.answers[index] = item.choice;
        draw();
    } catch (error) {
        if (session !== state) return;
        $('question-text').textContent = 'Chưa tải được câu hỏi. Bấm lại số câu để thử lại.';
        showError(error.message);
    }
}

async function select(choice) {
    const session = state;
    const index = session.index;
    if (session.submitted) return;

    if (session.mode === 'exam') {
        session.answers[index] = choice;
        draw();
        return;
    }

    // Ôn thi: chốt lần chọn đầu, server trả đáp án.
    if (session.answers[index] !== null || session.busy) return;
    session.busy = true;
    try {
        const data = await post(urls.answer, { quiz: session.quiz, index, choice });
        if (session !== state) return;
        session.answers[index] = data.choice;
        Object.assign(session.cache[index], { correct: data.correct, tip: data.tip });
        draw();
    } catch (error) {
        showError(error.message);
    } finally {
        session.busy = false;
    }
}

function startTimer(seconds) {
    show($('timer-box'), seconds !== null);
    if (seconds === null) return;

    const deadline = Date.now() + seconds * 1000;
    const tick = () => {
        const left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
        $('exam-timer').textContent = `${String(Math.floor(left / 60)).padStart(2, '0')}:${String(left % 60).padStart(2, '0')}`;
        if (left === 0) {
            clearInterval(timerId);
            submit(true);
        }
    };
    tick();
    timerId = setInterval(tick, 1000);
}

async function submit(timeUp = false) {
    const session = state;
    if (session.mode !== 'exam' || session.submitted) return;
    const unanswered = session.answers.filter((answer) => answer === null).length;
    if (!timeUp && unanswered && !window.confirm(`Bạn còn ${unanswered} câu chưa trả lời. Vẫn nộp bài?`)) return;

    session.submitted = true;
    showError();
    try {
        const result = await post(urls.submit, { quiz: session.quiz, answers: session.answers });
        if (session !== state) return;
        clearInterval(timerId);
        show($('timer-box'), false);
        renderResult(result, timeUp);
        screen('exam-result');
        window.gtag?.('event', 'quiz_submit', { passed: result.passed, score: result.score });
        $('exam-app').scrollIntoView({ block: 'start' });
    } catch (error) {
        session.submitted = false;
        showError(`${error.message} Bấm "Nộp Bài Thi" để gửi lại.`);
        show($('btn-submit'), true);
    }
}

function backToSetup() {
    clearInterval(timerId);
    state = null;
    show($('timer-box'), false);
    showError();
    $('exam-badge').textContent = setupTitle.badge;
    $('exam-title').textContent = setupTitle.title;
    screen('exam-setup');
    renderSetup();
}

$('exam-setup').addEventListener('change', (event) => {
    if (event.target.type === 'radio') renderSetup();
});
$('btn-start').addEventListener('click', start);
$('btn-retry').addEventListener('click', start);
$('btn-prev').addEventListener('click', () => goTo(state.index - 1));
$('btn-next').addEventListener('click', () => goTo(state.index + 1));
$('btn-submit').addEventListener('click', () => submit());
document.querySelectorAll('[data-back-setup]').forEach((button) => button.addEventListener('click', backToSetup));

// Cảnh báo khi rời trang giữa lúc đang thi.
window.addEventListener('beforeunload', (event) => {
    if (state?.mode === 'exam' && !state.submitted) event.preventDefault();
});

renderSetup();
