@extends('layouts.app')

@section('title', 'Table Not Found')

@section('content')
<section class="card empty-state-card">
    <div class="empty-state-icon" aria-hidden="true">?</div>
    <h1 class="empty-state-title">Table Record Not Found</h1>
    <p class="empty-state-text">
        The requested restaurant table could not be found. It may have been deleted.
    </p>
    <div class="empty-state-actions">
        <a href="{{ route('tables.index') }}" class="btn btn-primary">Back to All Tables</a>
        <a href="{{ route('tables.create') }}" class="btn btn-secondary">+ Add New Table</a>
    </div>
</section>
@endsection
