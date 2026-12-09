@extends('admin.layout')
@section('title', 'Sửa câu hỏi '.$question->number)
@section('content')
<div class="top"><h1>Sửa câu hỏi {{ $question->number }}</h1></div><div class="card">
@if ($errors->any())<div class="error-box" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<form class="admin-form" method="post" action="{{ route('admin.questions.update', $question) }}">
@csrf @method('PUT')
<label>Chương <input type="number" name="chapter_number" value="{{ old('chapter_number', $question->chapter_number) }}" required></label>
<label>Slug <input name="slug" value="{{ old('slug', $question->slug) }}" required></label>
<label>Câu hỏi <textarea name="text" required>{{ old('text', $question->text) }}</textarea></label>
@foreach (old('options', $question->options) as $index => $option)
<label>Đáp án {{ $index + 1 }} <textarea name="options[]" required>{{ $option }}</textarea></label>
@endforeach
<label>Vị trí đáp án đúng (bắt đầu từ 0) <input type="number" min="0" name="correct_index" value="{{ old('correct_index', $question->correct_index) }}" required></label>
<label>Mẹo <textarea name="tip">{{ old('tip', $question->tip) }}</textarea></label>
<label>Giải thích <textarea name="explanation">{{ old('explanation', $question->explanation) }}</textarea></label>
<label>Trạng thái <select name="explanation_status"><option value="">Chưa duyệt</option>@foreach (['draft', 'reviewed', 'approved'] as $status)<option value="{{ $status }}" @selected(old('explanation_status', $question->explanation_status) === $status)>{{ $status }}</option>@endforeach</select></label>
<fieldset><legend>Bộ đề / điểm liệt</legend>@foreach ($sets as $set)
<label><input type="checkbox" name="sets[]" value="{{ $set->id }}" @checked(in_array($set->id, old('sets', $question->sets->pluck('id')->all())))>{{ $set->name }}</label>
<label><input type="checkbox" name="critical_sets[]" value="{{ $set->id }}" @checked(in_array($set->id, old('critical_sets', $question->sets->filter(fn ($item) => $item->pivot->is_critical)->pluck('id')->all())))> Điểm liệt</label>
@endforeach</fieldset>
<button class="btn" type="submit">Lưu câu hỏi</button>
</form></div>
@endsection
