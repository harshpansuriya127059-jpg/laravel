@extends('layouts.app')

@section('title', 'Add Table')

@section('content')
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="{{ route('tables.index') }}">Tables</a>
    <span aria-hidden="true">/</span>
    <span>Add Table</span>
</nav>

<section class="page-header">
    <div>
        <h1 class="page-title">Add Restaurant Table</h1>
        <p class="page-subtitle">
            Register a new table with a unique table number, positive seating capacity, section, and initial status.
        </p>
    </div>
</section>

<section class="card form-card">
    @include('tables.partials.form', [
        'table' => null,
        'formAction' => route('tables.store'),
        'formMethod' => 'POST',
        'submitLabel' => 'Create Table',
        'cancelUrl' => route('tables.index'),
        'showSaveAndNew' => true,
    ])
</section>
@endsection
