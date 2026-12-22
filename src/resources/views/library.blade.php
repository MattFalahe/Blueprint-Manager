@extends('web::layouts.grids.12')

@section('title', trans('blueprint-manager::common.blueprint_library'))
@section('page_header', trans('blueprint-manager::common.blueprint_library'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/blueprint-manager/css/blueprint-manager.css') }}?v=5">
@endpush

@section('full')
<div class="blueprint-manager-wrapper">

<div class="container-fluid">
    <div class="row">
        <div class="col-12">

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
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    @endif

                </div>
            </div>

        </div>
    </div>
</div>

</div>
@endsection

@push('javascript')
@if($corporations->isNotEmpty())
@php
    $libraryText = collect([
        'all', 'unsorted', 'other', 'types', 'types_one', 'available', 'none_free', 'in_job', 'originals', 'originals_one',
        'original', 'runs', 'runs_one', 'copying', 'researching', 'ready', 'left', 'job_copying', 'job_me', 'job_te',
        'empty', 'empty_search', 'failed',
    ])->mapWithKeys(fn ($key) => [$key => trans('blueprint-manager::common.library_js.' . $key)]);
@endphp
<script>
$(document).ready(function() {
    const text = @json($libraryText);
    const dataUrl = '{{ route('blueprint-manager.library.data', ['corporation_id' => '__CORP__']) }}';
    const available = @json($corporations->pluck('corporation_id'));
    const UNSORTED = 'unsorted';
    const UNPLACED = 0;

    let library = null;
    let latestRequest = 0;
    // Where the page is: a shelf (its position, or UNSORTED) or a branch of
    // the tree. Null is the top of either.
    let mode = 'shelves';
    let shelf = null;
    let branch = null;

    function escapeHtml(value) {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, m => map[m]);
    }

    function say(key, values) {
        return Object.entries(values || {}).reduce((line, [name, value]) => line.replace(':' + name, value), text[key]);
    }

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
            { data: 'free', render: (free, type, row) => type === 'display' ? stockCell(row) : free }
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

    function badge(kind, line, title) {
        return '<span class="stock-badge stock-' + kind + '"' + (title ? ' title="' + escapeHtml(title) + '"' : '') + '>' + escapeHtml(line) + '</span>';
    }

    function stockCell(row) {
        const badges = [row.free ? badge('free', say('available', { count: row.free })) : badge('none', text.none_free)];
        if (row.busy) badges.push(badge('busy', say('in_job', { count: row.busy })));
        if (row.originals) badges.push(badge('original', sayCount('originals', row.originals)));

        const copying = row.jobs.find(job => job.kind === 'copying');
        const research = row.jobs.find(job => job.kind !== 'copying');
        if (copying) badges.push(badge('copying', say('copying', { time: timeLeft(copying.end) }), localTime(copying.end)));
        if (research) badges.push(badge('research', text.researching, localTime(research.end)));

        return badges.join(' ');
    }

    function timeLeft(end) {
        const minutes = Math.floor((end * 1000 - Date.now()) / 60000);
        if (minutes <= 0) return text.ready;
        const days = Math.floor(minutes / 1440);
        const hours = Math.floor(minutes % 1440 / 60);
        if (days) return days + 'd ' + hours + 'h';
        return hours ? hours + 'h ' + minutes % 60 + 'm' : minutes + 'm';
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
            if (variant.busy) stock.push(badge('busy', say('in_job', { count: variant.busy })));

            html += '<tr>'
                + '<td>ME ' + variant.me + '</td>'
                + '<td>TE ' + variant.te + '</td>'
                + '<td>' + escapeHtml(variant.original ? text.original : sayCount('runs', variant.runs)) + '</td>'
                + '<td>' + stock.join(' ') + '</td>'
                + '<td class="text-muted">' + variant.containers.map(escapeHtml).join(', ') + '</td>'
                + '</tr>';
        });
        html += '</tbody></table>';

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

    $('#libraryTable tbody').on('click', 'tr', function() {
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
        const sum = (list, field) => list.reduce((total, variant) => total + variant[field], 0);
        const range = field => [Math.min(...variants.map(v => v[field])), Math.max(...variants.map(v => v[field]))];

        return {
            id: type.id,
            name: type.name,
            jobs: type.jobs,
            variants: variants,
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

            if (variants.length) rows.push(toRow(type, variants));
        });

        return rows;
    }

    function tiles() {
        const found = new Map();
        const count = function(key, name, free) {
            const tile = found.get(key) || { key: key, name: name, types: 0, free: 0 };
            tile.types++;
            tile.free += free;
            found.set(key, tile);
        };
        const freeCopies = variants => variants.reduce((total, v) => total + (v.original ? 0 : v.free), 0);

        library.types.forEach(function(type) {
            if (mode === 'shelves') {
                if (shelf !== null) return;
                new Set(type.variants.map(shelfOf)).forEach(position =>
                    count(position, shelfName(position), freeCopies(type.variants.filter(v => shelfOf(v) === position))));
                return;
            }

            const path = lineage(type.branch);
            if (branch === null) {
                const top = path.length ? path[0] : UNPLACED;
                count(top, top === UNPLACED ? text.other : library.branches[top].name, freeCopies(type.variants));
            } else {
                const at = path.indexOf(branch);
                if (at !== -1 && at < path.length - 1) {
                    count(path[at + 1], library.branches[path[at + 1]].name, freeCopies(type.variants));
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
            '<button type="button" class="library-tile" data-key="' + tile.key + '">'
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

    function load(corporationId) {
        const request = ++latestRequest;
        library = null;
        shelf = null;
        branch = null;
        $('#libraryTiles, #libraryTrail').empty();
        $('#libraryTableHolder, #libraryDivisionsHint').hide();
        message('fa-spinner fa-spin', '{{ trans('blueprint-manager::common.loading') }}');

        $.ajax({ url: dataUrl.replace('__CORP__', corporationId), method: 'GET' })
            .done(function(response) {
                if (request !== latestRequest) return;
                library = response;
                // Without a single shelf the tree is the only useful way in.
                mode = library.shelves.length ? (recall('library-mode') === 'tree' ? 'tree' : 'shelves') : 'tree';
                $('#libraryDivisionsHint').toggle(!library.divisions_picked);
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
