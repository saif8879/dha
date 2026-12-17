@extends('errors::minimal')

{{-- Any other server error without its own page (for example 502 or 504). --}}
@section('title', 'Something went wrong')
@section('code', isset($exception) ? (string) $exception->getStatusCode() : '500')
@section('message', 'Sorry, this is a problem on our side, not something you did.')
@section('hint', 'Please try again in a few minutes. If it keeps happening, tell us what you were doing and we will fix it.')
