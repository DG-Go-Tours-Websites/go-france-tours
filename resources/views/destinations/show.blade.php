@extends('layouts.app')
@section('flush_footer', '1')
@section('content')
@include('partials.fr.collection', ['item' => $destination, 'label' => $destination->name.' Tours', 'itemRoute' => 'destinations.show', 'reviewKey' => 'destination_id'])
@endsection
