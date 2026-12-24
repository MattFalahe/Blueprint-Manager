@extends('web::layouts.grids.12')

@section('title', trans('blueprint-manager::menu.stock'))
@section('page_header', trans('blueprint-manager::menu.stock'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/blueprint-manager/css/blueprint-manager.css') }}?v=10">
@endpush

@section('full')
@php
    $t = fn ($key) => trans('blueprint-manager::stock.' . $key);
@endphp
<div class="blueprint-manager-wrapper">
<div class="container-fluid">

    <div class="card card-dark">
        <div class="card-header library-header">
            <h3 class="card-title"><i class="fas fa-boxes"></i> {{ trans('blueprint-manager::menu.stock') }}</h3>
            @if($corporations->count() > 1)
            <div class="library-switcher">
                <label for="stockCorporation">{{ trans('blueprint-manager::common.corporation') }}</label>
                <select id="stockCorporation" class="form-control form-control-sm">
                    @foreach($corporations as $corporation)
                    <option value="{{ $corporation->corporation_id }}" @selected((int) $corporation->corporation_id === (int) $defaultCorporationId)>{{ $corporation->name }}</option>
                    @endforeach
                </select>
            </div>
            @elseif($corporations->isNotEmpty())
            <span class="library-owner">{{ $corporations->first()->name }}</span>
            @endif
        </div>
        <div class="card-body">
            @if($corporations->isEmpty())
            <div class="info-banner"><i class="fas fa-info-circle"></i> {{ $t('nothing') }}</div>
            @else
            <div class="library-toolbar">
                <div class="btn-group library-modes" role="group" id="stockTabs">
                    <button type="button" class="btn active" data-tab="stock" aria-pressed="true">{{ $t('tab_stock') }}</button>
                    <button type="button" class="btn" data-tab="missing" aria-pressed="false">{{ $t('tab_missing') }}</button>
                </div>
                <select id="stockFilter" class="form-control request-filter" aria-label="{{ trans('blueprint-manager::common.status') }}">
                    <option value="">{{ $t('filter_all') }}</option>
                    <option value="short">{{ $t('filter_short') }}</option>
                    <option value="watched">{{ $t('filter_watched') }}</option>
                    <option value="none">{{ $t('filter_none') }}</option>
                </select>
                <button type="button" class="btn btn-bp-secondary" id="stockExport"><i class="fas fa-file-csv"></i> {{ $t('export') }}</button>
            </div>

            <div id="stockTab">
                <div class="info-banner" id="stockNoProgramme" style="display: none;"><i class="fas fa-info-circle"></i> {{ $t('no_programme') }}</div>
                <div class="table-responsive">
                <table id="stockTable" class="table table-striped" style="width:100%">
                    <thead><tr>
                        <th>{{ trans('blueprint-manager::common.blueprints') }}</th><th>{{ $t('class') }}</th><th>{{ $t('originals') }}</th><th>{{ $t('free') }}</th>
                        <th>{{ $t('held') }}</th><th>{{ $t('runs') }}</th><th>{{ $t('copying') }}</th><th>{{ $t('minimum') }}</th><th>{{ trans('blueprint-manager::common.status') }}</th>
                    </tr></thead>
                    <tbody></tbody>
                </table>
                </div>
            </div>
            <div id="missingTab" style="display: none;">
                <p class="text-muted">{{ $t('missing_help') }}</p>
                <div class="table-responsive">
                <table id="missingTable" class="table table-striped" style="width:100%">
                    <thead><tr><th>{{ trans('blueprint-manager::common.blueprints') }}</th><th>{{ $t('branch') }}</th><th>{{ $t('held_by') }}</th></tr></thead>
                    <tbody></tbody>
                </table>
                </div>
            </div>
            @endif
        </div>
    </div>

</div>
</div>
@endsection

@push('javascript')
<script src="{{ asset('vendor/blueprint-manager/js/blueprint-manager.js') }}?v=1"></script>
<script>
$(document).ready(function() {
    if (!$('#stockTable').length) return;

    const BP = window.BlueprintManager;
    const esc = BP.esc;
    const text = @json(trans('blueprint-manager::stock.js'));
    const url = '{{ url('blueprint-manager/stock') }}/';
    const RANK = { out: 0, low: 1, ok: 2 };
    let corporation = $('#stockCorporation').val() || '{{ $defaultCorporationId }}';
    let tab = 'stock';
    let rows = [];
    let canSet = false;
    let missingOf = null;

    const failed = xhr => BP.toast('danger', BP.reason(xhr, text.failed));
    const count = { className: 'text-right', render: (value, type) => type === 'display' ? (value ? Number(value).toLocaleString() : '<span class="text-muted">0</span>') : value };

    const stock = $('#stockTable').DataTable({
        data: [], pageLength: 50, autoWidth: false, order: [[8, 'asc'], [0, 'asc']], language: { emptyTable: text.none },
        columns: [
            { data: 'name', render: name => esc(name) },
            { data: 'class', render: name => esc(name) },
            { data: 'originals', className: 'text-right', render: (value, type, row) => type !== 'display' ? value : !value ? '<span class="text-muted">0</span>' : value + (row.me !== null ? '<div class="text-muted text-nowrap">ME ' + row.me + ', TE ' + row.te + '</div>' : '') },
            Object.assign({ data: 'free' }, count),
            Object.assign({ data: 'held' }, count),
            Object.assign({ data: 'runs' }, count),
            Object.assign({ data: 'copying' }, count),
            { data: 'minimum', className: 'text-right', render: (value, type, row) => type !== 'display' ? value : !canSet ? (value || '')
                : '<input type="number" class="form-control form-control-sm stock-minimum" min="0" max="100000" data-type="' + row.id + '" value="' + (row.own_minimum ? value : '') + '" placeholder="' + (value || '') + '" aria-label="' + esc(row.name) + '" title="' + esc(text.minimum_help) + '">' },
            { data: 'status', render: (value, type) => type === 'display' ? (value ? '<span class="stock-badge stock-state-' + value + '">' + esc(text[value]) + '</span>' : '') : (value in RANK ? RANK[value] : 3) }
        ]
    });
    const missing = $('#missingTable').DataTable({
        data: [], pageLength: 50, autoWidth: false, order: [[0, 'asc']], language: { emptyTable: text.none_missing },
        columns: [
            { data: 'name', render: name => esc(name) },
            { data: 'path', render: path => esc(path) },
            { data: 'held_by', render: names => names.map(esc).join(', ') }
        ]
    });

    function filtered() {
        const wanted = $('#stockFilter').val();
        return rows.filter(row => wanted === '' ? true
            : wanted === 'short' ? row.status === 'low' || row.status === 'out'
            : wanted === 'watched' ? row.minimum > 0
            : row.originals > 0 && !row.free);
    }

    function draw(keepPage) {
        const page = stock.page();
        stock.clear().rows.add(filtered()).draw();
        if (keepPage) stock.page(Math.min(page, Math.max(0, stock.page.info().pages - 1))).draw('page');
    }

    function take(response, keepPage) {
        rows = response.rows;
        canSet = response.can_set;
        $('#stockNoProgramme').toggle(!response.programme);
        draw(keepPage);
    }

    function load() {
        const asked = corporation;
        BP.send('GET', url + asked + '/data').done(response => { if (asked === corporation) take(response); }).fail(failed);
        if (tab === 'missing') loadMissing();
    }

    function loadMissing() {
        const asked = corporation;
        if (missingOf === asked) return;
        BP.send('GET', url + asked + '/missing').done(function(response) {
            if (asked !== corporation) return;
            missingOf = asked;
            missing.clear().rows.add(response.rows).draw();
        }).fail(failed);
    }

    $('#stockTable').on('change', '.stock-minimum', function() {
        const value = $(this).val();
        BP.send('PUT', url + corporation + '/minimum', { type_id: Number($(this).data('type')), minimum: value === '' ? null : Number(value) })
            .done(function(response) { take(response, true); BP.toast('success', text.saved); })
            .fail(failed);
    });

    $('#stockTabs').on('click', 'button', function() {
        tab = $(this).data('tab');
        $('#stockTabs button').each(function() {
            $(this).toggleClass('active', $(this).data('tab') === tab).attr('aria-pressed', $(this).data('tab') === tab);
        });
        $('#stockTab, #stockFilter').toggle(tab === 'stock');
        $('#missingTab').toggle(tab === 'missing');
        if (tab === 'missing') loadMissing();
    });
    $('#stockFilter').on('change', () => draw());
    $('#stockCorporation').on('change', function() {
        corporation = $(this).val();
        load();
    });

    // What the table shows now, search and filter included.
    $('#stockExport').on('click', function() {
        const table = tab === 'stock' ? stock : missing;
        const fields = tab === 'stock'
            ? ['name', 'class', 'originals', 'me', 'te', 'free', 'held', 'runs', 'copying', 'minimum', 'status']
            : ['name', 'path', 'held_by'];
        // A leading =, +, - or @ would run as a formula in Excel.
        const cell = value => {
            const plain = String(Array.isArray(value) ? value.join(', ') : value === null || value === undefined ? '' : value);
            return '"' + (/^[=+@-]/.test(plain) ? "'" : '') + plain.replace(/"/g, '""') + '"';
        };
        const lines = [fields.map(field => cell(text.columns[field])).join(',')]
            .concat(table.rows({ search: 'applied', order: 'applied' }).data().toArray().map(row => fields.map(field => cell(row[field])).join(',')));
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(['\ufeff' + lines.join('\r\n')], { type: 'text/csv' }));
        link.download = (tab === 'stock' ? 'blueprint-stock-' : 'missing-originals-') + corporation + '.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    });

    if (new URLSearchParams(window.location.search).get('show') === 'short') $('#stockFilter').val('short');
    load();
});
</script>
@endpush
