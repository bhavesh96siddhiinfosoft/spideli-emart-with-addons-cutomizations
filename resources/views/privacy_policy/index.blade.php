@extends('layouts.app')
@section('content')
    @include('partials.legal_texts', ['title' => trans('lang.privacy_policy')])
@endsection
@section('scripts')
    @include('partials.legal_texts_js', ['doc' => 'privacyPolicy', 'field' => 'privacy_policy', 'route' => 'privacyPolicy'])
@endsection
