<?php

namespace Database\Seeders;

use App\Models\Tip;
use Illuminate\Database\Seeder;

/**
 * Starting exam tips of /meo-thi. Runs only while the table is empty, so admin edits are kept.
 */
class TipSeeder extends Seeder
{
    /** @var array<int, array{title: string, content: string}> */
    private const TIPS = [
        [
            'title' => 'Mẹo chọn đáp án nhanh (Từ khóa vàng)',
            'content' => '<ul><li><strong>Chọn ngay đáp án có từ:</strong> "Bị nghiêm cấm", "Không được phép", "Chấp hành", "Giảm tốc độ về bên phải".</li><li><strong>Câu hỏi về nồng độ cồn:</strong> Luôn chọn đáp án "Bị nghiêm cấm" (Tuyệt đối không có nồng độ cồn khi lái xe).</li><li><strong>Câu hỏi về độ tuổi:</strong> Hạng A1, B (18 tuổi) – Hạng C1 (18 tuổi) – Hạng C (21 tuổi) – Hạng D1, D2 (24 tuổi) – Hạng D (27 tuổi).</li></ul>',
        ],
        [
            'title' => 'Quy tắc giải sa hình "Nhất chớm - Nhì ưu"',
            'content' => '<ol><li><strong>Nhất chớm:</strong> Xe nào đã đi vào giao lộ trước thì được quyền đi trước.</li><li><strong>Nhì ưu:</strong> Xe ưu tiên theo thứ tự: <em>Hỏa (Cứu hỏa) → Sự (Quân sự) → An (Công an) → Thương (Cứu thương)</em>.</li><li><strong>Tam đường:</strong> Xe đi trên đường ưu tiên (nhìn biển báo tam giác/hình thoi).</li><li><strong>Tứ hướng:</strong> Bên phải trống → Rẽ phải → Đi thẳng → Rẽ trái.</li></ol>',
        ],
        [
            'title' => 'Mẹo 120 tình huống mô phỏng (Căn điểm 5/5)',
            'content' => '<p>Bấm phím <strong>Space (Cách)</strong> ngay tại thời điểm phát hiện dấu hiệu nguy hiểm sớm nhất:</p><ul><li><strong>Xe phía trước phanh gấp:</strong> Bấm ngay khi đèn phanh đỏ của xe trước vừa bật sáng.</li><li><strong>Xe chuyển làn / vượt ẩu:</strong> Bấm ngay khi bánh xe trước của xe đó vừa đè lên vạch kẻ đường.</li><li><strong>Người đi bộ sang đường:</strong> Bấm ngay khi người đi bộ vừa bước chân xuống lòng đường.</li></ul>',
        ],
        [
            'title' => 'Lưu ý chống rớt trực tiếp khi thi sa hình',
            'content' => '<ul><li>Quên bật xi-nhan trái lúc xuất phát và xi-nhan phải khi kết thúc (-5 điểm/lần).</li><li>Không thắt dây an toàn trước khi xe lăn bánh (Truất quyền thi ngay lập tức).</li><li>Dừng xe non hoặc lố vạch dừng người đi bộ và dốc cầu (-5 điểm).</li><li>Giữ tốc độ chậm, côn ra ga vào nhịp nhàng, điểm đậu tối thiểu <strong>80/100 điểm</strong>.</li></ul>',
        ],
    ];

    public function run(): void
    {
        if (Tip::query()->exists()) {
            return;
        }

        foreach (self::TIPS as $index => $tip) {
            Tip::create($tip + ['sort_order' => ($index + 1) * 10, 'is_active' => true]);
        }
    }
}
