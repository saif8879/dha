@extends('errors::minimal')

{{-- Any other request error without its own page (for example 405 or 413). --}}
@section('title', 'This did not work')
@section('code', isset($exception) ? (string) $exception->getStatusCode() : '400')
@section('message', 'We could not do what was asked on this page.')
@section('hint', 'Go back and try again. If it keeps happening, tell us what you were doing.')
