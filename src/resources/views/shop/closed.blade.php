@extends('blueprint-manager::shop.frame')

@section('shop')
<section class="shop-panel shop-notice">
    <h2>{{ trans('blueprint-manager::shop.closed_title') }}</h2>
    <p>{{ trans('blueprint-manager::shop.closed') }}</p>
</section>
@endsection
