@extends('layouts.app')

@section('eyebrow', $mode === 'cbme' ? 'CBME practice' : 'Region practice')
@section('title', $quiz->title)

@section('content')
@include('partials.exam_prepare_shell', [
    'quiz' => $quiz,
    'packManifest' => $packManifest,
    'mode' => 'prepare',
    'attempt' => null,
    'startAction' => $startAction,
])
@endsection
