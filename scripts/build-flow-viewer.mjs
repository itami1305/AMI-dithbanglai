#!/usr/bin/env node
/**
 * Nhúng tài liệu đặc tả Markdown vào trang trực quan HTML.
 *
 * Cách dùng:
 *   node scripts/build-flow-viewer.mjs [file.md] [file.html]
 * Mặc định: docs/dac-ta-luong-nghiep-vu-ami.md → docs/dac-ta-luong-nghiep-vu-ami.html
 *
 * Script chỉ thay phần nằm giữa thẻ <script type="text/markdown" id="md-source">
 * và dấu </script><!-- /md-source -->; giao diện và mã JS của trang giữ nguyên.
 */
import { readFileSync, writeFileSync } from 'node:fs';

const [, , mdPath = 'docs/dac-ta-luong-nghiep-vu-ami.md', htmlPath = 'docs/dac-ta-luong-nghiep-vu-ami.html'] = process.argv;

const START = '<script type="text/markdown" id="md-source">';
const END = '</script><!-- /md-source -->';

const md = readFileSync(mdPath, 'utf8').replace(/\r\n/g, '\n');
for (const bad of ['</script', '<!--']) {
    if (md.toLowerCase().includes(bad)) {
        console.error(`Lỗi: ${mdPath} chứa "${bad}", không thể nhúng an toàn vào thẻ <script>.`);
        process.exit(1);
    }
}

const html = readFileSync(htmlPath, 'utf8');
const a = html.indexOf(START);
const b = html.indexOf(END, a);
if (a < 0 || b < 0) {
    console.error(`Lỗi: không tìm thấy vùng #md-source trong ${htmlPath}.`);
    process.exit(1);
}

writeFileSync(htmlPath, html.slice(0, a + START.length) + '\n' + md.trimEnd() + '\n' + html.slice(b));

const diagrams = (md.match(/^```mermaid$/gm) || []).length;
const useCases = (md.match(/^### UC-/gm) || []).length;
const functions = (md.match(/^### FN-\d{2}-\d{2} /gm) || []).length;
console.log(`Đã nhúng ${mdPath} → ${htmlPath} (${useCases} use case, ${functions} chức năng, ${diagrams} biểu đồ).`);
