@extends('errors::minimal')

@php
    // The app's own reason (for example "Only the account owner can change the package.") is shown as it is.
    $said = isset($exception) ? (string) $exception->getMessage() : '';
    $show = $said !== '' && ! in_array($said, ['Forbidden', 'This action is unauthorized.'], true);
@endphp

@section('title', 'You cannot open this page')
@section('code', '403')
@section('message', $show ? $said : 'Your account does not have access to this page.')
@section('hint', 'If you need it for your work, ask your business owner or admin to give your role access.')
