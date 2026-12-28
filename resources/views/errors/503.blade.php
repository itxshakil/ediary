@extends('errors.layout')

@section('title', 'Down for maintenance')
@section('tone', 'neutral')
@section('code', '503')
@section('heading', "We're tidying up")
@section('description', 'This usually takes a few minutes. Please try again shortly.')

@section('head')
    <meta http-equiv="refresh" content="60" />
@endsection

@section('actions')
    <a href="{{ url()->current() }}" class="error-btn error-btn-primary">Refresh</a>
@endsection
