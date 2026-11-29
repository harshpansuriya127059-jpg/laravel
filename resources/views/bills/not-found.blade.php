@extends('layouts.app')

@section('title', 'Bill Not Found')

@section('content')
<section class="card empty-state-card">
    <div class="empty-state-icon" aria-hidden="true">?</div>
    <h1 class="empty-state-title">Bill Record Not Found</h1>
    <p class="empty-state-text">
        The requested customer bill could not be found. It may have been deleted.
    </p>
    <div class="empty-state-actions">
        <a href="{{ route('bills.index') }}" class="btn btn-primary">Back to All Bills</a>
        <a href="{{ route('reservations.create') }}" class="btn btn-secondary">Reserve Table &amp; Bill</a>
    </div>
</section>
@endsection
