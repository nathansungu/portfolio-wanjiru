@extends('errors.layout')

@section('code', '404')
@section('title', 'This page could not be found')
@section('message', 'The link may be old or mistyped, or the page has moved.')
@section('actions')
    <a class="btn btn-brand" href="/">Go to the home page</a>
    <a class="btn" href="/contact">Contact me</a>
@endsection
