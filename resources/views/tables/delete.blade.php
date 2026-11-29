@extends('layouts.app')

@section('title', 'Delete Table ' . $table['table_number'])

@section('content')
@php($id = (int) $table['id'])
@php($capacity = (int) $table['seating_capacity'])
@php($status = (string) $table['status'])

<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('tables.index') }}">Tables</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('tables.show', ['id' => $id]) }}">Table {{ $table['table_number'] }}</a>
    <span aria-hidden="true">/</span>
    <span>Delete</span>
</nav>

<section class="page-header">
    <div>
        <h1 class="page-title">Delete Table {{ $table['table_number'] }}</h1>
        <p class="page-subtitle">
            Confirm permanent removal of this table record from the restaurant floor.
        </p>
    </div>
</section>

<section class="card delete-card">
    <div class="delete-warning-banner" role="alert">
        <span class="delete-warning-icon" aria-hidden="true">!</span>
        <div>
            <strong>Are you sure you want to delete Table {{ $table['table_number'] }}?</strong>
            <p>This permanently removes the record and cannot be undone.</p>
        </div>
    </div>

    <dl class="detail-list delete-summary">
        <div class="detail-item">
            <dt>Table Number</dt>
            <dd class="detail-strong">{{ $table['table_number'] }}</dd>
        </div>
        <div class="detail-item">
            <dt>Seating Capacity</dt>
            <dd>{{ $capacity }} {{ $capacity === 1 ? 'seat' : 'seats' }}</dd>
        </div>
        <div class="detail-item">
            <dt>Location / Section</dt>
            <dd><span class="section-tag">{{ $table['section'] }}</span></dd>
        </div>
        <div class="detail-item">
            <dt>Current Status</dt>
            <dd>
                <span class="status-badge status-badge--{{ $status }}">
                    <span class="status-dot status-dot--{{ $status }}" aria-hidden="true"></span>
                    {{ $statuses[$status] ?? ucfirst($status) }}
                </span>
            </dd>
        </div>
    </dl>

    <form method="post" action="{{ route('tables.destroy', ['id' => $id]) }}" class="delete-actions">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">Confirm Delete Table</button>
        <a href="{{ route('tables.show', ['id' => $id]) }}" class="btn btn-secondary">Cancel</a>
        <a href="{{ route('tables.index') }}" class="btn btn-ghost">Back to All Tables</a>
    </form>
</section>
@endsection
