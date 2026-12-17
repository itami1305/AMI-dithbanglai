@extends('admin.layout')
@section('title', 'Lập học phí: '.$student->name)
@section('content')
@include('admin.app.partials.head', ['eyebrow' => 'Lập học phí · '.$student->phone, 'heading' => $student->name, 'back' => 'admin.students.index'])
<form class="admin-form" method="post" action="{{ route('admin.students.app.tuition.store', $student) }}">@include('admin.partials.modal-field')
    @include('admin.app.partials.tuition-fields', ['paid' => (int) $student->paid])
    <div><button class="btn" type="submit">Lập học phí</button></div>
</form>
@endsection
