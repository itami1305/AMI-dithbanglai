/* Dùng chung cho mau-1.html và mau-2.html.
   Màn cắt từ ảnh mẫu nằm sẵn trong HTML; màn bổ sung được dựng ở đây theo phong cách từng mẫu. */
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const M = +document.documentElement.dataset.mau; // 1 hoặc 2
const TABS = { hv: ['trang-chu', 'dat-lich', 'on-tap', 'tien-do'], gv: ['lich-day', 'hoc-vien', 'danh-gia', 'ca-nhan'] };
const CO_ANH = M == 1 ? { hv: 'trang-chu', gv: 'lich-day' } : { hv: 'dat-lich', gv: 'danh-gia' }; // màn có ảnh mẫu
const roleOf = id => TABS.gv.includes(id) ? 'gv' : 'hv';
const on = (b, v) => b.setAttribute('aria-pressed', v), isOn = b => b.getAttribute('aria-pressed') == 'true';

/* ---------- Dữ liệu demo ---------- */
const DAYS = [['T2', 14], ['T3', 15], ['T4', 16], ['T5', 17], ['T6', 18], ['T7', 19], ['CN', 20]];
const SLOTS = [['08:00 - 10:00', 2], ['10:00 - 12:00', 0], ['13:30 - 15:30', 1], ['16:00 - 18:00', 3]];
// Ca dạy: giờ, học viên, nội dung, tình trạng, các lần ghi kết quả (bản mới nhất ở cuối, không ghi đè bản cũ)
const CA = [
  ['07:00 - 08:30', 'Phạm Đức Anh', 'Sa hình', 'xong', [{ mat: true, gio: 1.5, km: 5, nx: 'Ghép dọc đã ổn, cần tập thêm dốc cầu.', luc: '08:35, 15/12' }, { mat: true, gio: 1.5, km: 6, nx: 'Ghép dọc đã ổn, cần tập thêm dốc cầu.', ly: 'Nhập nhầm số km', luc: '08:50, 15/12' }]],
  ['08:30 - 10:00', 'Vũ Ngọc Mai', 'Đường trường', 'xong', [{ mat: false, nx: 'Học viên báo bận việc.', luc: '10:05, 15/12' }]],
  ['10:00 - 11:30', 'Hoàng Văn Long', 'Sa hình', 'xong', []],
  ['13:30 - 15:30', 'Nguyễn Minh Tuấn', 'Ghép ngang & Dốc cầu', 'dang', []],
  ['16:00 - 18:00', 'Trần Thu Hà', 'Đường trường', 'cho', []]];
const LUC = '15:20, 15/12'; // thời điểm giả định của bản demo, khớp ca 13:30 - 15:30 đang diễn ra
// Đánh giá của học viên (BR-35): số lượt theo tháng, xếp từ 5 sao xuống 1 sao
const DG = [['Tháng 12', [18, 5, 2, 0, 0]], ['Tháng 11', [31, 8, 2, 1, 0]], ['Tháng 10', [27, 9, 3, 0, 0]]];
const TIEU_CHI = [['Đúng giờ', 4.8], ['Dễ hiểu', 4.5], ['Thái độ', 4.7], ['An toàn', 4.6]];
const NX = [[5, '14/12', 'Thầy chỉ kỹ phần canh gương, ghép dọc được ngay trong buổi.'], [5, '12/12', 'Dạy dễ hiểu, sửa lỗi nhẹ nhàng.'], [3, '11/12', 'Buổi học hơi ngắn, em muốn tập dốc cầu thêm.'], [4, '10/12', 'Thầy nhiệt tình, xe hơi nóng.']];
// Mức thưởng MINH HỌA: tài liệu nghiệp vụ chưa quy định. Đổi ở đây khi đã chốt.
const THUONG = { tu: 4, muc: 20000 };
const HV = [['Nguyễn Minh Tuấn', 'K68', 72], ['Trần Thu Hà', 'K68', 58], ['Lê Hoàng Nam', 'K68', 65], ['Phạm Đức Anh', 'K68', 81], ['Vũ Ngọc Mai', 'K68', 44], ['Hoàng Văn Long', 'K68', 90], ['Đỗ Thị Lan', 'K69', 35], ['Bùi Quang Huy', 'K69', 28], ['Ngô Thanh Tùng', 'K69', 40], ['Đặng Thu Trang', 'K69', 22], ['Lý Gia Bảo', 'K69', 31], ['Phan Hải Yến', 'K69', 18]];
const MOC = [['Học lý thuyết', '450 / 600 câu', 'dang'], ['Thực hành Sa hình', 'Bài 1 - 5', 'dang'], ['Chạy đường trường (DAT)', '512 / 810 km', 'dang'], ['Thi tốt nghiệp khóa', 'Chưa đến', 'chua'], ['Thi sát hạch', 'Chưa đến', 'chua']];
const CAU = [
  ['Người điều khiển phương tiện giao thông mà trong cơ thể có chất ma túy có bị nghiêm cấm hay không?', ['Bị nghiêm cấm', 'Không bị nghiêm cấm', 'Không bị nghiêm cấm nếu có chất ma túy ở mức nhẹ'], 0],
  ['Khi gặp xe ưu tiên đang phát tín hiệu ưu tiên, người lái xe phải làm gì?', ['Tăng tốc để đi trước xe ưu tiên', 'Giảm tốc độ, đi sát lề đường bên phải hoặc dừng lại để nhường đường', 'Giữ nguyên tốc độ và làn đường'], 1],
  ['Biển báo hình tròn, viền đỏ, nền trắng, hình vẽ màu đen thuộc nhóm biển nào?', ['Biển báo nguy hiểm', 'Biển hiệu lệnh', 'Biển báo cấm'], 2],
  ['Đèn vàng bật sáng khi xe chưa đến vạch dừng, người lái xe phải làm gì?', ['Dừng lại trước vạch dừng', 'Tăng tốc để qua giao lộ', 'Bấm còi và đi tiếp'], 0],
  ['Khi xuống dốc dài, người lái xe nên làm gì để bảo đảm an toàn?', ['Về số 0 để tiết kiệm nhiên liệu', 'Về số thấp và kết hợp phanh để giảm tốc độ', 'Tắt máy cho xe tự trôi'], 1]];
