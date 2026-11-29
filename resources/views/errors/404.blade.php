@extends('layouts.app')

@section('title', 'Page Not Found')

@section('content')
<section class="card empty-state-card">
    <div class="empty-state-icon" aria-hidden="true">404</div>
    <h1 class="empty-state-title">Page Not Found</h1>
    <p class="empty-state-text">
        The page you requested does not exist in the Restaurant Table Management System.
    </p>
    <div class="empty-state-actions">
        <a href="{{ route('tables.index') }}" class="btn btn-primary">Back to All Tables</a>
        <a href="{{ route('tables.create') }}" class="btn btn-secondary">+ Add New Table</a>
    </div>
</section>
@endsection
