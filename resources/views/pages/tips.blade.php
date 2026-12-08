@extends('layouts.app', [
    'title' => 'Mẹo thi lý thuyết bằng lái xe và sa hình',
    'description' => 'Tổng hợp mẹo thi lý thuyết, quy tắc giải sa hình, mẹo 120 tình huống mô phỏng và các lỗi dễ rớt khi thi sa hình.',
    'breadcrumbs' => ['Mẹo ôn thi' => route('tips')],
])

@section('content')
<section class="py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto mb-12">
            <span class="text-red-600 font-bold text-sm uppercase tracking-wider">Bí kíp độc quyền AMI</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-900 mt-2">Tổng Hợp Mẹo Thi Lý Thuyết &amp; Sa Hình</h1>
            <p class="text-gray-600 mt-3">Ghi nhớ nhanh 600 câu hỏi lý thuyết và 11 bài thi thực hành sa hình chỉ trong 2 giờ ôn luyện.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <x-tip-card number="01" title="Mẹo chọn đáp án nhanh (Từ khóa vàng)">
                <ul class="space-y-3 text-sm text-gray-700 leading-relaxed">
                    <li class="p-3 bg-red-50/70 rounded-xl"><strong class="text-red-700">Chọn ngay đáp án có từ:</strong> "Bị nghiêm cấm", "Không được phép", "Chấp hành", "Giảm tốc độ về bên phải".</li>
                    <li class="p-3 bg-gray-50 rounded-xl"><strong>Câu hỏi về nồng độ cồn:</strong> Luôn chọn đáp án "Bị nghiêm cấm" (Tuyệt đối không có nồng độ cồn khi lái xe).</li>
                    <li class="p-3 bg-gray-50 rounded-xl"><strong>Câu hỏi về độ tuổi:</strong> Hạng A1, B (18 tuổi) – Hạng C1 (18 tuổi) – Hạng C (21 tuổi) – Hạng D1, D2 (24 tuổi) – Hạng D (27 tuổi).</li>
                </ul>
            </x-tip-card>

            <x-tip-card number="02" title='Quy tắc giải sa hình "Nhất chớm - Nhì ưu"'>
                <ol class="space-y-2.5 text-sm text-gray-700 list-decimal list-inside">
                    <li><strong>Nhất chớm:</strong> Xe nào đã đi vào giao lộ trước thì được quyền đi trước.</li>
                    <li><strong>Nhì ưu:</strong> Xe ưu tiên theo thứ tự: <em>Hỏa (Cứu hỏa) → Sự (Quân sự) → An (Công an) → Thương (Cứu thương)</em>.</li>
                    <li><strong>Tam đường:</strong> Xe đi trên đường ưu tiên (nhìn biển báo tam giác/hình thoi).</li>
                    <li><strong>Tứ hướng:</strong> Bên phải trống → Rẽ phải → Đi thẳng → Rẽ trái.</li>
                </ol>
            </x-tip-card>

            <x-tip-card number="03" title="Mẹo 120 tình huống mô phỏng (Căn điểm 5/5)">
                <p class="text-sm text-gray-600 mb-3">Bấm phím <strong>Space (Cách)</strong> ngay tại thời điểm phát hiện dấu hiệu nguy hiểm sớm nhất:</p>
                <ul class="space-y-2 text-sm text-gray-700">
                    <li><x-icon name="caret-right" class="text-red-600 mr-2" /> <strong>Xe phía trước phanh gấp:</strong> Bấm ngay khi đèn phanh đỏ của xe trước vừa bật sáng.</li>
                    <li><x-icon name="caret-right" class="text-red-600 mr-2" /> <strong>Xe chuyển làn / vượt ẩu:</strong> Bấm ngay khi bánh xe trước của xe đó vừa đè lên vạch kẻ đường.</li>
                    <li><x-icon name="caret-right" class="text-red-600 mr-2" /> <strong>Người đi bộ sang đường:</strong> Bấm ngay khi người đi bộ vừa bước chân xuống lòng đường.</li>
                </ul>
            </x-tip-card>

            <x-tip-card number="04" title="Lưu ý chống rớt trực tiếp khi thi sa hình">
                <ul class="space-y-2.5 text-sm text-gray-700">
                    <li><x-icon name="circle-xmark" class="text-red-600 mr-2" /> Quên bật xi-nhan trái lúc xuất phát và xi-nhan phải khi kết thúc (-5 điểm/lần).</li>
                    <li><x-icon name="circle-xmark" class="text-red-600 mr-2" /> Không thắt dây an toàn trước khi xe lăn bánh (Truất quyền thi ngay lập tức).</li>
                    <li><x-icon name="circle-xmark" class="text-red-600 mr-2" /> Dừng xe non hoặc lố vạch dừng người đi bộ và dốc cầu (-5 điểm).</li>
                    <li><x-icon name="circle-check" class="text-green-600 mr-2" /> Giữ tốc độ chậm, côn ra ga vào nhịp nhàng, điểm đậu tối thiểu <strong>80/100 điểm</strong>.</li>
                </ul>
            </x-tip-card>
        </div>
    </div>
</section>
@endsection
