@extends('layouts.app')

@section('eyebrow', 'Content')
@section('title', 'Import questions')

@section('content')
<div class="panel mx-auto max-w-2xl p-5 sm:p-6">
    <h2 class="section-title">Excel upsert</h2>
    <p class="mt-2 text-sm text-ink-soft">
        Upload the question bank workbook again and again. Rows are matched by <strong>question_id</strong> -
        existing questions update, new ones create.
    </p>

    <form method="POST" action="{{ route('admin.questions.import.store') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
        @csrf
        <div>
            <label class="label">Excel file (.xlsx)</label>
            <input class="input" type="file" name="file" accept=".xlsx,.xls,.csv" required>
        </div>
        <button class="btn-primary w-full sm:w-auto">Upload & sync</button>
    </form>
</div>
@endsection
