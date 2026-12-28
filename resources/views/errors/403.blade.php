@extends('errors.layout')

@section('title', 'Access denied')
@section('tone', 'warning')
@section('code', '403')
@section('heading', "You can't open this page")
@section('description', 'It belongs to someone else, or needs an account that may see it.')

@section('actions')
    <a href="{{ url('/') }}" class="error-btn error-btn-primary">Go home</a>
    @guest
        <a href="{{ route('login') }}" class="error-btn error-btn-secondary">Sign in</a>
    @else
        <a href="{{ url('/contact') }}" class="error-btn error-btn-secondary">Contact support</a>
    @endguest
@endsection
