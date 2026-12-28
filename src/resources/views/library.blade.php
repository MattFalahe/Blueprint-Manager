@extends('web::layouts.grids.12')

@section('title', trans('blueprint-manager::common.blueprint_library'))
@section('page_header', trans('blueprint-manager::common.blueprint_library'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/blueprint-manager/css/blueprint-manager.css') }}?v=13">
@endpush

@section('full')
@php
    $canRequest = $corporations->isNotEmpty() && auth()->user()->can('blueprint-manager.request');
@endphp
<div class="blueprint-manager-wrapper">

<div class="container-fluid">
    <div class="row">
        <div class="{{ $canRequest ? 'col-xl-9' : 'col-12' }}">

            <div class="card card-dark">
                <div class="card-header library-header">
                    <h3 class="card-title">
                        <i class="fas fa-book"></i>
                        {{ trans('blueprint-manager::common.blueprint_library') }}
                    </h3>
                    @if($corporations->count() > 1)
                    <div class="library-switcher">
                        <label for="librarySwitcher">{{ trans('blueprint-manager::common.library_of') }}</label>
                        <select id="librarySwitcher" class="form-control form-control-sm">
                            @foreach($corporations as $corp)
                            <option value="{{ $corp->corporation_id }}" @if((int) $corp->corporation_id === $defaultCorporationId) selected @endif>{{ $corp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @elseif($corporations->count() === 1)
                    <span class="library-owner">{{ $corporations->first()->name }}</span>
                    @endif
                </div>
                <div class="card-body">

                    @if($corporations->isEmpty())
                    <div class="empty-state">
                        <i class="fas fa-book-open"></i>
                        <p>{{ trans('blueprint-manager::common.library_none_visible') }}</p>
                    </div>
                    @else

                    @can('blueprint-manager.settings')
                    <div class="info-banner" id="libraryDivisionsHint" style="display: none;">
                        <i class="fas fa-info-circle"></i>
                        {{ trans('blueprint-manager::common.library_divisions_hint') }}
                        <a href="{{ route('blueprint-manager.settings') }}">{{ trans('blueprint-manager::common.library_open_settings') }}</a>
                    </div>
                    @endcan

                    <div class="library-toolbar">
                        <div class="library-search">
                            <i class="fas fa-search" aria-hidden="true"></i>
                            <input type="text" id="librarySearch" class="form-control" autocomplete="off"
                                   placeholder="{{ trans('blueprint-manager::common.library_search') }}"
                                   aria-label="{{ trans('blueprint-manager::common.library_search') }}">
                        </div>
                        <div class="btn-group library-modes" role="group">
                            <button type="button" class="btn" data-mode="shelves">
                                <i class="fas fa-box"></i> {{ trans('blueprint-manager::common.library_shelves') }}
                            </button>
                            <button type="button" class="btn" data-mode="tree">
                                <i class="fas fa-sitemap"></i> {{ trans('blueprint-manager::common.library_tree') }}
                            </button>
                        </div>
                    </div>

                    <nav id="libraryTrail" class="library-trail" aria-label="{{ trans('blueprint-manager::common.blueprint_library') }}"></nav>
                    <div id="libraryTiles" class="library-tiles"></div>

                    <div id="libraryMessage" class="empty-state">
                        <i class="fas fa-spinner fa-spin"></i>
                        <p>{{ trans('blueprint-manager::common.loading') }}</p>
                    </div>

                    @can('blueprint-manager.request')
                    <div class="info-banner" id="libraryClosed" style="display: none;">
                        <i class="fas fa-pause-circle"></i> {{ trans('blueprint-manager::basket.closed') }}
                    </div>
                    @endcan

                    <div id="libraryTableHolder" class="table-responsive" style="display: none;">
                        <table id="libraryTable" class="table table-striped table-hover" style="width:100%">
                            <thead>
                                <tr>
                                    <th>{{ trans('blueprint-manager::common.blueprint') }}</th>
                                    <th>{{ trans('blueprint-manager::common.shelf') }}</th>
                                    <th>{{ trans('blueprint-manager::common.me') }}</th>
                                    <th>{{ trans('blueprint-manager::common.te') }}</th>
                                    <th>{{ trans('blueprint-manager::common.runs') }}</th>
                                    <th>{{ trans('blueprint-manager::common.stock') }}</th>
                                    <th title="{{ trans('blueprint-manager::common.est_price_help') }}">{{ trans('blueprint-manager::common.est_price') }}</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    @endif

                </div>
            </div>

        </div>

        @if($canRequest)
        <div class="col-xl-3">
            <div class="card card-dark basket" id="basket">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-shopping-basket"></i> {{ trans('blueprint-manager::basket.title') }}</h3>
                    <span class="basket-time" id="basketTime"></span>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-0" id="basketEmpty">{{ trans('blueprint-manager::basket.empty') }}</p>
                    <div id="basketFull" style="display: none;">
                        <ul class="basket-lines" id="basketLines"></ul>
                        <div class="form-group" id="basketDestinationGroup">
                            <label for="basketDestination">{{ trans('blueprint-manager::basket.destination') }}</label>
                            <select id="basketDestination" class="form-control form-control-sm"></select>
                        </div>
                        <div class="form-group">
                            <label for="basketNotes">{{ trans('blueprint-manager::basket.notes') }}</label>
                            <textarea id="basketNotes" class="form-control form-control-sm" rows="2" maxlength="1000"></textarea>
                        </div>
                        <p class="library-wait" id="basketWait"></p>
                        <div class="basket-total"><span>{{ trans('blueprint-manager::basket.total') }}</span><strong id="basketTotal"></strong></div>
                        <button type="button" class="btn btn-bp-primary btn-block" id="basketSend">
                            <i class="fas fa-paper-plane"></i> {{ trans('blueprint-manager::basket.send') }}
                        </button>
                        <button type="button" class="btn btn-link btn-sm btn-block" id="basketClear">{{ trans('blueprint-manager::basket.clear') }}</button>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

</div>

@if($canRequest)
<div class="modal fade blueprint-manager-wrapper" id="buildModal" tabindex="-1" role="dialog" aria-labelledby="buildTitle">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <form class="modal-content" id="buildForm" novalidate>
            <div class="modal-header">
                <h5 class="modal-title" id="buildTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('blueprint-manager::common.close') }}"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="build-asks">
                    <label>{{ trans('blueprint-manager::basket.build.units') }} <input type="number" id="buildUnits" class="form-control form-control-sm" min="1" max="10000" value="1" required></label>
                    <label>{{ trans('blueprint-manager::basket.build.me') }} <input type="number" id="buildMe" class="form-control form-control-sm" min="0" max="10" required></label>
                    <label>{{ trans('blueprint-manager::basket.build.parts_me') }} <input type="number" id="buildPartsMe" class="form-control form-control-sm" min="0" max="10" value="10" required></label>
                </div>
                <p class="text-muted">{{ trans('blueprint-manager::basket.build.help') }}</p>
                <div class="table-responsive"><table class="table build-lines"><tbody id="buildLines"></tbody></table></div>
                <p class="library-wait" id="buildWait"></p>
                <p class="text-muted mb-0" id="buildReacted"></p>
            </div>
            <div class="modal-footer">
                <span class="build-total" id="buildTotal"></span>
                <button type="button" class="btn btn-bp-secondary" data-dismiss="modal">{{ trans('blueprint-manager::basket.build.close') }}</button>
                <button type="submit" class="btn btn-bp-primary" id="buildAdd" disabled><i class="fas fa-plus"></i> <span></span></button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('javascript')
@if($corporations->isNotEmpty())
@php
    $libraryText = collect([
        'all', 'unsorted', 'other', 'types', 'types_one', 'available', 'none_free', 'in_job', 'originals', 'originals_one',
        'original', 'runs', 'runs_one', 'copying', 'researching', 'ready', 'left', 'job_copying', 'job_me', 'job_te',
        'empty', 'empty_search', 'failed', 'mine', 'baskets', 'pending',
    ])->mapWithKeys(fn ($key) => [$key => trans('blueprint-manager::common.library_js.' . $key)]);
@endphp
<script src="{{ asset('vendor/blueprint-manager/js/blueprint-manager.js') }}?v=3"></script>
<script>
$(document).ready(function() {
    const text = @json($libraryText);
    const dataUrl = '{{ route('blueprint-manager.library.data', ['corporation_id' => '__CORP__']) }}';
    const available = @json($corporations->pluck('corporation_id'));
    const basketText = @json(trans('blueprint-manager::basket.js'));
    const basketUrl = '{{ route('blueprint-manager.basket', ['corporationId' => '__CORP__']) }}';
    const canRequest = @json(auth()->user()->can('blueprint-manager.request'));
    const BP = window.BlueprintManager;
    const UNSORTED = 'unsorted';
    const UNPLACED = 0;

    let library = null;
    let latestRequest = 0;
    // Where the page is: a shelf (its position, or UNSORTED) or a branch of
    // the tree. Null is the top of either.
    let mode = 'shelves';
    let shelf = null;
    let branch = null;

    const escapeHtml = BP.esc;
    const say = (key, values) => BP.fill(text[key], values);

    function sayCount(key, count) {
        return say(count === 1 ? key + '_one' : key, { count: count });
    }

    // Private windows can refuse storage; the page then just forgets.
    function remember(key, value) {
        try { localStorage.setItem('blueprint-manager.' + key, value); } catch (e) {}
    }

    function recall(key) {
        try { return localStorage.getItem('blueprint-manager.' + key); } catch (e) { return null; }
    }

    const table = $('#libraryTable').DataTable({
        data: [],
        dom: 'rt<"d-flex justify-content-between align-items-center flex-wrap"lip>',
        order: [[0, 'asc']],
        pageLength: 25,
        deferRender: true,
        responsive: false,
        autoWidth: false,
        columns: [
            { data: 'name', render: (name, type, row) => type === 'display' ? nameCell(row) : name },
            { data: 'shelves', render: (shelves, type) => type === 'display' ? shelves.map(name => '<span class="category-badge">' + escapeHtml(name) + '</span>').join(' ') : shelves.join(', ') },
            { data: 'me', render: levelCell },
            { data: 'te', render: levelCell },
            { data: 'runs', render: (runs, type) => type === 'display' ? runsCell(runs) : (runs.length ? runs[runs.length - 1] : -1) },
            { data: 'free', render: (free, type, row) => type === 'display' ? stockCell(row) : free },
            { data: 'prices', render: (prices, type, row) => type === 'display' ? priceCell(row) : (prices.length ? prices[0] : Infinity) }
        ]
    });

    function nameCell(row) {
        const art = row.copies ? 'bpc' : 'bp';
        return '<button type="button" class="library-expand" aria-expanded="false" aria-label="' + escapeHtml(row.name) + '"><i class="fas fa-chevron-right"></i></button>'
            + '<img class="library-icon" src="https://images.evetech.net/types/' + row.id + '/' + art + '?size=32" alt="" loading="lazy" onerror="this.style.visibility=\'hidden\'">'
            + escapeHtml(row.name);
    }

    function levelCell(levels, type) {
        if (type !== 'display') return levels[1];
        return levels[0] === levels[1] ? levels[0] : levels[0] + '-' + levels[1];
    }

    function runsCell(runs) {
        if (!runs.length) return '<span class="text-muted">-</span>';
        return runs.length > 3 ? runs[0] + '-' + runs[runs.length - 1] : runs.join(', ');
    }

    function priceCell(row) {
        if (!row.prices.length) return priceOf(null);
        const [low, high] = [row.prices[0], row.prices[row.prices.length - 1]];
        if (high === 0) return priceOf(0);
        const range = low === high ? BP.shortIsk(low) : BP.shortIsk(low) + ' - ' + BP.shortIsk(high);
        return '<span class="text-nowrap" title="' + escapeHtml(low === high ? BP.isk(low) : BP.isk(low) + ' - ' + BP.isk(high)) + '">'
            + escapeHtml(row.copies ? range : BP.fill(basketText.from, { price: range })) + '</span>';
    }

    function badge(kind, line, title) {
        return '<span class="stock-badge stock-' + kind + '"' + (title ? ' title="' + escapeHtml(title) + '"' : '') + '>' + escapeHtml(line) + '</span>';
    }

    function stockCell(row) {
        const badges = [row.free ? badge('free', say('available', { count: row.free })) : badge('none', text.none_free)];
        badges.push(...heldBadges(row));
        if (row.busy) badges.push(badge('busy', say('in_job', { count: row.busy })));
        if (row.originals) badges.push(badge('original', sayCount('originals', row.originals)));
        if (!row.free && row.order && taking()) badges.push(badge('copying', basketText.can_make, basketText.can_make_help));

        const copying = row.jobs.find(job => job.kind === 'copying');
        const research = row.jobs.find(job => job.kind !== 'copying');
        if (copying) badges.push(badge('copying', say('copying', { time: timeLeft(copying.end) }), localTime(copying.end)));
        if (research) badges.push(badge('research', text.researching, localTime(research.end)));

        return badges.join(' ');
    }

    function heldBadges(row) {
        const badges = [];
        if (row.mine) badges.push(badge('mine', say('mine', { count: row.mine })));
        if (row.baskets) badges.push(badge('held', say('baskets', { count: row.baskets })));
        if (row.pending) badges.push(badge('held', say('pending', { count: row.pending })));
        return badges;
    }

    function timeLeft(end) {
        const minutes = Math.floor((end * 1000 - Date.now()) / 60000);
        return minutes <= 0 ? text.ready : BP.howLong(minutes * 60);
    }

    function localTime(seconds) {
        return new Date(seconds * 1000).toLocaleString();
    }

    // The line under a type: one row per variant, then its running jobs.
    function variantRows(row) {
        let html = '<table class="library-variants"><tbody>';
        row.variants.forEach(function(variant) {
            const stock = [];
            if (variant.free) stock.push(variant.original ? badge('original', sayCount('originals', variant.free)) : badge('free', say('available', { count: variant.free })));
            stock.push(...heldBadges(variant));
            if (variant.busy) stock.push(badge('busy', say('in_job', { count: variant.busy })));

            html += '<tr>'
                + '<td>ME ' + variant.me + '</td>'
                + '<td>TE ' + variant.te + '</td>'
                + '<td>' + escapeHtml(variant.original ? text.original : sayCount('runs', variant.runs)) + '</td>'
                + '<td>' + stock.join(' ') + '</td>'
                + '<td class="text-muted">' + variant.containers.map(escapeHtml).join(', ') + '</td>'
                + '<td>' + (variant.original ? '' : priceOf(variant.price)) + '</td>'
                + (taking() ? '<td>' + takeForm(row, variant) + '</td>' : '')
                + '</tr>';
        });
        html += '</tbody></table>';
        if (taking() && row.order) html += orderForm(row);
        if (taking() && row.parts) html += '<div class="library-build"><button type="button" class="btn btn-sm btn-bp-secondary build-open" data-type="' + row.id + '"><i class="fas fa-sitemap"></i> ' + escapeHtml(basketText.build) + '</button></div>';

        row.jobs.forEach(function(job) {
            const done = Math.min(100, Math.max(0, Math.round((Date.now() / 1000 - job.start) / Math.max(1, job.end - job.start) * 100)));
            const line = job.kind === 'copying'
                ? say('job_copying', { copies: job.copies, runs: sayCount('runs', job.runs) })
                : say('job_' + job.kind, { from: job.from === null ? '?' : job.from, to: job.to === null ? '?' : job.to });
            html += '<div class="library-job"><span>' + escapeHtml(line) + '</span>'
                + '<div class="progress"><div class="progress-bar" style="width: ' + done + '%"></div></div>'
                + '<span class="text-muted" title="' + escapeHtml(localTime(job.end)) + '">'
                + escapeHtml(job.end * 1000 <= Date.now() ? text.ready : say('left', { time: timeLeft(job.end) })) + '</span></div>';
        });

        return html;
    }

    // Requests can be off for this user, or for the library.
    function taking() {
        return canRequest && (!library.programme || library.programme.open);
    }

    function priceOf(price) {
        if (price === null || price === undefined) return '<span class="text-muted">' + escapeHtml(basketText.on_request) + '</span>';
        return price === 0 ? '<span class="price-free">' + escapeHtml(basketText.free) + '</span>' : escapeHtml(BP.isk(price));
    }

    function takeForm(row, variant) {
        if (variant.original || !variant.free) return '';
        return '<form class="library-add" data-kind="take" data-type="' + row.id + '" data-me="' + variant.me + '" data-te="' + variant.te + '" data-runs="' + variant.runs + '">'
            + '<input type="number" class="form-control form-control-sm" name="quantity" value="1" min="1" max="' + variant.free + '" required aria-label="' + escapeHtml(basketText.copies) + '">'
            + '<button type="submit" class="btn btn-sm btn-bp-primary"><i class="fas fa-plus"></i> ' + escapeHtml(basketText.add) + '</button></form>';
    }

    function orderForm(row) {
        const order = row.order;
        return '<form class="library-add library-order" data-kind="order" data-type="' + row.id + '">'
            + '<strong>' + escapeHtml(basketText.order_title) + '</strong>'
            + '<span class="text-muted">' + escapeHtml(BP.fill(basketText.order_levels, { me: order.me, te: order.te })) + '</span>'
            + '<label>' + escapeHtml(basketText.copies) + ' <input type="number" class="form-control form-control-sm" name="quantity" value="1" min="1" max="1000" required></label>'
            + '<label>' + escapeHtml(basketText.runs_each) + ' <input type="number" class="form-control form-control-sm" name="runs" value="1" min="1"' + (order.max ? ' max="' + order.max + '"' : '') + ' required></label>'
            + (order.max ? '<span class="text-muted">' + escapeHtml(BP.fill(basketText.most_runs, { max: order.max })) + '</span>' : '')
            + '<span class="library-estimate">' + estimate(order, 1, 1) + '</span>'
            + '<button type="submit" class="btn btn-sm btn-bp-secondary"><i class="fas fa-copy"></i> ' + escapeHtml(basketText.order) + '</button>'
            + '<span class="library-wait">' + orderWait(order, 1, 1) + '</span></form>';
    }

    // A new copy takes longer than one from the shelf, and members should know before they ask.
    function waitNote(seconds, known, unknown) {
        return '<i class="fas fa-hourglass-half"></i> ' + escapeHtml(seconds ? BP.fill(known, { time: BP.howLong(seconds) }) : unknown);
    }

    function orderWait(order, copies, runs) {
        return waitNote((order.copying || 0) * copies * runs, basketText.order_wait, basketText.order_wait_unknown);
    }

    // Only a preview. The basket shows the price the server worked out.
    function estimated(order, copies, runs) {
        if (library.free) return 0;
        if (order.percent === null) return null;
        const step = Math.max(1, library.programme.step);
        const one = (order.per_copy + runs * order.per_run) * order.percent / 100;
        return one > 0 ? copies * Math.max(1, Math.round(one / step)) * step : 0;
    }

    function estimate(order, copies, runs) {
        return priceOf(estimated(order, copies, runs));
    }

    $('#libraryTable tbody').on('input', '.library-order input', function() {
        const form = $(this).closest('form');
        const type = library.types.find(type => type.id === form.data('type'));
        const copies = Number(form.find('[name=quantity]').val());
        const runs = Number(form.find('[name=runs]').val());
        form.find('.library-estimate').html(estimate(type.order, copies, runs));
        form.find('.library-wait').html(orderWait(type.order, copies, runs));
    });

    $('#libraryTable tbody').on('submit', '.library-add', function(event) {
        event.preventDefault();
        const form = $(this);
        const asked = { type_id: form.data('type'), quantity: Number(form.find('[name=quantity]').val()) };
        if (form.data('kind') === 'take') {
            Object.assign(asked, { me: form.data('me'), te: form.data('te'), runs: form.data('runs') });
        } else {
            asked.runs = Number(form.find('[name=runs]').val());
        }
        changeBasket('POST', '/' + form.data('kind'), asked, basketText.added, form.find('button'));
    });

    $('#libraryTable tbody').on('click', 'tr', function(event) {
        if ($(event.target).closest('.library-detail').length) return;
        const row = table.row(this);
        if (!row.data()) return;

        const open = !row.child.isShown();
        if (open) {
            row.child(variantRows(row.data()), 'library-detail').show();
        } else {
            row.child.hide();
        }
        $(this).toggleClass('library-open', open).find('.library-expand').attr('aria-expanded', open);
    });

    function lineage(id) {
        const path = [];
        while (id !== null && library.branches[id]) {
            path.unshift(id);
            id = library.branches[id].parent;
        }
        return path;
    }

    function shelfName(position) {
        return position === UNSORTED || position === null ? text.unsorted : library.shelves[position];
    }

    function shelfOf(variant) {
        return variant.shelf === null ? UNSORTED : variant.shelf;
    }

    // One table row out of the variants that belong where the page is.
    function toRow(type, variants) {
        const copies = variants.filter(variant => !variant.original);
        const sum = (list, field) => list.reduce((total, variant) => total + (variant[field] || 0), 0);
        // Nothing on the shelves, only an original to copy: its levels then.
        const levels = field => variants.length ? variants.map(v => v[field]) : [type.order[field]];
        const range = field => [Math.min(...levels(field)), Math.max(...levels(field))];
        // With no copy to price, what a new one with a single run would cost.
        const prices = copies.length ? copies.map(variant => variant.price) : (type.order ? [estimated(type.order, 1, 1)] : []);

        return {
            id: type.id,
            name: type.name,
            jobs: type.jobs,
            variants: variants,
            order: type.order,
            parts: type.parts,
            prices: prices.includes(null) ? [] : prices.sort((a, b) => a - b),
            low: type.low,
            mine: sum(copies, 'mine'),
            baskets: sum(copies, 'baskets'),
            pending: sum(copies, 'pending'),
            shelves: [...new Set(variants.map(variant => shelfName(variant.shelf)))],
            me: range('me'),
            te: range('te'),
            runs: [...new Set(copies.map(variant => variant.runs))].sort((a, b) => a - b),
            copies: copies.length,
            free: sum(copies, 'free'),
            busy: sum(variants, 'busy'),
            originals: sum(variants.filter(variant => variant.original), 'free')
        };
    }

    function currentRows(term) {
        const words = term.toLowerCase().split(/\s+/).filter(Boolean);
        const rows = [];

        library.types.forEach(function(type) {
            let variants = type.variants;

            if (words.length) {
                const name = type.name.toLowerCase();
                if (!words.every(word => name.includes(word))) return;
            } else if (mode === 'shelves' && shelf !== null) {
                variants = variants.filter(variant => shelfOf(variant) === shelf);
            } else if (mode === 'tree' && branch !== null) {
                if (branch === UNPLACED ? type.branch !== UNPLACED : !lineage(type.branch).includes(branch)) return;
            }

            if (variants.length || (type.order && !type.variants.length && !(mode === 'shelves' && shelf !== null && !words.length))) rows.push(toRow(type, variants));
        });

        return rows;
    }

    function tiles() {
        const found = new Map();
        const count = function(key, name, free, low) {
            const tile = found.get(key) || { key: key, name: name, types: 0, free: 0, low: false };
            tile.types++;
            tile.low = tile.low || low;
            tile.free += free;
            found.set(key, tile);
        };
        const freeCopies = variants => variants.reduce((total, v) => total + (v.original ? 0 : v.free), 0);

        library.types.forEach(function(type) {
            if (mode === 'shelves') {
                if (shelf !== null) return;
                new Set(type.variants.map(shelfOf)).forEach(position =>
                    count(position, shelfName(position), freeCopies(type.variants.filter(v => shelfOf(v) === position)), type.low));
                return;
            }

            const path = lineage(type.branch);
            if (branch === null) {
                const top = path.length ? path[0] : UNPLACED;
                count(top, top === UNPLACED ? text.other : library.branches[top].name, freeCopies(type.variants), type.low);
            } else {
                const at = path.indexOf(branch);
                if (at !== -1 && at < path.length - 1) {
                    count(path[at + 1], library.branches[path[at + 1]].name, freeCopies(type.variants), type.low);
                }
            }
        });

        // Whatever has no place of its own goes last.
        const last = tile => tile.key === UNSORTED || (mode === 'tree' && tile.key === UNPLACED) ? 1 : 0;
        return [...found.values()].sort((a, b) => last(a) - last(b) || a.name.localeCompare(b.name, undefined, { numeric: true }));
    }

    function trail() {
        const steps = [{ key: '', name: text.all }];
        if (mode === 'shelves' && shelf !== null) steps.push({ key: shelf, name: shelfName(shelf) });
        if (mode === 'tree' && branch === UNPLACED) steps.push({ key: UNPLACED, name: text.other });
        if (mode === 'tree' && branch) lineage(branch).forEach(id => steps.push({ key: id, name: library.branches[id].name }));
        return steps;
    }

    function show() {
        const term = $('#librarySearch').val().trim();
        const rows = currentRows(term);
        const steps = trail();

        $('.library-modes .btn').each(function() {
            $(this).toggleClass('active', $(this).data('mode') === mode).attr('aria-pressed', $(this).data('mode') === mode);
        });

        // A search looks through the whole library, wherever the page is.
        $('#libraryTrail').toggle(!term && steps.length > 1).html(steps.map((step, i) => i === steps.length - 1
            ? '<span aria-current="page">' + escapeHtml(step.name) + '</span>'
            : '<button type="button" data-key="' + step.key + '">' + escapeHtml(step.name) + '</button>').join('<i class="fas fa-angle-right"></i>'));

        $('#libraryTiles').toggle(!term).html(term ? '' : tiles().map(tile =>
            '<button type="button" class="library-tile' + (tile.low ? ' library-tile-low' : '') + '" data-key="' + tile.key + '"' + (tile.low ? ' title="' + escapeHtml(basketText.low) + '"' : '') + '>'
            + '<strong>' + escapeHtml(tile.name) + '</strong>'
            + '<span>' + escapeHtml(sayCount('types', tile.types)) + '</span>'
            + '<span>' + escapeHtml(tile.free ? say('available', { count: tile.free }) : text.none_free) + '</span>'
            + '</button>').join(''));

        $('#libraryTableHolder').toggle(rows.length > 0);
        message(rows.length ? null : 'fa-book-open', term ? text.empty_search : text.empty);
        table.clear().rows.add(rows).draw();
    }

    function message(icon, line) {
        $('#libraryMessage').toggle(icon !== null);
        if (icon !== null) $('#libraryMessage').html('<i class="fas ' + icon + '"></i><p>' + escapeHtml(line) + '</p>');
    }

    function goTo(key) {
        if (mode === 'shelves') {
            shelf = key === '' ? null : (key === UNSORTED ? UNSORTED : Number(key));
        } else {
            branch = key === '' ? null : Number(key);
        }
        show();
    }

    $('#libraryTiles').on('click', '.library-tile', function() { goTo($(this).attr('data-key')); });
    $('#libraryTrail').on('click', 'button', function() { goTo($(this).attr('data-key')); });
    $('#librarySearch').on('input', function() { if (library) show(); });

    $('.library-modes .btn').on('click', function() {
        mode = $(this).data('mode');
        shelf = null;
        branch = null;
        $('#librarySearch').val('');
        remember('library-mode', mode);
        if (library) show();
    });

    $('#librarySwitcher').on('change', function() {
        remember('library', $(this).val());
        load($(this).val());
    });

    let corporation = null;
    let basket = { lines: [] };

    function changeBasket(method, path, data, done, button) {
        const asked = corporation;
        if (button) button.prop('disabled', true);
        return BP.send(method, basketUrl.replace('__CORP__', asked) + path, data)
            .done(function(response) {
                if (asked !== corporation) return;
                if (done) BP.toast('success', done);
                if (path === '/send') return;
                showBasket(response);
                refresh();
            })
            .fail(xhr => BP.toast('danger', BP.reason(xhr, basketText.failed)))
            .always(() => button && button.prop('disabled', false));
    }

    function showBasket(response) {
        basket = response;
        $('#basketEmpty').toggle(!basket.lines.length);
        $('#basketFull').toggle(basket.lines.length > 0);

        $('#basketLines').html(basket.lines.map(function(line) {
            const short = line.held !== null && line.held < line.quantity;
            return '<li data-line="' + line.id + '"' + (short ? ' class="basket-short"' : '') + '>'
                + '<div class="basket-name">' + escapeHtml(line.name) + '</div>'
                + '<div class="text-muted">ME ' + line.me + ', TE ' + line.te + ', ' + escapeHtml(sayCount('runs', line.runs)) + (line.source === 'order' ? ' <span class="stock-badge stock-copying">' + escapeHtml(basketText.to_copy) + '</span>' : '') + '</div>'
                + (short ? '<div class="basket-warning"><i class="fas fa-exclamation-triangle"></i> ' + escapeHtml(BP.fill(line.could_hold >= line.quantity ? basketText.ran_out : basketText.gone, { count: line.could_hold })) + '</div>' : '')
                + '<div class="basket-amount"><input type="number" class="form-control form-control-sm" min="1" max="1000" value="' + line.quantity + '" aria-label="' + escapeHtml(basketText.copies) + '">'
                + '<span>' + priceOf(line.price) + '</span>'
                + '<button type="button" class="btn btn-sm btn-link basket-remove" title="' + escapeHtml(basketText.remove) + '" aria-label="' + escapeHtml(basketText.remove) + '"><i class="fas fa-times"></i></button></div>'
                + '</li>';
        }).join(''));

        showWait('#basketWait', basket.lines);

        const chosen = $('#basketDestination').val();
        $('#basketDestinationGroup').toggle(basket.destinations.length > 0);
        const pickup = basket.destinations.some(place => place.kind === 'pickup');
        $('#basketDestination').html((pickup ? '' : '<option value="">' + escapeHtml(basketText.pick_up) + '</option>') + basket.destinations.map(place =>
            '<option value="' + place.id + '">' + escapeHtml(BP.fill(basketText['at_' + place.kind], { place: place.name, fee: place.fee ? BP.isk(place.fee) : basketText.free })) + '</option>').join(''));
        if (basket.destinations.some(place => String(place.id) === chosen)) $('#basketDestination').val(chosen);
        total();
        tick();
    }

    function showWait(where, lines) {
        const seconds = BP.longestCopying(lines);
        $(where).toggle(seconds !== null).html(seconds === null ? '' : waitNote(seconds, basketText.wait, basketText.wait_unknown));
    }

    function total() {
        const place = basket.destinations.find(place => String(place.id) === $('#basketDestination').val());
        $('#basketTotal').html(priceOf(basket.total === null ? null : basket.total + (place ? place.fee : 0)));
    }

    let expired = false;
    function tick() {
        if (!basket.expires) {
            $('#basketTime').text('');
            return;
        }
        const seconds = Math.floor(basket.expires - Date.now() / 1000);
        if (seconds > 0) {
            expired = false;
            $('#basketTime').text(BP.fill(basketText.held_for, { time: Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0') })).toggleClass('basket-hurry', seconds < 300);
        } else if (!expired) {
            expired = true;
            loadBasket();
            refresh();
        }
    }
    setInterval(tick, 1000);

    function loadBasket() {
        const asked = corporation;
        return BP.send('GET', basketUrl.replace('__CORP__', asked)).done(response => { if (asked === corporation) showBasket(response); });
    }

    $('#basketDestination').on('change', total);
    $('#basketLines').on('change', 'input', function() {
        const amount = Math.max(1, Number($(this).val()) || 1);
        changeBasket('PUT', '/lines/' + $(this).closest('li').data('line'), { quantity: amount });
    });
    $('#basketLines').on('click', '.basket-remove', function() {
        changeBasket('PUT', '/lines/' + $(this).closest('li').data('line'), { quantity: 0 });
    });
    $('#basketClear').on('click', () => changeBasket('DELETE', ''));
    $('#basketSend').on('click', function() {
        changeBasket('POST', '/send', { destination_id: Number($('#basketDestination').val()) || null, notes: $('#basketNotes').val().trim() || null }, basketText.sent, $(this))
            .done(function() {
                $('#basketNotes').val('');
                loadBasket();
                refresh();
            })
            .fail(() => loadBasket());
    });

    // Everything it takes to build something. The server works the list out
    // again whenever a number or a tick changes.
    let build = null;

    $('#libraryTable tbody').on('click', '.build-open', function() {
        const type = library.types.find(type => type.id === $(this).data('type'));
        build = { type: type.id, skip: new Set(), copies: [], asked: 0 };
        $('#buildTitle').text(BP.fill(basketText.build_title, { name: type.name }));
        $('#buildUnits').val(1);
        $('#buildMe').val('');
        $('#buildPartsMe').val(10);
        $('#buildLines').empty();
        $('#buildReacted, #buildWait').hide();
        $('#buildModal').appendTo('body').modal('show');
        planBuild();
    });

    function planBuild() {
        const asked = ++build.asked;
        const about = build;
        $('#buildAdd').prop('disabled', true);
        $('#buildModal').addClass('build-loading');

        const ask = { units: $('#buildUnits').val(), parts_me: $('#buildPartsMe').val(), skip: [...build.skip] };

        // Left out the first time: the server answers with the best there is.
        if ($('#buildMe').val() !== '') ask.me = $('#buildMe').val();

        return BP.send('GET', basketUrl.replace('__CORP__', corporation) + '/build/' + build.type, ask).done(function(plan) {
            if (about === build && asked === build.asked) showPlan(plan);
        }).fail(function(xhr) {
            if (about === build && asked === build.asked) BP.toast('danger', BP.reason(xhr, basketText.failed));
        });
    }

    function showPlan(plan) {
        $('#buildModal').removeClass('build-loading');
        $('#buildMe').val(plan.me);
        build.copies = [];

        const wanted = [];
        $('#buildLines').html(plan.lines.map(function(line) {
            line.copies.forEach(copy => build.copies.push({ type_id: line.type_id, source: copy.source, me: copy.me, te: copy.te, runs: copy.runs, quantity: copy.quantity }));
            wanted.push(...line.copies.map(copy => ({ type_id: line.type_id, ...copy })));
            const copies = line.copies.map(copy => '<div>' + escapeHtml(BP.fill(basketText.build_copy, { count: copy.quantity, me: copy.me, te: copy.te, runs: sayCount('runs', copy.runs) })) + ' '
                + (copy.source === 'order' ? badge('copying', basketText.to_copy) : badge('free', basketText.build_stock)) + '</div>');
            if (line.missing) copies.push('<div class="build-missing"><i class="fas fa-exclamation-triangle"></i> ' + escapeHtml(BP.fill(line.missing === 1 ? basketText.build_missing_one : basketText.build_missing, { count: line.missing }))
                + (line.best === null ? '' : ' ' + escapeHtml(BP.fill(basketText.build_lower, { me: line.best }))) + '</div>');
            const prices = line.copies.map(copy => copy.price);

            return '<tr' + (line.skipped ? ' class="build-skipped"' : '') + '>'
                + '<td><input type="checkbox" id="build-' + line.type_id + '" data-type="' + line.type_id + '"' + (line.skipped ? '' : ' checked') + '></td>'
                + '<td><label for="build-' + line.type_id + '">' + escapeHtml(line.name) + '</label><div class="text-muted">' + escapeHtml(BP.fill(line.runs === 1 ? basketText.build_runs_one : basketText.build_runs, { count: line.runs })) + '</div></td>'
                + '<td>' + copies.join('') + '</td>'
                + '<td class="text-right text-nowrap">' + (prices.length ? priceOf(prices.includes(null) ? null : prices.reduce((total, price) => total + price, 0)) : '') + '</td></tr>';
        }).join(''));

        showWait('#buildWait', wanted);
        $('#buildReacted').toggle(plan.reacted.length > 0).text(BP.fill(basketText.build_reacted, { names: plan.reacted.join(', ') }));
        $('#buildTotal').html(plan.copies ? escapeHtml(basketText.build_total) + ': <strong>' + priceOf(plan.total) + '</strong>' : '');
        $('#buildAdd').prop('disabled', !plan.copies).find('span').text(plan.copies ? BP.fill(plan.copies === 1 ? basketText.build_add_one : basketText.build_add, { count: plan.copies }) : basketText.build_nothing);
    }

    let typing = null;
    $('#buildModal').on('input', '.build-asks input', function() {
        clearTimeout(typing);
        // The list on screen no longer fits the numbers above it.
        $('#buildAdd').prop('disabled', true);
        if (this.value === '' || !this.checkValidity()) return;
        typing = setTimeout(planBuild, 300);
    }).on('change', '#buildLines input', function() {
        this.checked ? build.skip.delete($(this).data('type')) : build.skip.add($(this).data('type'));
        planBuild();
    });
    $('#buildForm').on('submit', function(event) {
        event.preventDefault();
        if ($('#buildAdd').prop('disabled')) return;
        changeBasket('POST', '/build', { copies: build.copies }, basketText.build_added, $('#buildAdd'))
            .done(() => $('#buildModal').modal('hide'))
            // Somebody was quicker, so the list has to be worked out again.
            .fail(planBuild);
    });

    // Load the stock again and leave the page where it is, open rows included.
    function refresh() {
        const asked = corporation;
        $.ajax({ url: dataUrl.replace('__CORP__', asked), method: 'GET' }).done(function(response) {
            if (asked !== corporation || !library) return;
            const open = new Set(table.rows('.library-open').data().toArray().map(row => row.id));
            const page = table.page();
            library = response;
            show();
            table.page(Math.min(page, Math.max(0, table.page.info().pages - 1))).draw('page');
            table.rows().every(function() {
                if (!open.has(this.data().id)) return;
                this.child(variantRows(this.data()), 'library-detail').show();
                $(this.node()).addClass('library-open').find('.library-expand').attr('aria-expanded', true);
            });
        });
    }

    function load(corporationId) {
        const request = ++latestRequest;
        corporation = corporationId;
        expired = false;
        if (canRequest) loadBasket();
        library = null;
        shelf = null;
        branch = null;
        $('#libraryTiles, #libraryTrail').empty();
        $('#libraryTableHolder, #libraryDivisionsHint, #libraryClosed').hide();
        message('fa-spinner fa-spin', '{{ trans('blueprint-manager::common.loading') }}');

        $.ajax({ url: dataUrl.replace('__CORP__', corporationId), method: 'GET' })
            .done(function(response) {
                if (request !== latestRequest) return;
                library = response;
                // Without a single shelf the tree is the only useful way in.
                mode = library.shelves.length ? (recall('library-mode') === 'tree' ? 'tree' : 'shelves') : 'tree';
                $('#libraryDivisionsHint').toggle(!library.divisions_picked);
                $('#libraryClosed').toggle(!!library.programme && !library.programme.open);
                show();
            })
            .fail(function(xhr) {
                if (request !== latestRequest) return;
                message('fa-exclamation-triangle', (xhr.responseJSON && xhr.responseJSON.message) || text.failed);
            });
    }

    const remembered = Number(recall('library'));
    const start = available.map(Number).includes(remembered) ? remembered : {{ (int) $defaultCorporationId }};
    $('#librarySwitcher').val(start);
    load(start);
});
</script>
@endif
@endpush
