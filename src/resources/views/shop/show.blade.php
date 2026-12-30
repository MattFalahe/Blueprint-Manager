@extends('blueprint-manager::shop.frame')
@php($s = fn (string $key) => trans('blueprint-manager::shop.' . $key))

@section('shop')
<p class="shop-text">{!! nl2br(e($programme->shop_text ?: $s('intro'))) !!}</p>

@if($stock['types'] === [])
<section class="shop-panel shop-notice"><p>{{ $s('nothing') }}</p></section>
@else
<div class="shop-layout">
    <section>
        <input type="search" id="shopSearch" class="shop-input" placeholder="{{ $s('search') }}" aria-label="{{ $s('search') }}" autocomplete="off">
        <div class="shop-branches" id="shopBranches">
            <button type="button" class="active" data-branch="">{{ $s('all') }}</button>
            @foreach($stock['branches'] as $branch)
            <button type="button" data-branch="{{ $branch['id'] }}">{{ $branch['name'] }}</button>
            @endforeach
        </div>
        <div class="shop-cards" id="shopCards"></div>
        <button type="button" class="shop-button shop-quiet" id="shopMore" hidden></button>
    </section>

    <aside class="shop-panel" id="shopBasket">
        <h2>{{ $s('basket') }}</h2>
        <p class="shop-muted" id="basketEmpty">{{ $s('basket_empty') }}</p>
        <form id="basketForm" hidden>
            <ul id="basketLines"></ul>
            @if($places !== [])
            <label for="basketPlace">{{ $s('place') }}</label>
            <select id="basketPlace" class="shop-input"></select>
            @endif
            @if($character === null)
            <label for="basketName">{{ $s('name') }}</label>
            <input type="text" id="basketName" class="shop-input" minlength="3" maxlength="50" autocomplete="off" spellcheck="false" aria-describedby="basketNameHelp basketFound" required>
            <small class="shop-muted" id="basketNameHelp">{{ $s('name_help') }}</small>
            <div class="shop-found" id="basketFound" role="status"></div>
            @else
            <p class="shop-who">
                <img src="https://images.evetech.net/characters/{{ $character['id'] }}/portrait?size=64" alt="" width="32" height="32">
                <span>{{ $s('ordering_as') }} <strong>{{ $character['name'] }}</strong></span>
            </p>
            @endif
            <label for="basketNote">{{ $s('notes') }}</label>
            <textarea id="basketNote" class="shop-input" rows="2" maxlength="500"></textarea>
            <p class="shop-total"><span>{{ $s('total') }}</span> <strong id="basketTotal"></strong></p>
            <p class="shop-error" id="basketError" role="alert" hidden></p>
            <button type="submit" class="shop-button" id="basketSend">{{ $s('order') }}</button>
            <small class="shop-muted">{{ $member ? $s('after_member') : $s('after') }}</small>
        </form>
    </aside>
</div>
<a href="#shopBasket" class="shop-button shop-jump" id="shopJump" hidden></a>
@endif
@endsection

@section('script')
@if($stock['types'] !== [])
<script>
window.BlueprintShop = @json($script);
</script>
<script src="{{ asset('vendor/blueprint-manager/js/shop.js') }}?v=3"></script>
@endif
@endsection
