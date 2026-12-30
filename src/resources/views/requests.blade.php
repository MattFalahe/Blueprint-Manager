@extends('web::layouts.grids.12')

@section('title', trans('blueprint-manager::common.requests'))
@section('page_header', trans('blueprint-manager::common.requests'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/blueprint-manager/css/blueprint-manager.css') }}?v=14">
@endpush

@section('full')
<div class="blueprint-manager-wrapper">
<div class="container-fluid">

    <div class="card card-dark">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-inbox"></i> {{ trans('blueprint-manager::common.requests') }}</h3>
        </div>
        <div class="card-body">

            <div class="library-toolbar">
                @if($canWatch && $canRequest)
                <div class="btn-group library-modes" role="group" id="requestScope">
                    <button type="button" class="btn active" data-scope="own" aria-pressed="true"><i class="fas fa-user"></i> {{ trans('blueprint-manager::requests.mine') }}</button>
                    <button type="button" class="btn" data-scope="all" aria-pressed="false"><i class="fas fa-users"></i> {{ trans('blueprint-manager::requests.everyone') }}</button>
                </div>
                @endif
                <select id="requestStage" class="form-control request-filter" aria-label="{{ trans('blueprint-manager::common.status') }}">
                    <option value="open">{{ trans('blueprint-manager::requests.filter_open') }}</option>
                    <option value="flagged">{{ trans('blueprint-manager::requests.filter_flagged') }}</option>
                    <option value="">{{ trans('blueprint-manager::requests.filter_all') }}</option>
                    @foreach(trans('blueprint-manager::requests.stages') as $stage => $name)
                    <option value="{{ $stage }}">{{ $name }}</option>
                    @endforeach
                </select>
                @if($canRequest)
                <a class="btn btn-bp-primary" href="{{ route('blueprint-manager.library') }}"><i class="fas fa-plus"></i> {{ trans('blueprint-manager::requests.new') }}</a>
                @endif
            </div>

            <div class="table-responsive">
                <table id="requestsTable" class="table table-striped table-hover" style="width:100%">
                    <thead>
                        <tr>
                            <th>{{ trans('blueprint-manager::requests.sent') }}</th>
                            <th>{{ trans('blueprint-manager::common.blueprints') }}</th>
                            <th>{{ trans('blueprint-manager::common.requested_by') }}</th>
                            <th>{{ trans('blueprint-manager::common.corporation') }}</th>
                            <th>{{ trans('blueprint-manager::requests.price') }}</th>
                            <th>{{ trans('blueprint-manager::common.status') }}</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

        </div>
    </div>

</div>
</div>

<div class="modal fade blueprint-manager-wrapper" id="requestModal" tabindex="-1" role="dialog" aria-labelledby="requestTitle">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="requestTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('blueprint-manager::common.close') }}"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="requestBody"></div>
            <div class="modal-footer" id="requestActions"></div>
        </div>
    </div>
</div>
@endsection

@push('javascript')
<script src="{{ asset('vendor/blueprint-manager/js/blueprint-manager.js') }}?v=4"></script>
<script>
$(document).ready(function() {
    const BP = window.BlueprintManager;
    const esc = BP.esc;
    const text = @json(trans('blueprint-manager::requests.js'));
    const stages = @json(trans('blueprint-manager::requests.stages'));
    const jobStates = @json(trans('blueprint-manager::requests.job_states'));
    const urls = {
        data: '{{ route('blueprint-manager.requests.data') }}',
        order: '{{ url('blueprint-manager/orders') }}/',
        single: '{{ url('blueprint-manager/requests') }}/'
    };
    const OVER = ['delivered', 'rejected', 'cancelled'];
    const canRequest = @json($canRequest);

    let requests = [];
    let scope = canRequest ? 'own' : 'all';
    let shown = null;
    // What the manager is about to confirm: approve, reject, deliver, or a line.
    let asking = null;

    const table = $('#requestsTable').DataTable({
        data: [],
        order: [[0, 'desc']],
        pageLength: 25,
        autoWidth: false,
        language: { emptyTable: text.none },
        columns: [
            { data: 'sent', render: (sent, type) => type === 'display' ? '<span class="text-nowrap">' + esc(BP.when(sent)) + '</span>' : sent },
            { data: 'lines', render: (lines, type, row) => type === 'display' ? summary(row) : lines.map(line => line.name).join(' ') + ' ' + (row.key || '') },
            { data: 'character', render: (name, type, row) => esc(name) + (type === 'display' && row.shop ? '<div class="text-muted"><i class="fas fa-store"></i> ' + esc(text['shop_' + row.shop]) + '</div>' : '') },
            { data: 'corporation', render: name => esc(name) },
            { data: 'total', className: 'text-right', render: (total, type, row) => type === 'display' ? price(row) : (total || 0) },
            { data: 'stage', render: (stage, type, row) => type === 'display' ? stageBadge(row) : stage }
        ]
    });

    function summary(row) {
        const names = row.lines.slice(0, 3).map(line => esc(line.quantity + ' x ' + line.name));
        const more = row.lines.length - 3;
        return '<button type="button" class="request-open">' + names.join('<br>') + '</button>'
            + (more > 0 ? '<div class="text-muted">' + esc(BP.fill(text.more, { count: more })) + '</div>' : '');
    }

    function money(value) {
        return value === 0 ? '<span class="price-free">' + esc(text.free) + '</span>' : esc(BP.isk(value));
    }

    function price(row) {
        // From before there were prices.
        if (!row.priced) return '<span class="text-muted">-</span>';
        return row.total === null ? '<span class="text-muted">' + esc(text.on_request) + '</span>' : '<span class="text-nowrap">' + money(row.total) + '</span>';
    }

    function stageBadge(row) {
        return '<span class="request-stage stage-' + row.stage + '">' + esc(stages[row.stage]) + '</span>'
            + (row.flags.length ? ' <i class="fas fa-exclamation-triangle request-flag" title="' + esc(row.flags.join('\n')) + '"></i>' : '');
    }

    function draw() {
        const wanted = $('#requestStage').val();
        table.clear().rows.add(requests.filter(row => wanted === '' ? true
            : wanted === 'open' ? !OVER.includes(row.stage)
            : wanted === 'flagged' ? row.flags.length > 0
            : row.stage === wanted)).draw();
    }

    function load() {
        const asked = scope;
        return BP.send('GET', urls.data, { scope: asked }).done(function(response) {
            if (asked !== scope) return;
            requests = response.requests;
            draw();
        }).fail(xhr => BP.toast('danger', BP.reason(xhr, text.failed)));
    }

    function detail(label, value) {
        return value ? '<div><dt>' + esc(label) + '</dt><dd>' + value + '</dd></div>' : '';
    }

    // A guest only typed a name, so a manager may want to see who that is.
    function lookUp(guest) {
        if (!guest) return '';
        const kind = guest.corporate ? 'corporation' : 'character';
        return [['zKillboard', 'https://zkillboard.com/' + kind + '/' + guest.id + '/'], ['EveWho', 'https://evewho.com/' + kind + '/' + guest.id]]
            .concat(guest.corporate ? [['DOTLAN', 'https://evemaps.dotlan.net/corp/' + guest.id]] : [])
            .map(([name, url]) => '<a href="' + url + '" target="_blank" rel="noopener noreferrer">' + name + '</a>').join(', ');
    }

    function lineRow(row, line) {
        const details = [];
        if (line.me !== null) details.push('ME ' + line.me, 'TE ' + line.te);
        if (line.runs) details.push(BP.fill(line.runs === 1 ? text.run : text.runs, { count: line.runs }));

        const state = [];
        if (line.status === 'rejected') state.push('<span class="request-stage stage-rejected">' + esc(stages.rejected) + '</span>' + (line.response ? ' ' + esc(line.response) : ''));
        else if (line.to_make) state.push('<span class="stock-badge stock-copying">' + esc(!OVER.includes(row.stage) && line.held >= line.quantity ? text.copied : text.to_copy) + '</span>'
            + (line.copying && ['sent', 'approved'].includes(row.stage) && line.held < line.quantity ? ' <span class="text-muted">' + esc(BP.fill(text.copy_time, { time: BP.howLong(line.copying) })) + '</span>' : ''));
        if (line.free !== null) state.push('<span class="' + (line.free < line.quantity ? 'text-danger' : 'text-muted') + '">' + esc(BP.fill(text.shop_free, { free: line.free, count: line.quantity })) + '</span>');
        line.jobs.forEach(function(job) {
            state.push('<div class="text-muted">' + esc(BP.fill(text.job, { copies: job.copies, runs: job.runs, status: jobStates[job.status] || job.status || '?', time: BP.when(job.end) }))
                + (row.can.jobs ? ' <button type="button" class="btn btn-link btn-sm p-0 unlink-job" data-job="' + job.id + '">' + esc(text.unlink) + '</button>' : '') + '</div>');
        });

        const actions = [];
        const open = line.status === 'pending' || line.status === 'approved';
        if (row.can.jobs && line.to_make && line.status === 'approved' && line.held < line.quantity) actions.push('<button type="button" class="btn btn-sm btn-bp-secondary link-job" data-line="' + line.id + '">' + esc(text.link) + '</button>');
        if (!row.single && row.can.reject && open && row.lines.filter(other => other.status !== 'rejected').length > 1) actions.push('<button type="button" class="btn btn-sm btn-bp-secondary reject-line" data-line="' + line.id + '">' + esc(text.reject_line) + '</button>');

        return '<tr' + (line.status === 'rejected' ? ' class="request-line-out"' : '') + '>'
            + '<td><strong>' + esc(line.quantity + ' x ' + line.name) + '</strong><div class="text-muted">' + esc(details.join(', ')) + '</div></td>'
            + '<td>' + state.join(' ') + '</td>'
            + '<td class="text-right text-nowrap">' + (row.priced ? (line.price === null ? esc(text.on_request) : money(line.price)) : '') + '</td>'
            + '<td class="text-right">' + actions.join(' ') + '</td></tr>';
    }

    // What to put in the contract, for whoever makes it and whoever waits for it.
    function contractBox(row) {
        if (!row.key || !row.issuer || OVER.includes(row.stage) || row.stage === 'contract_sent') return '';
        const field = (label, value, raw) => '<div><span>' + esc(label) + '</span><code>' + esc(value) + '</code>'
            + '<button type="button" class="btn btn-sm btn-bp-secondary copy-value" data-value="' + esc(raw) + '"><i class="fas fa-copy"></i> ' + esc(text.copy) + '</button></div>';
        if (row.can.approve) return '';
        if (!row.can.deliver) return '<div class="info-banner">' + esc(BP.fill(text.contract_from, { issuer: row.issuer, key: row.key })) + '</div>';

        return '<div class="contract-box"><strong>' + esc(BP.fill(text.contract_how, { issuer: row.issuer })) + '</strong>'
            + field(row.guest?.corporate ? text.contract_to_corporation : text.contract_to, row.character, row.character)
            + (row.total !== null ? field(text.contract_price, BP.isk(row.total), Math.round(row.total)) : '')
            + field(text.contract_key, row.key, row.key) + '</div>';
    }

    function show(row) {
        shown = row;
        asking = null;
        $('#requestTitle').html(esc(BP.fill(text.title, { name: row.character })) + ' ' + stageBadge(row));
        $('#requestBody').html(
            (row.flags.length ? '<div class="warning-banner"><i class="fas fa-exclamation-triangle"></i> ' + row.flags.map(esc).join('<br>') + '</div>' : '')
            + '<table class="table request-lines"><tbody>' + row.lines.map(line => lineRow(row, line)).join('') + '</tbody>'
            + (row.priced ? '<tfoot>' + (row.hauling ? '<tr><td colspan="2">' + esc(text.hauling) + '</td><td class="text-right text-nowrap">' + esc(BP.isk(row.hauling)) + '</td><td></td></tr>' : '')
                + '<tr><th colspan="2">' + esc(text.total) + '</th><th class="text-right">' + price(row) + '</th><th></th></tr></tfoot>' : '')
            + '</table>'
            + contractBox(row)
            + '<dl class="request-details">'
            + detail(text.sent, esc(BP.when(row.sent)))
            + detail(text.through, row.shop ? esc(text['shop_' + row.shop]) : '')
            + detail(text.look_up, lookUp(row.guest))
            + detail(text.corporation, esc(row.corporation))
            + detail(row.pickup || !row.destination ? text.pickup_at : text.destination, row.priced ? esc(row.destination || text.pick_up) : '')
            + detail(text.key, row.key ? '<code>' + esc(row.key) + '</code>' : '')
            + detail(text.notes, esc(row.notes))
            + detail(text.response, esc(row.response))
            + '</dl><div id="requestAsk"></div>');

        const button = (action, kind, icon, label) => '<button type="button" class="btn ' + kind + '" data-action="' + action + '"><i class="fas ' + icon + '"></i> ' + esc(label) + '</button>';
        const can = row.can;
        $('#requestActions').html([
            can.delete ? button('delete', 'btn-danger', 'fa-trash', text.delete) : '',
            can.cancel ? button('cancel', 'btn-bp-secondary', 'fa-undo', text.cancel) : '',
            can.reject ? button('reject', 'btn-danger', 'fa-times', text.reject) : '',
            can.approve ? button('approve', 'btn-bp-primary', 'fa-check', text.approve) : '',
            can.ready ? button('ready', 'btn-bp-secondary', 'fa-box', text.ready) : '',
            can.deliver ? button('deliver', can.approve ? 'btn-bp-secondary' : 'btn-bp-primary', 'fa-check-double', text.deliver) : ''
        ].join('')).toggle(Object.values(can).some(Boolean));
    }

    function act(method, path, data) {
        const base = shown.single ? urls.single : urls.order;
        const button = $('#requestActions button, #requestAsk button').prop('disabled', true);
        return BP.send(method, base + shown.id + path, data)
            .done(response => BP.toast('success', response.message))
            .fail(xhr => BP.toast('danger', BP.reason(xhr, text.failed)))
            .always(function() {
                button.prop('disabled', false);
                load().done(function() {
                    const now = requests.find(row => row.id === shown.id && row.single === shown.single);
                    now ? show(now) : $('#requestModal').modal('hide');
                });
            });
    }

    // The question has its own confirm button, so the dialog's other buttons
    // step aside until it is answered or taken back.
    function onlyTheQuestion(open) {
        $('#requestActions').toggle(!open);
        $('#requestBody .request-lines button').prop('disabled', open);
    }

    // Notes are asked for in the dialog itself, next to what they are about.
    function ask(about) {
        asking = about;
        onlyTheQuestion(true);
        $('#requestAsk').html('<form class="request-ask"><label for="askNotes">' + esc(about.label) + '</label>'
            + '<textarea id="askNotes" class="form-control" rows="2" maxlength="1000"' + (about.required ? ' required' : '') + '></textarea>'
            + '<div class="mt-2"><button type="submit" class="btn ' + (about.required ? 'btn-danger' : 'btn-bp-primary') + '">' + esc(about.button) + '</button> '
            + '<button type="button" class="btn btn-link ask-stop">' + esc(text.back) + '</button></div></form>');
        $('#askNotes').trigger('focus');
    }

    $('#requestsTable tbody').on('click', 'tr', function() {
        const row = table.row(this).data();
        if (!row) return;
        show(row);
        $('#requestModal').appendTo('body').modal('show');
    });

    $('#requestActions').on('click', 'button', function() {
        const action = $(this).data('action');
        if (action === 'approve') ask({ path: '/approve', label: text.notes_optional, button: text.approve });
        else if (action === 'reject') ask({ path: '/reject', label: text.notes_reject, button: text.reject, required: true });
        else if (action === 'deliver') ask({ path: shown.single ? '/fulfill' : '/deliver', label: text.notes_deliver, button: text.deliver });
        else if (action === 'ready') act('POST', '/ready');
        else if (action === 'cancel' && confirm(text.sure_cancel)) act('POST', '/cancel');
        else if (action === 'delete' && confirm(text.sure_delete)) act('DELETE', '');
    });

    $('#requestBody').on('submit', '.request-ask', function(event) {
        event.preventDefault();
        act('POST', asking.path, { notes: $('#askNotes').val().trim() || null });
    }).on('click', '.ask-stop', function() {
        $('#requestAsk').empty();
        onlyTheQuestion(false);
        // The button that had the focus is gone, and Escape only closes the
        // dialog while the focus is inside it.
        $('#requestModal').trigger('focus');
    }).on('click', '.reject-line', function() {
        const line = shown.lines.find(line => line.id === $(this).data('line'));
        ask({ path: '/lines/' + line.id + '/reject', label: BP.fill(text.notes_reject_line, { name: line.name }), button: text.reject_line, required: true });
    }).on('click', '.copy-value', function() {
        BP.copy(String($(this).data('value'))).then(() => BP.toast('success', text.copied_value), () => BP.toast('danger', text.copy_failed));
    }).on('click', '.unlink-job', function() {
        act('DELETE', '/jobs/' + $(this).data('job'));
    }).on('click', '.link-job', function() {
        const line = $(this).data('line');
        BP.send('GET', urls.order + shown.id + '/lines/' + line + '/jobs').done(function(response) {
            $('#requestAsk').html(response.jobs.length
                ? '<div class="request-ask"><strong>' + esc(text.pick_job) + '</strong>' + response.jobs.map(job =>
                    '<button type="button" class="btn btn-bp-secondary btn-block text-left pick-job" data-line="' + line + '" data-job="' + job.id + '">'
                    + esc(BP.fill(text.job, { copies: job.copies, runs: job.runs, status: jobStates[job.status] || job.status, time: BP.when(job.end) })) + '</button>').join('') + '</div>'
                : '<div class="info-banner">' + esc(text.no_jobs) + '</div>');
        }).fail(xhr => BP.toast('danger', BP.reason(xhr, text.failed)));
    }).on('click', '.pick-job', function() {
        act('POST', '/lines/' + $(this).data('line') + '/jobs', { job_id: $(this).data('job') });
    });

    $('#requestScope').on('click', 'button', function() {
        scope = $(this).data('scope');
        $('#requestScope button').each(function() {
            $(this).toggleClass('active', $(this).data('scope') === scope).attr('aria-pressed', $(this).data('scope') === scope);
        });
        load();
    });
    $('#requestStage').on('change', draw);

    load();
});
</script>
@endpush
