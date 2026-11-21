@extends('admin.layout')

@section('title', 'Edit product')

@section('content')
    <h1 class="font-display text-2xl text-ink mb-6">Edit — {{ $product->name }}</h1>

    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
        @include('admin.products._form')
    </form>
@endsection
