@extends('layouts.app', ['title' => 'Không tìm thấy trang', 'index' => false])

@section('content')
<div class="max-w-xl mx-auto px-4 py-24 text-center">
    <p class="text-6xl font-extrabold text-red-gradient">404</p>
    <h1 class="mt-4 text-2xl font-extrabold text-gray-900">Không tìm thấy trang bạn cần</h1>
    <a href="{{ route('home') }}" class="inline-block mt-8 px-8 py-3 rounded-full bg-red-gradient text-white font-bold">Về trang chủ</a>
</div>
@endsection
