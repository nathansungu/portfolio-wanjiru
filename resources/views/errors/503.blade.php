@extends('errors.layout')

@section('code', '503')
@section('title', 'Back in a few minutes')
@section('message', 'The site is having a short maintenance break. Please check back shortly.')
@section('actions')
    <button class="btn btn-brand" type="button" onclick="location.reload()">Refresh</button>
@endsection
