@extends('errors::minimal')

@section('title', 'Too many tries')
@section('code', '429')
@section('message', 'You tried this too many times in a short time.')
@section('hint', 'Please wait a minute, then try again.')
