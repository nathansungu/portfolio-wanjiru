@extends('errors.layout')

@section('code', '500')
@section('title', 'Something went wrong on our side')
@section('message', 'It is not you. The problem has been logged. Please try again in a moment.')
@section('actions')
    <button class="btn btn-brand" type="button" onclick="location.reload()">Try again</button>
    <a class="btn" href="/">Go to the home page</a>
@endsection
