@extends('layouts.app', ['scripts' => ['resources/js/home.js']])

@section('content')
    @include('pages.home.hero')
    @include('pages.home.categories')
    @include('pages.home.stats')
    @include('pages.home.schools')
    @include('pages.home.reasons')
    @include('pages.home.experience')
    @include('pages.home.floating')
@endsection
