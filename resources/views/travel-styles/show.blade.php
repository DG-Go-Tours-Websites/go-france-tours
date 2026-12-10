@extends('layouts.app')
@section('flush_footer', '1')
@section('content')
@include('partials.fr.collection', ['item' => $style, 'label' => $style->name, 'itemRoute' => 'travel-styles.show', 'reviewKey' => 'travel_style_id'])
@endsection
