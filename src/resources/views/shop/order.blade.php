@extends('blueprint-manager::shop.frame')
@php
    $s = fn (string $key, array $values = []) => trans('blueprint-manager::shop.' . $key, $values);
    $isk = fn (?float $value) => $value === null ? $s('on_request') : ($value == 0 ? $s('free') : number_format($value) . ' ISK');
    $over = ['rejected' => $s('rejected'), 'cancelled' => $s('cancelled')][$order->stage] ?? null;
@endphp

@section('shop')
<section class="shop-panel shop-order">
    <h2>{{ $s('order_title') }}</h2>
    @if($name)
    <p class="shop-thanks">{{ $s('order_for', ['name' => $name]) }}</p>
    @endif
    <p class="shop-muted">{{ $s('order_keep') }}</p>

    @if($over)
    <p class="shop-error">{{ $over }} {{ $order->response_notes }}</p>
    @else
    <ol class="shop-steps">
        @foreach($steps as $step)
        <li class="{{ $step['done'] ? 'done' : '' }}">{{ $step['text'] }}</li>
        @endforeach
    </ol>
    @if($order->stage !== 'delivered')
    <p class="shop-ours">{{ $s('contract_ours') }}</p>
    @endif
    @endif

    <p class="shop-key">
        <span>{{ $s('key') }}</span>
        <code id="orderKey">{{ $order->order_key }}</code>
        <button type="button" class="shop-button shop-quiet" id="orderCopy" data-done="{{ $s('copied') }}">{{ $s('copy') }}</button>
    </p>
    <p class="shop-muted">{{ $s('key_help') }}</p>

    <table class="shop-table">
        <thead><tr><th>{{ $s('blueprint') }}</th><th>{{ $s('price') }}</th></tr></thead>
        <tbody>
            @foreach($lines as $line)
            <tr class="{{ $line->status === 'rejected' ? 'out' : '' }}">
                <td>
                    <strong>{{ $line->quantity }} x {{ $line->blueprintType->typeName ?? '#' . $line->blueprint_type_id }}</strong>
                    <small class="shop-muted">ME {{ $line->me }}, TE {{ $line->te }}, {{ trans('blueprint-manager::shop.js.' . ($line->runs === 1 ? 'run' : 'runs'), ['count' => number_format($line->runs)]) }}</small>
                    @if($line->status === 'rejected' && !$over)
                    <small class="shop-out">{{ $s('line_rejected') }} {{ $line->response_notes }}</small>
                    @endif
                </td>
                <td>{{ $isk($line->price) }}</td>
            </tr>
            @endforeach
            @if($order->hauling_fee > 0)
            <tr><td>{{ $s('hauling') }}</td><td>{{ $isk($order->hauling_fee) }}</td></tr>
            @endif
        </tbody>
        <tfoot><tr><th>{{ $s('total') }}</th><th>{{ $isk($order->total) }}</th></tr></tfoot>
    </table>

    <p>{{ $s($order->destination_kind === 'delivery' && $order->destination_name ? 'delivery' : 'pickup') }}: <strong>{{ $order->destination_name ?? $s('hangar') }}</strong></p>
    <a href="{{ route('blueprint-manager.shop', ['slug' => $programme->shop_slug], false) }}">{{ $s('back') }}</a>
</section>
@endsection

@section('script')
<script>
document.getElementById('orderCopy').addEventListener('click', async function() {
    const key = document.getElementById('orderKey');
    try {
        await navigator.clipboard.writeText(key.textContent);
        this.textContent = this.dataset.done;
    } catch (error) {
        // No clipboard without https: select it, so it's one key press away.
        getSelection().selectAllChildren(key);
    }
});
</script>
@endsection
