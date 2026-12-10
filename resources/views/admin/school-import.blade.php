@extends('admin.layout')
@section('title', 'Nhập trường thi từ Excel')
@section('content')
<div class="top"><h1>Nhập trường thi từ Excel</h1></div>
@if($errors->any())<div class="error-box" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card">
    <p>File .xlsx hoặc .xls, hàng đầu gồm: Mã trường, Tên trường, Tỉnh/thành, Địa chỉ, Số điện thoại, và cột Xã/phường nếu có. Mỗi trường một dòng; số điện thoại và xã/phường có thể để trống. Tỉnh/thành ghi theo tên mới hoặc tên cũ trước sáp nhập (ví dụ "Bình Dương" sẽ thành Hồ Chí Minh); Địa chỉ là số nhà, tên đường. Mã trùng sẽ được cập nhật, mã mới sẽ được thêm (tối đa 5000 dòng, 5 MB).</p>
    <form method="post" action="{{ route('admin.content.schools.import') }}{{ request()->boolean('modal') ? '?modal=1' : '' }}" enctype="multipart/form-data" class="admin-form">
        @csrf
        <label for="school-file">Chọn file Excel</label>
        <input id="school-file" type="file" name="file" accept=".xlsx,.xls" required>
        <button class="btn" type="submit">Nhập Excel</button>
    </form>
</div>
@unless(request()->boolean('modal'))<p><a href="{{ route('admin.schools.index') }}">← Quay lại danh sách trường thi</a></p>@endunless
@endsection
