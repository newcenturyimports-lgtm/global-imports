@extends('admin.layout')

@section('title', 'Add product')

@section('content')
    <h1 class="font-display text-2xl text-ink mb-6">Add product</h1>

    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
        @include('admin.products._form')
    </form>
@endsection
