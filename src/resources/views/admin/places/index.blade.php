@extends('admin.layout')
@section('title', ($trash ? 'Thùng rác' : 'Dịch vụ').' | StartMaps')
@section('admin-title', $trash ? 'Thùng rác' : 'Dịch vụ')
@section('hide-admin-heading', '1')
@section('admin-content')
@unless($trash)
    @include('admin.categories.list', ['serviceCategories' => $categories, 'listRoute' => 'admin.places.index', 'queryField' => 'q'])
@endunless
@if($trash)
@include('admin.places.list', ['listRoute' => 'admin.places.index', 'queryField' => 'q'])
@endif
@endsection
