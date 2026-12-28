@extends('errors.layout')

@section('title', 'Page not found')
@section('tone', 'neutral')
@section('code', '404')
@section('heading', 'Page not found')
@section('description', "We couldn't find " . e(request()->path()) . '. It may have been moved, renamed, or never existed.')

@section('body')
    <form class="error-search" action="{{ route('search') }}" method="get">
        <label
            for="q"
            class="sr-only"
            style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0)"
        >Search people</label>
        <input id="q" type="search" name="q" placeholder="Search people…" autocomplete="off" />
    </form>
@endsection

@section('actions')
    <a href="{{ url('/') }}" class="error-btn error-btn-primary">Go home</a>
    <a href="{{ url('/blog') }}" class="error-btn error-btn-secondary">Read the blog</a>
@endsection

@section('extra')
    <h2 class="error-extra-heading">Where you might have meant to go</h2>
    <div class="suggestion-grid">
        <a href="{{ url('/') }}" class="suggestion-card">
            <span class="suggestion-card-title">Home</span>
        </a>
        <a href="{{ url('/blog') }}" class="suggestion-card">
            <span class="suggestion-card-title">Blog articles</span>
        </a>
        <a href="{{ url('/about') }}" class="suggestion-card">
            <span class="suggestion-card-title">About Ediary</span>
        </a>
        <a href="{{ url('/faq') }}" class="suggestion-card">
            <span class="suggestion-card-title">FAQ</span>
        </a>
        <a href="{{ url('/contact') }}" class="suggestion-card">
            <span class="suggestion-card-title">Contact support</span>
        </a>
        @auth
            <a href="{{ route('diary.create') }}" class="suggestion-card">
                <span class="suggestion-card-title">New diary entry</span>
            </a>
        @else
            <a href="{{ route('register') }}" class="suggestion-card">
                <span class="suggestion-card-title">Create an account</span>
            </a>
        @endauth
    </div>
@endsection
