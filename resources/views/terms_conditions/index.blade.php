@extends('layouts.app')
@section('content')
    @include('partials.legal_texts', ['title' => trans('lang.terms_and_conditions')])
@endsection
@section('scripts')
    @include('partials.legal_texts_js', ['doc' => 'termsAndConditions', 'field' => 'terms_and_condition', 'route' => 'termsAndConditions'])
@endsection
