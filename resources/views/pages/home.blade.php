@extends('layouts.app')

@section('content')
    <div class="font-ami bg-[#eeeeee]">
        @include('pages.home.hero')
        @include('pages.home.stats')
        @include('pages.home.videos')
        @include('pages.home.tip-videos')
        @include('pages.home.categories')
        @include('pages.home.schools')
        @include('pages.home.reasons')
        @include('pages.home.experience')
    </div>
    @include('pages.home.floating')
@endsection