const TB = {
  hv: [['Nhắc lịch tập xe', 'Thứ Năm, 17/12 lúc 08:00 tại Bãi tập số 1'], ['Còn 150 câu lý thuyết', 'Bạn đã ôn 450 / 600 câu']],
  gv: [['Ca dạy đang diễn ra', 'Nguyễn Minh Tuấn, 13:30 - 15:30'], ['Có đánh giá mới: 5 sao', 'Buổi học ngày 14/12'], ['Học viên đặt lịch mới', 'Lê Hoàng Nam, 08:00 thứ Năm 17/12'], ['Chưa ghi kết quả buổi dạy', 'Hoàng Văn Long, 10:00 - 11:30']]
};

/* ---------- Mảnh ghép giao diện ---------- */
const P = { // biểu tượng nét, khung 24x24
  lich: 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4', dongho: 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 7v5l3 2', ghim: 'M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.800 7 11 7 11zM12 8a2 2 0 1 0 0 4 2 2 0 0 0 0-4z',
  nguoi: 'M12 4a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM5 20c0-3.500 3-5 7-5s7 1.500 7 5', sach: 'M12 6c-2-1.500-5-2-8-2v14c3 0 6 .5 8 2 2-1.500 5-2 8-2V4c-3 0-6 .5-8 2zM12 6v14', xe: 'M5 12l2-5h10l2 5M4 12h16v5H4zM6 17v2M18 17v2M7.500 14.500h.01M16.500 14.500h.01',
  phai: 'M9 5l7 7-7 7', chart: 'M5 20V12M12 20V5M19 20V9', tim: 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM16 16l5 5', phim: 'M4 5h16v14H4zM10 9l5 3-5 3z', diem: 'M6 4h12v17H6zM9 12l2 2 4-4M9 4v-1h6v1',
  sao: 'M12 3l2.8 5.800 6.200.9-4.500 4.400 1.100 6.300L12 17.400 6.400 20.400l1.100-6.300L3 9.700l6.200-.9z', tien: 'M3 6h18v12H3zM12 9.500a2.500 2.500 0 1 0 0 5 2.500 2.500 0 0 0 0-5zM6 12h.01M18 12h.01', thoai: 'M4 5h16v11H10l-5 4v-4H4z'
};
const ic = k => `<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="${P[k]}"/></svg>`;
// Mẫu 1: tiêu đề chữ in nằm ngoài thẻ. Mẫu 2: tiêu đề có biểu tượng nằm trong thẻ.
const khoi = (i, t, body) => M == 1 ? `<h2>${t}</h2><div class="card">${body}</div>` : `<div class="card"><h2>${ic(i)}${t}</h2>${body}</div>`;
const thanh = p => `<div class="bar"><i style="width:${p}%"></i></div>`;
const so = L => `<div class="so">${L.map(([a, b]) => `<div><span>${a}</span><b>${b}</b></div>`).join('')}</div>`;
const esc = t => t.replace(/[&<>"]/g, c => `&#${c.charCodeAt()};`);
// Trạng thái ca: [chữ, biểu tượng]
const TT = { hoan: ['Hoàn tất', 'dat'], vang: ['Vắng mặt', 'tru'], thieu: ['Chưa ghi kết quả', 'dang'], dang: ['Đang học', 'dang'], cho: ['Đã xác nhận', 'chua'] };
const ttCa = c => c[4].length ? (c[4].at(-1).mat ? 'hoan' : 'vang') : c[3] == 'xong' ? 'thieu' : c[3];

/* ---------- Các màn bổ sung ---------- */
const MAN = {
  'trang-chu': ['TRANG CHỦ', () => `
    <div class="card"><h2><img src="img/ui/hv2-mu.webp" alt="">Học viên: Lê Hoàng Nam&ensp;•&ensp;Khóa B2</h2>${so([['Đã học:', '18/40 giờ'], ['Còn lại:', '22 giờ'], ['DAT:', '512/810 km']])}
      <div class="dong"><span>Hoàn thành khóa học</span><b>65%</b></div>${thanh(65)}</div>
    ${khoi('lich', 'Buổi học sắp tới', `<ul class="tin"><li>${ic('dongho')}<b>Thứ Năm, 17/12 • 08:00 - 10:00</b></li><li>${ic('sach')}Thực hành Sa hình (Bài 1 - 5)</li><li>${ic('nguoi')}Thầy Nguyễn Văn Hùng</li><li>${ic('ghim')}Xe 30A-567.89 • Bãi tập số 1</li></ul><button class="cta" data-go="dat-lich">Chi tiết & Chỉ đường</button>`)}
    <div class="card muc">${[['lich', 'Đặt lịch tập xe', 'data-go="dat-lich"'], ['sach', 'Ôn 600 câu lý thuyết', 'data-go="on-tap"'], ['phim', '120 tình huống mô phỏng', 'data-soon'], ['xe', 'Nhật ký thực hành DAT', 'data-go="tien-do"']].map(([i, t, a]) => `<button ${a}>${ic(i)}<span>${t}</span>${ic('phai')}</button>`).join('')}</div>`],

  'dat-lich': ['ĐẶT LỊCH TẬP XE', () => `
    <h2>Chọn ngày</h2><div class="ngay">${DAYS.map(([w, d]) => `<button data-ngay="${d}" data-w="${w}" aria-pressed="${d == 17}"><span>${w}</span><b>${d}</b></button>`).join('')}</div>
    <h2>Chọn giờ</h2><div class="gio">${SLOTS.map(([h, n], i) => `<button data-gio="${h.slice(0, 5)}" aria-pressed="${!i}" ${n ? '' : 'disabled'}><b>${h}</b><span>${n ? `Còn ${n} xe` : 'Đầy'}</span></button>`).join('')}</div>
    <h2>Giáo viên & xe</h2><div class="card nguoi"><img src="img/ui/hv2-thay.webp" alt=""><div><b>Thầy Nguyễn Văn Hùng</b><span>Xe 30A-567.89 (Số sàn)</span><span>Bãi tập Sa hình số 1</span></div></div>
    <button class="cta" id="dat1" data-a="book1"></button>`, () => lich1()],

  'on-tap': ['ÔN TẬP LÝ THUYẾT', () => '<div id="quiz"></div>', () => quiz()],

  'tien-do': ['TIẾN ĐỘ KHÓA HỌC', () => {
    const L = [['DAT', 63, '512 / 810 km'], ['Lý thuyết', 75, '450 / 600 câu'], ['Mô phỏng', 71, '85 / 120 TH']];
    return (M == 1
      ? `<div class="vong">${L.map(([a, p, s]) => `<div class="card"><div class="ring" style="--p:${p}"><b>${p}%</b></div><b>${a}</b><span>${s}</span></div>`).join('')}</div>`
      : khoi('chart', 'Kết quả học tập', L.map(([a, p, s]) => `<div class="dong"><span>${a}</span><b>${s}</b></div>${thanh(p)}`).join('')))
      + khoi('diem', 'Các mốc khóa học', `<ol class="moc">${MOC.map(([a, b, s]) => `<li><img src="img/ui/gv2-${s}.webp" alt="${s == 'dang' ? 'Đang học' : 'Chưa học'}"><div><b>${a}</b><span>${b}</span></div></li>`).join('')}</ol>`)
      + khoi('xe', 'Nhật ký DAT gần đây', `<ul class="ke">${[['Thứ Bảy, 12/12', '42 km'], ['Thứ Năm, 10/12', '38 km'], ['Thứ Ba, 08/12', '45 km']].map(([a, b]) => `<li><span>${a}</span><b>${b}</b></li>`).join('')}</ul>`);
  }],

  'lich-day': ['LỊCH DẠY HÔM NAY', () => `
    <div class="dai">Giáo viên: <b>Nguyễn Văn Hùng</b>&ensp;•&ensp;<b>30A-567.89</b></div>
    <div class="card">${so([['Ca hôm nay:', '<span id="ca2">3/5</span>'], ['Số giờ dạy:', '118h'], ['Học viên:', '12']])}</div>
    <div class="card ca"><h2>${ic('lich')}Các ca trong ngày</h2><div id="ca-ngay"></div></div>`],

  'hoc-vien': ['HỌC VIÊN', () => `
    <label class="tim">${ic('tim')}<input id="tim" type="search" placeholder="Tìm tên hoặc khóa" autocomplete="off" aria-label="Tìm học viên"></label>
    <p class="phu" id="dem" role="status"></p><div id="ds"></div>`, () => { $('#tim').oninput = dsHV; dsHV(); }],

  'danh-gia': ['ĐÁNH GIÁ & THƯỞNG', () => '<div id="dg"></div>'],

  'ca-nhan': ['CÁ NHÂN', () => `
    <div class="card nguoi ${M == 1 ? 'dam' : ''}"><img class="tron" src="img/ui/gv${M}-avatar.webp" alt=""><div><b>Nguyễn Văn Hùng</b><span>Giáo viên thực hành hạng B2</span></div></div>
    ${khoi('chart', 'Tháng này', so([['Ca dạy:', '64'], ['Số giờ:', '118h'], ['Học viên:', '12']]))}
    ${khoi('xe', 'Xe phụ trách', `<ul class="ke"><li><span>Biển số</span><b>30A-567.89</b></li><li><span>Loại xe</span><b>Số sàn B2</b></li><li><span>Bãi tập</span><b>Sa hình số 1</b></li></ul>`)}
    <button class="vien rong" data-a="logout">ĐĂNG XUẤT</button>`]
};

/* Dựng màn bổ sung: mượn thanh trên và thanh dưới của màn có ảnh mẫu cùng vai trò */
for (const id of [...TABS.hv, ...TABS.gv]) {
  if ($('#' + id)) continue;
  const r = roleOf(id), g = $('#' + CO_ANH[r]), [ten, body] = MAN[id], s = document.createElement('section');
  s.id = id; s.hidden = true; s.className = `moi m${M} ${r}`; s.style.cssText = g.style.cssText;
  const h = $('header', g).cloneNode(true), n = $('nav', g).cloneNode(true), m = document.createElement('main');
  const t = $$(':scope>.t', h).pop(); t.textContent = ten; t.style.transform = 'translateX(-50%) scaleX(.95)';
  m.style.background = $('main', g).style.background; m.innerHTML = `<div class="flow">${body()}</div>`;
  const B = $$('button', n), cu = TABS[r].indexOf(CO_ANH[r]), moi = TABS[r].indexOf(id), vach = $$(':scope>div:not(.hi)', n)[1];
  const mau = [B[cu], B[cu ? 0 : 1]].map(b => { const { color, fontWeight } = $('.t', b).style; return { color, fontWeight }; });
  B.forEach((b, i) => {
    const bat = i == moi; Object.assign($('.t', b).style, mau[bat ? 0 : 1]);
    if (bat != (i == cu)) $('img', b).src = $('img', b).getAttribute('src').replace(/(\.\w+)$/, '-b$1'); // "-b": biểu tượng ở trạng thái ngược lại
    bat ? b.setAttribute('aria-current', 'page') : b.removeAttribute('aria-current');
  });
  if (vach) vach.style.left = parseFloat(vach.style.left) + parseFloat(B[moi].style.left) - parseFloat(B[cu].style.left) + 'rem';
  s.append(h, m, n); $('#toast').before(s);
}
// Phần ghi kết quả buổi dạy nằm trong màn Lịch dạy
$('#lich-day main').insertAdjacentHTML('beforeend', '<div class="flow" id="ghi" hidden><div id="kq"></div></div>');
const tenLD = $$('#lich-day header>.t').pop(), TEN_LD = tenLD.textContent;
$$('nav').forEach(n => { const r = roleOf(n.closest('section').id); $$('button', n).forEach((b, i) => { delete b.dataset.soon; b.dataset.go = TABS[r][i]; }); });
$$('header button').forEach(b => { delete b.dataset.soon; b.dataset.a = /thông báo/.test(b.ariaLabel) ? 'bell' : 'menu'; });

/* ---------- Chuyển màn, thông báo nhanh, bảng trượt ---------- */
let tid, cur;
function toast(t) { const e = $('#toast'); e.textContent = t; e.hidden = false; clearTimeout(tid); tid = setTimeout(() => e.hidden = true, 2600); }
function show() {
  const k = location.hash.slice(1).split('/')[0]; cur = $$('section').some(s => s.id == k) ? k : 'dang-nhap';
  $$('section').forEach(s => s.hidden = s.id != cur); $('#toast').hidden = true; dong(); lichDay(); ketQua();
  $(`#${cur} main`).scrollTop = 0;
}
const go = k => { if (location.hash == '#' + k) show(); else location.hash = k; };
let tu;
function sheet(t, body) { tu = document.activeElement; $('#sheet').innerHTML = `<div class="to" role="dialog" aria-modal="true" aria-label="${t}"><h3>${t}</h3>${body}<button class="vien rong" data-a="dong">ĐÓNG</button></div>`; $('#sheet').className = roleOf(cur); $('#sheet').hidden = false; $('#sheet button, #sheet textarea').focus(); }
function dong() { $('#sheet').hidden = true; if (tu?.isConnected) tu.focus({ preventScroll: true }); tu = null; }
$('#sheet').addEventListener('click', e => { if (e.target.id == 'sheet') dong(); });

/* ---------- Đặt lịch ---------- */
const pick = (L, b) => L.forEach(x => on(x, x == b));
function lich1() { const d = $$('[data-ngay]').find(isOn), g = $$('[data-gio]').find(isOn); $('#dat1').textContent = `ĐẶT LỊCH ${g.dataset.gio} • ${d.dataset.w} ${d.dataset.ngay}/12`; }
const days = $$('[data-day]'), slots = $$('[data-h]'), px = (e, k) => parseFloat(e.style[k]);
const T0 = $('#tick') && [px($('#tick'), 'left') - px(slots[0], 'left'), px($('#tick'), 'top') - px(slots[0], 'top')];
function lich2() {
  const d = days.find(isOn), s = slots.find(isOn), c = px(d, 'left') + px(d, 'width') / 2;
  $('#cir').style.left = c - px($('#cir'), 'width') / 2 + 'rem'; $('#cho').style.left = c + 'rem';
  $('#tick').style.left = px(s, 'left') + T0[0] + 'rem'; $('#tick').style.top = px(s, 'top') + T0[1] + 'rem';
  $('#cta').textContent = `XÁC NHẬN ĐẶT LỊCH (${s.dataset.h} ${d.dataset.w} ${d.dataset.day}/12)`;
}

/* ---------- Ôn tập ---------- */
let q = 0, chon = null, dung = 0;
function quiz() {
  const E = $('#quiz');
  if (q >= CAU.length) { E.innerHTML = `<div class="card ket"><span>Kết quả</span><b>${dung}/${CAU.length}</b><span>câu trả lời đúng</span></div><button class="cta" data-a="lai">LÀM LẠI</button>`; return; }
  const [c, L, d] = CAU[q], xong = chon != null;
  E.innerHTML = `<div class="dong"><b>Câu ${q + 1}/${CAU.length}</b><span>Đúng: ${dung}</span></div>${thanh((q + xong) / CAU.length * 100)}
    <div class="card hoi"><p>${c}</p>${M == 2 ? '<!---->' : '</div><div class="dap">'}${L.map((t, i) => `<button data-dap="${i}" ${xong ? 'disabled' : ''} class="${!xong ? '' : i == d ? 'ok' : i == chon ? 'sai' : ''}"><b>${i + 1}</b><span>${t}</span></button>`).join('')}</div>
    <p class="phu" role="status">${xong ? (chon == d ? 'Chính xác.' : `Chưa đúng. Đáp án là câu ${d + 1}.`) : 'Chọn một đáp án.'}</p>
    <button class="cta" data-a="tiep" ${xong ? '' : 'disabled'}>${q == CAU.length - 1 ? 'XEM KẾT QUẢ' : 'CÂU TIẾP THEO'}</button>`;
}

/* ---------- Danh sách học viên ---------- */
function dsHV() {
  const k = $('#tim').value.trim().toLowerCase(), L = HV.filter(h => (h[0] + ' ' + h[1]).toLowerCase().includes(k));
  $('#dem').textContent = L.length ? `${L.length} học viên` : 'Không tìm thấy học viên phù hợp.';
  $('#ds').className = L.length && M == 2 ? 'card' : ''; // mẫu 1: mỗi người một thẻ; mẫu 2: một thẻ chia dòng
  $('#ds').innerHTML = L.map(h => `<button class="hv" data-hv="${HV.indexOf(h)}"><i>${h[0].split(' ').pop()[0]}</i><div><b>${h[0]}</b>${M == 1 ? `<span>Hạng B2 - Khóa ${h[1]}</span>` : thanh(h[2])}</div><em>${h[2]}%</em></button>`).join('');
}

/* ---------- Lịch dạy ---------- */
function lichDay() {
  const n = CA.filter(c => c[3] == 'xong').length + '/' + CA.length;
  if (M == 1) {
    const c = CA[3]; $('#ca').textContent = n; $('#live').hidden = c[3] != 'dang'; $('#nowt').textContent = `${c[0]} (${TT[ttCa(c)][0]})`;
    const b = $('#now [data-a=end]'); b.disabled = c[3] != 'dang'; b.style.opacity = b.disabled ? .5 : 1; return;
  }
  $('#ca2').textContent = n;
  $('#ca-ngay').innerHTML = CA.map((c, i) => {
    const s = ttCa(c), ghi = `<button class="cta" data-go="lich-day/${i}">GHI KẾT QUẢ</button>`;
    return `<div class="hang ${s}"><img src="img/ui/gv2-${TT[s][1]}.webp" alt=""><div><b>${c[0]}</b><span>${c[1]}</span><span>${c[2]} <em>(${TT[s][0]})</em></span>${s == 'dang' ? `<div class="doi"><button class="vien" data-a="end">KẾT THÚC CA</button>${ghi}</div>` : s == 'thieu' ? `<div class="doi mot">${ghi}</div>` : s == 'cho' ? '' : `<button class="xem" data-go="lich-day/${i}">Xem kết quả</button>`}</div></div>`;
  }).join('');
}

/* ---------- Kết quả buổi dạy (UC-TEA-05, FN-04-04, BR-18) ----------
   #lich-day/<ca>: ghi mới hoặc xem; #lich-day/<ca>/sua: sửa, lưu thành bản mới.
   #lich-day/ca: danh sách ca (mẫu 1; mẫu 2 đã có sẵn danh sách trong Lịch dạy) */
const sl = n => String(n).replace('.', ','), doc = e => /^\d+([.,]\d+)?$/.test(e.value.trim()) ? +e.value.trim().replace(',', '.') : NaN;
const gioLich = c => { const [a, b] = c[0].split(' - ').map(t => t.split(':')).map(([h, m]) => +h + m / 60); return b - a; };
const caMo = () => { const [m, i] = location.hash.split('/'); return m == '#lich-day' ? CA[i] : undefined; };
const tomTat = r => r.mat ? `Có mặt, ${sl(r.gio)} giờ, ${sl(r.km)} km` : 'Vắng';
function ketQua() {
  const c = caMo(), E = $('#kq'), ghi = c && c[3] != 'cho', mo = ghi || M == 1 && location.hash.startsWith('#lich-day/'); // chưa đến giờ học thì không ghi được
  $('#ghi').hidden = !mo; $('#lich-day main>:first-child').hidden = mo; tenLD.textContent = ghi ? 'KẾT QUẢ BUỔI DẠY' : mo ? 'CA DẠY HÔM NAY' : TEN_LD;
  if (!mo) return;
  const ve = `<button class="lui" data-go="lich-day${ghi && M == 1 ? '/ca' : ''}">${ic('phai')}${ghi && M == 1 ? 'Ca dạy hôm nay' : 'Lịch dạy'}</button>`;
  if (!ghi) {
    E.innerHTML = `${ve}<div class="card ca">${CA.map((c, i) => { const s = ttCa(c), cho = s == 'cho'; return `<button class="hang ${s}" data-go="lich-day/${i}" ${cho ? 'disabled' : ''}><img src="img/ui/gv2-${TT[s][1]}.webp" alt=""><div><b>${c[0]}</b><span>${c[1]} • ${c[2]}</span><em>${cho ? `Ghi được từ ${c[0].slice(0, 5)}` : TT[s][0]}</em></div>${cho ? '' : ic('phai')}</button>`; }).join('')}</div>`;
    return;
  }
  const L = c[4], r = L.at(-1), sua = r && location.hash.endsWith('/sua'), khoa = HV.find(h => h[0] == c[1])[1];
  const dau = `${ve}
    <div class="card ${M == 1 ? 'dam' : ''}"><div class="buoi"><b>${c[1]}</b><span>Hạng B2 - Khóa ${khoa}</span><span>${c[0]} • ${c[2]}</span></div></div>`;
  if (r && !sua) {
    E.innerHTML = dau + khoi('diem', 'Kết quả', `<ul class="ke"><li><span>Điểm danh</span><b class="${ttCa(c)}">${r.mat ? 'Có mặt' : 'Vắng'}</b></li>${r.mat ? `<li><span>Giờ học</span><b>${sl(r.gio)} giờ</b></li><li><span>Quãng đường</span><b>${sl(r.km)} km</b></li>` : ''}<li><div><span>Nhận xét</span><p>${esc(r.nx) || 'Không có'}</p></div></li><li><span>Ghi lúc</span><b>${r.luc}</b></li></ul>`)
      + (L.length > 1 ? khoi('dongho', 'Lịch sử ghi', `<ul class="ke">${L.map((x, i) => `<li><div><b>Lần ${i + 1} • ${x.luc}</b><span>${tomTat(x)}</span>${x.ly ? `<span>Lý do sửa: ${esc(x.ly)}</span>` : ''}</div></li>`).reverse().join('')}</ul>`) : '')
      + `<button class="vien" data-go="lich-day/${CA.indexOf(c)}/sua">SỬA KẾT QUẢ</button>`;
    return;
  }
  E.innerHTML = dau + khoi('diem', sua ? 'Sửa kết quả' : 'Ghi kết quả', `<div class="nhap">
      <div class="mat" role="group" aria-label="Điểm danh">${[['1', 'Có mặt'], ['0', 'Vắng']].map(([v, t]) => `<button data-mat="${v}" aria-pressed="${!!r && r.mat == +v}">${t}</button>`).join('')}</div>
      <div class="cap" id="co-mat" ${r?.mat ? '' : 'hidden'}><label>Giờ học<input id="kq-gio" inputmode="decimal" autocomplete="off" value="${sl(r?.gio ?? gioLich(c))}"></label><label>Số km<input id="kq-km" inputmode="decimal" autocomplete="off" value="${r?.km != null ? sl(r.km) : ''}"></label></div>
      <label>Nhận xét<textarea id="kq-nx" rows="3" placeholder="Không bắt buộc">${esc(r?.nx ?? '')}</textarea></label>
      ${sua ? '<label>Lý do sửa<input id="kq-ly" autocomplete="off"></label>' : ''}
      <p class="loi" id="kq-loi" role="alert" hidden></p></div>`)
    + `<button class="cta" data-a="luukq">LƯU KẾT QUẢ</button><p class="phu">Giờ và km chỉ để theo dõi, không thay số liệu DAT chính thức của trường.</p>`;
}
function luuKQ() {
  const c = caMo(), m = $$('[data-mat]').find(isOn), ly = $('#kq-ly'), g = $('#kq-gio'), k = $('#kq-km'), mat = m?.dataset.mat == '1';
  const loi = [[!m, $('[data-mat]'), 'Chọn Có mặt hoặc Vắng.'], [mat && !(doc(g) > 0), g, 'Nhập giờ học là số lớn hơn 0, ví dụ 1,5.'], [mat && isNaN(doc(k)), k, 'Nhập số km, ví dụ 12 hoặc 12,5.'], [ly && !ly.value.trim(), ly, 'Nhập lý do sửa.']].find(x => x[0]);
  $$('#kq input').forEach(i => i.removeAttribute('aria-invalid'));
  $('#kq-loi').hidden = !loi;
  if (loi) { $('#kq-loi').textContent = loi[2]; if (loi[1].matches('input')) loi[1].setAttribute('aria-invalid', true); return loi[1].focus(); }
  c[4].push({ mat, ...(mat && { gio: doc(g), km: doc(k) }), nx: $('#kq-nx').value.trim(), ly: ly?.value.trim(), luc: LUC });
  c[3] = 'xong'; // đã ghi kết quả thì ca cũng kết thúc
  history.replaceState(null, '', '#lich-day/' + CA.indexOf(c)); show();
  toast(ly ? 'Đã lưu bản sửa, bản cũ vẫn được giữ' : mat ? 'Đã lưu. Học viên được mời đánh giá buổi học' : 'Đã lưu: học viên vắng mặt');
}

/* ---------- Đánh giá và tiền thưởng (UC-TEA-09, BR-35): không hiện tên học viên, giáo viên không sửa hay xóa được ---------- */
function danhGia() {
  const dem = [0, 1, 2, 3, 4].map(i => DG.reduce((t, [, n]) => t + n[i], 0)), tong = dem.reduce((a, b) => a + b), tb = dem.reduce((t, n, i) => t + n * (5 - i), 0) / tong;
  const tien = n => n.toLocaleString('vi-VN') + 'đ', tot = n => n.slice(0, 6 - THUONG.tu).reduce((a, b) => a + b), sao = n => `<span class="sao" role="img" aria-label="${n} sao">${'★'.repeat(n)}<i>${'★'.repeat(5 - n)}</i></span>`;
  const muc = (a, p, b) => `<li><span>${a}</span>${thanh(p)}<b>${b}</b></li>`;
  $('#dg').innerHTML = `<div class="card ${M == 1 ? 'dam' : ''} tong"><div><span>Điểm trung bình</span><b>${sl(tb.toFixed(1))}<small>/5</small></b><span>${tong} đánh giá</span></div><div><span>Thưởng tháng 12</span><b>${tien(tot(DG[0][1]) * THUONG.muc)}</b><span>${tot(DG[0][1])} đánh giá tốt</span></div></div>
    ${khoi('tien', 'Tiền thưởng', `<ul class="ke">${DG.map(([t, n], i) => `<li><div><b>${t}${i ? '' : ' (tạm tính)'}</b><span>${tot(n)} đánh giá tốt × ${tien(THUONG.muc)}</span></div><b>${tien(tot(n) * THUONG.muc)}</b></li>`).join('')}</ul><p class="phu luat">Đánh giá tốt là từ ${THUONG.tu} sao trở lên. Mức thưởng minh họa, chưa chốt.</p>`)}
    ${khoi('thoai', 'Nhận xét mới nhất', `<ul class="ke">${NX.map(([n, d, t], i) => `<li><div class="nx"><div>${sao(n)}<span>Buổi học ${d}</span></div><p>${t}</p><div>${n >= THUONG.tu ? `<b class="hoan">+${tien(THUONG.muc)}</b>` : '<span>Không tính thưởng</span>'}<button class="xem" data-bao="${i}">Báo AMI</button></div></div></li>`).join('')}</ul>`)}
    ${khoi('sao', 'Phân bố sao', `<ul class="muc-sao">${dem.map((n, i) => muc(`${5 - i} sao`, n / tong * 100, n)).join('')}</ul>`)}
    ${khoi('chart', 'Điểm theo tiêu chí', `<ul class="muc-sao rong2">${TIEU_CHI.map(([a, d]) => muc(a, d * 20, sl(d))).join('')}</ul>`)}`;
}

/* ---------- Thao tác ---------- */
const A = {
  login() { go(isOn($('#rgv')) ? 'lich-day' : 'trang-chu'); },
  eye(b) { const i = $('#mk'), s = i.type == 'password'; i.type = s ? 'text' : 'password'; b.ariaLabel = s ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'; },
  menu() {
    const gv = roleOf(cur) == 'gv';
    sheet(gv ? 'Nguyễn Văn Hùng' : 'Lê Hoàng Nam', `<p class="phu">${gv ? 'Giáo viên • Xe 30A-567.89' : 'Học viên • Hạng B2 - Khóa K68'}</p><button class="cta" data-go="${gv ? 'trang-chu' : 'lich-day'}">XEM CHẾ ĐỘ ${gv ? 'HỌC VIÊN' : 'GIÁO VIÊN'}</button><button class="vien rong" data-a="logout">ĐĂNG XUẤT</button>`);
  },
  bell(b) { sheet('Thông báo', `<ul class="ke">${TB[roleOf(cur)].slice(0, parseInt(b.ariaLabel)).map(([a, c]) => `<li><div><b>${a}</b><span>${c}</span></div></li>`).join('')}</ul>`); },
  dong, logout() { go('dang-nhap'); },
  book1() { toast($('#dat1').textContent.replace('ĐẶT LỊCH', 'Đã đặt lịch')); },
  book() { const d = days.find(isOn), s = slots.find(isOn); toast(`Đã đặt lịch ${s.dataset.h}, ${d.dataset.w} ngày ${d.dataset.day}/12`); },
  tiep() { q++; chon = null; quiz(); $('#on-tap main').scrollTop = 0; }, lai() { q = dung = 0; chon = null; quiz(); },
  end() { CA[3][3] = 'xong'; lichDay(); toast('Đã kết thúc ca, hãy ghi kết quả buổi dạy'); },
  luukq: luuKQ,
  guibao() { if (!$('#bao').value.trim()) return $('#bao').focus(); dong(); toast('Đã gửi AMI xem xét đánh giá này'); }
};
document.addEventListener('keydown', e => {
  if (e.key == 'Escape' && !$('#sheet').hidden) dong();
  if (e.key == 'Enter' && e.target.closest('#dang-nhap') && e.target.matches('input')) A.login();
});
document.addEventListener('click', e => {
  const b = e.target.closest('#phone button'); if (!b) return; const d = b.dataset;
  if (d.role) { on($('#rgv'), d.role == 'gv'); on($('#rhv'), d.role == 'hv'); }
  else if (d.day) { pick(days, b); lich2(); } else if (d.h) { pick(slots, b); lich2(); }
  else if (d.ngay) { pick($$('[data-ngay]'), b); lich1(); } else if (d.gio) { pick($$('[data-gio]'), b); lich1(); }
  else if (d.dap) { chon = +d.dap; if (chon == CAU[q][2]) dung++; quiz(); $('#quiz .cta').focus({ preventScroll: true }); }
  else if (d.mat) { pick($$('[data-mat]'), b); $('#co-mat').hidden = d.mat == '0'; $('#kq-loi').hidden = true; }
  else if (d.bao) sheet('Báo AMI về đánh giá', `<p class="phu">${NX[d.bao][0]} sao • Buổi học ${NX[d.bao][1]}</p><textarea id="bao" rows="4" aria-label="Lý do" placeholder="Vì sao đánh giá này chưa hợp lý?"></textarea><button class="cta" data-a="guibao">GỬI AMI</button>`);
  else if (d.hv) { const h = HV[d.hv]; sheet(h[0], `<p class="phu">Hạng B2 - Khóa ${h[1]}</p><div class="dong"><span>Hoàn thành khóa học</span><b>${h[2]}%</b></div>${thanh(h[2])}`); }
  else if (d.go) go(d.go); else if (d.a) A[d.a](b); else if ('soon' in d) toast('Chức năng này chưa có trong bản demo');
});
Object.entries(MAN).forEach(([id, m]) => { if (m[2] && $('#' + id).classList.contains('moi')) m[2](); });
danhGia(); addEventListener('hashchange', show); show();
