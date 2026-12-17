@extends('errors::minimal')

@section('title', 'Something went wrong')
@section('code', '500')
@section('message', 'Sorry, this is a problem on our side, not something you did.')
@section('hint', 'Please try again in a few minutes. If it keeps happening, tell us what you were doing and we will fix it.')
