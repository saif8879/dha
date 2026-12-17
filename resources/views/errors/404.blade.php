@extends('errors::minimal')

@php
    // A message from the app itself (for example "Select a business first.") helps; the router's own text does not.
    $said = isset($exception) ? (string) $exception->getMessage() : '';
    $show = $said !== '' && $exception->getPrevious() === null && ! str_starts_with($said, 'The route ');
@endphp

@section('title', 'Page not found')
@section('code', '404')
@section('message', $show ? $said : 'We could not find this page. The link may be old, or the address may have a small mistake.')
@section('hint', 'Check the address, or use the buttons below.')
