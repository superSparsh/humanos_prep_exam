@extends('layouts.app')

@section('eyebrow', 'Exams')
@section('title', 'Prepare · '.$quiz->title)

@section('content')
@include('partials.exam_prepare_shell', [
    'quiz' => $quiz,
    'packManifest' => $packManifest,
    'mode' => 'ready',
    'attempt' => $attempt,
])
@endsection
