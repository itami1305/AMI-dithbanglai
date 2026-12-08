export const $ = (id) => document.getElementById(id);

export const show = (element, visible) => element.classList.toggle('hidden', !visible);

export const icon = (name) => $(`icon-${name}`).content.cloneNode(true);

export function el(tag, className = '', text = '') {
    const node = document.createElement(tag);
    node.className = className;
    node.textContent = text;
    return node;
}

export function showError(message = '') {
    $('exam-error').textContent = message;
    show($('exam-error'), message !== '');
}
