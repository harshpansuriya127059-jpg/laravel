@extends('layouts.app')

@section('title', 'Edit Table ' . $table['table_number'])

@section('content')
@php($id = (int) $table['id'])
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('tables.index') }}">Tables</a>
    <span aria-hidden="true">/</span>
    <a href="{{ route('tables.show', ['id' => $id]) }}">Table {{ $table['table_number'] }}</a>
    <span aria-hidden="true">/</span>
    <span>Edit</span>
</nav>

<section class="page-header">
    <div>
        <h1 class="page-title">Edit Table {{ $table['table_number'] }}</h1>
        <p class="page-subtitle">
            Update table number, seating capacity, location/section, or availability status.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ route('tables.show', ['id' => $id]) }}" class="btn btn-secondary">View Record</a>
    </div>
</section>

<section class="card form-card">
    @include('tables.partials.form', [
        'table' => $table,
        'formAction' => route('tables.update', ['id' => $id]),
        'formMethod' => 'PUT',
        'submitLabel' => 'Update Table',
        'cancelUrl' => route('tables.show', ['id' => $id]),
        'showSaveAndNew' => false,
    ])
</section>
@endsection
