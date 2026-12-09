@extends('admin.layout')
@section('title', 'Câu hỏi')
@section('content')
<div class="top"><h1>Câu hỏi</h1></div>
<form class="search-form" method="get"><input name="q" value="{{ $search }}" placeholder="Số câu hoặc nội dung" aria-label="Tìm câu hỏi"><button class="btn" type="submit">Tìm</button></form>
<div class="card"><div class="table-wrap"><table><thead><tr><th>Số</th><th>Chương</th><th>Nội dung</th><th>Trạng thái giải thích</th><th></th></tr></thead><tbody>
@foreach ($questions as $question)
<tr><td>{{ $question->number }}</td><td>{{ $question->chapter?->name }}</td><td>{{ Str::limit($question->text, 110) }}</td><td>{{ $question->explanation_status }}</td><td><a class="btn gh sm" data-modal-url href="{{ route('admin.questions.edit', $question) }}">Sửa</a></td></tr>
@endforeach
</tbody></table></div>
{{ $questions->links() }}</div>
@endsection
