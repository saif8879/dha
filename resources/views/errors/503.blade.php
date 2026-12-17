@extends('errors::minimal')

@php
    // In maintenance Laravel says "Service Unavailable"; a reason from the app itself is shown as it is.
    $said = isset($exception) ? (string) $exception->getMessage() : '';
    $show = $said !== '' && $said !== 'Service Unavailable';
@endphp

@section('title', $show ? 'Not available right now' : 'Dhanode is being updated')
@section('code', '503')
@section('message', $show ? $said : 'We are making Dhanode better. This takes a few minutes.')
@section('hint', 'Please try again shortly. Your data is safe.')
