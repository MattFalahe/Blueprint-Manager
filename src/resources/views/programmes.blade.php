@extends('web::layouts.grids.12')

@section('title', trans('blueprint-manager::menu.programmes'))
@section('page_header', trans('blueprint-manager::menu.programmes'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/blueprint-manager/css/select2.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/blueprint-manager/css/select2-bootstrap-5-theme.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/blueprint-manager/css/blueprint-manager.css') }}?v=14">
@endpush

@section('full')
@php
    $t = fn ($key) => trans('blueprint-manager::programmes.' . $key);
@endphp
<div class="blueprint-manager-wrapper">
<div class="container-fluid">

    <div class="card card-dark">
        <div class="card-header library-header">
            <h3 class="card-title"><i class="fas fa-tags"></i> {{ trans('blueprint-manager::menu.programmes') }}</h3>
        </div>
        <div class="card-body">
            <p class="text-muted">{{ $t('intro') }}</p>
            @if($list->isEmpty())
            <div class="info-banner"><i class="fas fa-info-circle"></i> {{ $t('none') }}</div>
            @else
            <div class="table-responsive mb-3">
                <table class="table programme-list">
                    <thead><tr>
                        @foreach(['corporation', 'state', 'prices', 'managers', 'requests'] as $column)
                        <th>{{ $t('list.' . $column) }}</th>
                        @endforeach
                        <th></th>
                    </tr></thead>
                    <tbody id="programmeList"></tbody>
                </table>
            </div>
            @endif
            @if($isAdmin && $without->isNotEmpty())
            <form class="programme-row" id="programmeAdd">
                <select class="form-control" id="programmeCorporation" aria-label="{{ trans('blueprint-manager::common.corporation') }}">
                    @foreach($without as $corporation)
                    <option value="{{ $corporation->corporation_id }}">{{ $corporation->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-bp-primary"><i class="fas fa-plus"></i> {{ $t('add') }}</button>
            </form>
            @endif
        </div>
    </div>

    @if($list->isNotEmpty())
    <div id="programme" style="display: none;">
    <h2 class="programme-name" id="programmeName"></h2>
    <div class="row">
        <div class="col-xl-6">

            <div class="card card-dark">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-sliders-h"></i> {{ $t('general') }}</h3></div>
                <form class="card-body" id="generalForm">
                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="pEnabled">
                        <label class="custom-control-label" for="pEnabled">{{ $t('enabled') }}</label>
                    </div>
                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="pCharges">
                        <label class="custom-control-label" for="pCharges">{{ $t('charges') }}</label>
                        <small class="form-text text-muted">{{ $t('charges_help') }}</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="pIssuer">{{ $t('issuer') }}</label>
                            <select id="pIssuer" class="form-control">
                                <option value="corporation">{{ $t('issuer_corporation') }}</option>
                                <option value="character">{{ $t('issuer_character') }}</option>
                            </select>
                        </div>
                        <div class="form-group col-md-6 bp-dropdown-holder" id="pIssuerCharacterGroup">
                            <label for="pIssuerCharacter">{{ $t('issuer_name') }}</label>
                            <select id="pIssuerCharacter" class="form-control"></select>
                        </div>
                    </div>
                    <small class="form-text text-muted mb-3">{{ $t('issuer_help') }}</small>
                    <div class="form-group">
                        <label for="pScope">{{ $t('scope') }}</label>
                        <select id="pScope" class="form-control">
                            @foreach(['none', 'shown', 'all'] as $scope)
                            <option value="{{ $scope }}">{{ $t('scope_' . $scope) }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">{{ $t('scope_help') }}</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="pHold">{{ $t('hold') }}</label>
                            <input type="number" id="pHold" class="form-control" min="5" max="1440" required>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="pStep">{{ $t('step') }}</label>
                            <input type="number" id="pStep" class="form-control" min="1" max="1000000000" required>
                        </div>
                    </div>
                    <div class="form-group bp-dropdown-holder">
                        <label for="pBaseline">{{ $t('baseline') }}</label>
                        <select id="pBaseline" class="form-control branch-picker" multiple></select>
                        <small class="form-text text-muted">{{ $t('baseline_help') }}</small>
                    </div>
                    <button type="submit" class="btn btn-bp-primary"><i class="fas fa-save"></i> {{ trans('blueprint-manager::common.save') }}</button>
                </form>
            </div>

            <div class="card card-dark">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-truck"></i> {{ $t('destinations') }}</h3></div>
                <div class="card-body">
                    <p class="text-muted">{{ $t('destinations_help') }}</p>
                    <table class="table"><tbody id="destinationRows"></tbody></table>
                    <form class="programme-row" id="destinationForm">
                        <select class="form-control" id="destinationKind" aria-label="{{ $t('destination_kind') }}">
                            <option value="pickup">{{ $t('js.pickup') }}</option>
                            <option value="delivery">{{ $t('js.delivery') }}</option>
                        </select>
                        <div class="bp-dropdown-holder programme-grow"><select id="destinationPlace" class="form-control" aria-label="{{ $t('js.pick_place') }}"><option></option></select></div>
                        <input type="number" class="form-control" id="destinationFee" min="0" step="any" placeholder="{{ $t('destination_fee') }}" aria-label="{{ $t('destination_fee') }}" style="display: none;">
                        <button type="submit" class="btn btn-bp-secondary"><i class="fas fa-plus"></i> {{ $t('add_short') }}</button>
                    </form>
                </div>
            </div>

            <div class="card card-dark">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-store"></i> {{ $t('shop') }}</h3></div>
                <form class="card-body" id="shopForm">
                    <p class="text-muted">{{ $t('shop_help') }}</p>
                    <div class="info-banner" id="shopState"></div>
                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="shopEnabled">
                        <label class="custom-control-label" for="shopEnabled">{{ $t('shop_enabled') }}</label>
                    </div>
                    <div class="form-group">
                        <label for="shopSlug">{{ $t('shop_address') }}</label>
                        <div class="input-group input-group-bp-styled">
                            <div class="input-group-prepend"><span class="input-group-text">/blueprints/</span></div>
                            <input type="text" id="shopSlug" class="form-control" maxlength="40" pattern="[A-Za-z0-9][A-Za-z0-9\-]+" title="{{ $t('shop_bad_address') }}" autocomplete="off">
                        </div>
                    </div>
                    <div class="form-group bp-dropdown-holder">
                        <label for="shopShelves">{{ $t('shop_shelves') }}</label>
                        <select id="shopShelves" class="form-control" multiple></select>
                    </div>
                    <div class="form-group bp-dropdown-holder">
                        <label for="shopGroups">{{ $t('shop_groups') }}</label>
                        <select id="shopGroups" class="form-control branch-picker" multiple></select>
                        <small class="form-text text-muted">{{ $t('shop_groups_help') }}</small>
                    </div>
                    <div class="form-group">
                        <label for="shopTitle">{{ $t('shop_title') }}</label>
                        <input type="text" id="shopTitle" class="form-control" maxlength="120">
                    </div>
                    <div class="form-group">
                        <label for="shopText">{{ $t('shop_text') }}</label>
                        <textarea id="shopText" class="form-control" rows="3" maxlength="2000"></textarea>
                    </div>
                    <button type="submit" class="btn btn-bp-primary"><i class="fas fa-save"></i> {{ trans('blueprint-manager::common.save') }}</button>
                </form>
            </div>

            <div class="card card-dark">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-paper-plane"></i> {{ $t('messages') }}</h3></div>
                <form class="card-body" id="messagesForm">
                    <p class="text-muted">{{ $t('messages_help') }}</p>
                    <div class="info-banner" id="messagesState"></div>
                    @foreach(\BlueprintManager\Models\Programme::DM_EVENTS as $event)
                    <div class="custom-control custom-checkbox mb-2">
                        <input type="checkbox" class="custom-control-input message-event" id="dm_{{ $event }}" value="{{ $event }}">
                        <label class="custom-control-label" for="dm_{{ $event }}">{{ $t('message_events.' . $event) }}</label>
                    </div>
                    @endforeach
                    <button type="submit" class="btn btn-bp-primary mt-2"><i class="fas fa-save"></i> {{ trans('blueprint-manager::common.save') }}</button>
                </form>
            </div>

            <div class="card card-dark">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-user-shield"></i> {{ $t('people') }}</h3></div>
                <div class="card-body">
                    <p class="text-muted">{{ $t('people_help') }}</p>
                    <table class="table"><tbody id="memberRows"></tbody></table>
                    @if($isAdmin)
                    <form class="programme-row" id="memberForm">
                        <div class="bp-dropdown-holder programme-grow"><select id="memberPick" class="form-control" aria-label="{{ $t('people_search') }}"></select></div>
                        <select id="memberAccess" class="form-control" aria-label="{{ $t('people_access') }}">
                            <option value="manager">{{ $t('manager') }}</option>
                            <option value="viewer">{{ $t('viewer') }}</option>
                        </select>
                        <button type="submit" class="btn btn-bp-secondary"><i class="fas fa-plus"></i> {{ $t('add_short') }}</button>
                    </form>
                    @endif
                </div>
            </div>

        </div>
        <div class="col-xl-6">

            <div class="card card-dark">
                <div class="card-header library-header">
                    <h3 class="card-title"><i class="fas fa-layer-group"></i> {{ $t('classes') }}</h3>
                    <button type="button" class="btn btn-sm btn-bp-secondary" id="classAdd"><i class="fas fa-plus"></i> {{ $t('class_add') }}</button>
                </div>
                <div class="card-body">
                    <div class="info-banner" id="pFree"><i class="fas fa-info-circle"></i> {{ $t('free_now') }}</div>
                    <p class="text-muted">{{ $t('classes_help') }}</p>
                    <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>{{ $t('class') }}</th><th class="text-right">{{ $t('per_copy') }}</th><th class="text-right">{{ $t('per_run') }}</th><th class="text-right">{{ $t('max_runs') }}</th><th class="text-right">{{ $t('minimum') }}</th><th></th></tr></thead>
                        <tbody id="classRows"></tbody>
                    </table>
                    </div>
                </div>
            </div>

            <div class="card card-dark">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-crosshairs"></i> {{ $t('own_prices') }}</h3></div>
                <div class="card-body">
                    <p class="text-muted">{{ $t('own_prices_help') }}</p>
                    <div class="table-responsive"><table class="table"><tbody id="priceRows"></tbody></table></div>
                    <form class="programme-row" id="priceForm">
                        <div class="bp-dropdown-holder programme-grow"><select id="priceType" class="form-control" aria-label="{{ trans('blueprint-manager::common.blueprints') }}"></select></div>
                        <input type="number" class="form-control" id="priceCopy" min="0" step="any" placeholder="{{ $t('per_copy') }}" aria-label="{{ $t('per_copy') }}" required>
                        <input type="number" class="form-control" id="priceRun" min="0" step="any" placeholder="{{ $t('per_run') }}" aria-label="{{ $t('per_run') }}" required>
                        <input type="number" class="form-control" id="priceMax" min="1" placeholder="{{ $t('max_runs') }}" aria-label="{{ $t('max_runs') }}">
                        <button type="submit" class="btn btn-bp-secondary"><i class="fas fa-save"></i> {{ trans('blueprint-manager::common.save') }}</button>
                    </form>
                </div>
            </div>

            <div class="card card-dark">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-percentage"></i> {{ $t('levels') }}</h3></div>
                <form class="card-body" id="levelsForm">
                    <p class="text-muted">{{ $t('levels_help') }}</p>
                    <div class="programme-row">
                        <label for="levelCheapest" class="mb-0">{{ $t('cheapest') }}</label>
                        <input type="number" class="form-control" id="levelCheapest" min="0" max="100" step="any" required>
                        <button type="button" class="btn btn-bp-secondary" id="levelsReset"><i class="fas fa-undo"></i> {{ $t('levels_reset') }}</button>
                    </div>
                    <div class="row">
                        <div class="col-6"><table class="table level-table"><thead><tr><th>ME</th><th>%</th></tr></thead><tbody id="levelsMe"></tbody></table></div>
                        <div class="col-6"><table class="table level-table"><thead><tr><th>TE</th><th>%</th></tr></thead><tbody id="levelsTe"></tbody></table></div>
                    </div>
                    <button type="submit" class="btn btn-bp-primary"><i class="fas fa-save"></i> {{ trans('blueprint-manager::common.save') }}</button>
                </form>
            </div>

        </div>
    </div>
    </div>
    @endif

</div>
</div>

<div class="modal fade blueprint-manager-wrapper" id="classModal" tabindex="-1" role="dialog" aria-labelledby="classTitle">
    <div class="modal-dialog" role="document">
        <form class="modal-content" id="classForm">
            <div class="modal-header">
                <h5 class="modal-title" id="classTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ trans('blueprint-manager::common.close') }}"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="className">{{ $t('class_name') }}</label>
                    <input type="text" class="form-control" id="className" maxlength="100" required>
                </div>
                <div class="form-group bp-dropdown-holder">
                    <label for="classGroups">{{ $t('class_groups') }}</label>
                    <select id="classGroups" class="form-control branch-picker" multiple></select>
                    <small class="form-text text-muted">{{ $t('class_groups_help') }}</small>
                </div>
                <div class="form-row">
                    <div class="form-group col-6"><label for="classCopy">{{ $t('per_copy') }}</label><input type="number" class="form-control" id="classCopy" min="0" step="any" required></div>
                    <div class="form-group col-6"><label for="classRun">{{ $t('per_run') }}</label><input type="number" class="form-control" id="classRun" min="0" step="any" required></div>
                    <div class="form-group col-6"><label for="classMax">{{ $t('max_runs') }}</label><input type="number" class="form-control" id="classMax" min="1"></div>
                    <div class="form-group col-6"><label for="classMinimum">{{ $t('minimum') }}</label><input type="number" class="form-control" id="classMinimum" min="0"></div>
                </div>
                <small class="form-text text-muted mb-3">{{ $t('minimum_help') }}</small>
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" id="classDefault">
                    <label class="custom-control-label" for="classDefault">{{ $t('class_default') }}</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-bp-primary"><i class="fas fa-save"></i> {{ trans('blueprint-manager::common.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('javascript')
<script src="{{ asset('vendor/blueprint-manager/js/select2.min.js') }}"></script>
<script src="{{ asset('vendor/blueprint-manager/js/blueprint-manager.js') }}?v=4"></script>
<script>
$(document).ready(function() {
    const BP = window.BlueprintManager;
    const esc = BP.esc;
    const text = @json(trans('blueprint-manager::programmes.js'));
    const branches = @json((object) $branches);
    const isAdmin = @json($isAdmin);
    const base = '{{ route('blueprint-manager.programmes') }}';
    const searchUrls = {
        members: '{{ route('blueprint-manager.programmes.search.members') }}',
        characters: '{{ route('blueprint-manager.programmes.search.characters') }}',
        blueprints: '{{ route('blueprint-manager.programmes.search.blueprints') }}',
        locations: '{{ route('blueprint-manager.programmes.search.locations') }}'
    };
    const list = @json($list);
    let programme = null;
    let editing = null;

    const failed = xhr => BP.toast('danger', BP.reason(xhr, text.failed));
    const number = id => $(id).val() === '' ? null : Number($(id).val());
    const isk = value => Number(value).toLocaleString();

    $('#programmeAdd').on('submit', function(event) {
        event.preventDefault();
        BP.send('POST', base, { corporation_id: Number($('#programmeCorporation').val()) })
            .done(response => { window.location = base + '?programme=' + response.id; })
            .fail(failed);
    });

    if (!$('#programme').length) return;

    // The tree has hundreds of branches: the option list is built once and shared.
    const options = Object.entries(branches).sort((a, b) => a[1].localeCompare(b[1], undefined, { numeric: true }))
        .map(([id, path]) => '<option value="' + id + '">' + esc(path) + '</option>').join('');
    $('.branch-picker').html(options).each(function() {
        $(this).select2({ theme: 'bootstrap-5', width: '100%', placeholder: text.pick_branches, closeOnSelect: false, dropdownParent: $(this).closest('.bp-dropdown-holder') });
    });
    $('#shopShelves').select2({ theme: 'bootstrap-5', width: '100%', placeholder: text.pick_shelves, closeOnSelect: false, dropdownParent: $('#shopShelves').closest('.bp-dropdown-holder') });
    BP.search($('#pIssuerCharacter'), searchUrls.characters, text.pick_character);
    BP.search($('#priceType'), searchUrls.blueprints, text.pick_blueprint);
    if (isAdmin) BP.search($('#memberPick'), searchUrls.members, text.pick_member);
    // A place SeAT doesn't know can still be typed in. Its contracts just aren't checked for where they were made.
    BP.search($('#destinationPlace'), searchUrls.locations, text.pick_place, {
        tags: true,
        createTag: params => (params.term || '').trim() === '' ? null : { id: params.term.trim(), text: params.term.trim(), typed: true },
        // Last, so Enter takes a real place: contracts can't be checked against typed in text.
        // The empty option in the list matters too. Without one the browser picks what's typed.
        insertTag: (found, typed) => found.push(typed),
        templateResult: item => item.typed ? BP.fill(text.as_typed, { name: item.text }) : item.text
    });
    $('#destinationKind').on('change', function() { $('#destinationFee').toggle(this.value === 'delivery'); });

    function change(method, path, data, done) {
        return BP.send(method, base + '/' + programme.id + path, data).done(function(response) {
            show(response.programme);
            if (done) BP.toast('success', done);
        }).fail(failed);
    }

    const removeButton = (kind, id) => '<button type="button" class="btn btn-sm btn-link text-danger row-remove" data-kind="' + kind + '" data-id="' + id + '" title="' + esc(text.remove) + '" aria-label="' + esc(text.remove) + '"><i class="fas fa-trash"></i></button>';
    const emptyRow = (columns, line) => '<tr><td colspan="' + columns + '" class="text-muted">' + esc(line) + '</td></tr>';

    function showShop(shop) {
        $('#shopEnabled').prop('checked', shop.enabled);
        $('#shopSlug').val(shop.slug || '').attr('placeholder', shop.suggested);
        $('#shopShelves').html(shop.choices.map(name => new Option(name, name))).val(shop.shelves).trigger('change');
        $('#shopGroups').val(shop.groups.map(String)).trigger('change');
        $('#shopTitle').val(shop.title || '');
        $('#shopText').val(shop.text || '');

        const open = shop.enabled && programme.enabled;
        const state = !open ? (shop.enabled ? text.shop_stopped : text.shop_closed) : shop.copies ? text.shop_open : text.shop_bare;
        $('#shopState').html('<i class="fas ' + (open && shop.copies ? 'fa-check-circle' : 'fa-info-circle') + '"></i> ' + esc(BP.fill(state, { copies: shop.copies, blueprints: shop.blueprints }))
            + (shop.url ? '<div><a href="' + esc(shop.url) + '" target="_blank" rel="noopener">' + esc(shop.url) + '</a> <button type="button" class="btn btn-link btn-sm p-0" id="shopCopy">' + esc(text.shop_copy) + '</button></div>' : ''));
    }

    function show(fresh) {
        programme = fresh;
        $('#programme').show();
        $('#programmeName').text(programme.name);
        Object.assign(list.find(row => row.id === programme.id), programme);
        showList();
        $('#pEnabled').prop('checked', programme.enabled);
        $('#pCharges').prop('checked', programme.charges);
        $('#pFree').toggle(!programme.charges);
        $('#pIssuer').val(programme.contract_issuer).trigger('change');
        $('#pIssuerCharacter').html(programme.issuer_character_id ? new Option(programme.issuer_name || '#' + programme.issuer_character_id, programme.issuer_character_id, true, true) : '');
        $('#pScope').val(programme.order_scope);
        $('#pHold').val(programme.hold_minutes);
        $('#pStep').val(programme.price_step);
        $('#pBaseline').val((programme.baseline_groups || []).map(String)).trigger('change');

        showShop(programme.shop);

        $('.message-event').each(function() {
            this.checked = (programme.dm_events || []).includes(this.value);
        });
        $('#messagesState').html('<i class="fas ' + (programme.discord.status === 'ready' ? 'fa-check-circle' : 'fa-exclamation-triangle') + '"></i> '
            + esc(BP.fill(text.discord[programme.discord.status], { count: programme.discord.linked })));

        $('#classRows').html(programme.classes.map(item => '<tr' + (item.groups.length || item.is_default ? '' : ' class="class-unused"') + '>'
            + '<td><strong>' + esc(item.name) + '</strong>' + (item.is_default ? ' <span class="stock-badge category-badge">' + esc(text.default) + '</span>' : '')
            + '<div class="text-muted">' + (item.groups.length ? item.groups.map(id => esc(branches[id] || '#' + id)).join('<br>') : esc(item.is_default ? text.default_covers : text.covers_nothing)) + '</div></td>'
            + '<td class="text-right">' + isk(item.per_copy) + '</td><td class="text-right">' + isk(item.per_run) + '</td>'
            + '<td class="text-right">' + (item.max_runs || '') + '</td><td class="text-right">' + (item.minimum || '') + '</td>'
            + '<td class="text-right text-nowrap"><button type="button" class="btn btn-sm btn-link class-edit" data-id="' + item.id + '" title="' + esc(text.edit) + '" aria-label="' + esc(text.edit) + '"><i class="fas fa-pen"></i></button>' + removeButton('classes', item.id) + '</td></tr>').join('')
            || emptyRow(6, text.no_classes));

        $('#priceRows').html(programme.prices.map(item => '<tr><td><strong>' + esc(item.name) + '</strong></td>'
            + '<td class="text-right">' + esc(BP.fill(text.price_line, { copy: isk(item.per_copy), run: isk(item.per_run) })) + (item.max_runs ? '<div class="text-muted">' + esc(BP.fill(text.price_max, { max: item.max_runs })) + '</div>' : '') + '</td>'
            + '<td class="text-right">' + removeButton('prices', item.type_id) + '</td></tr>').join(''));

        $('#destinationRows').html(programme.destinations.map(item => '<tr><td>' + esc(item.name) + '<div class="text-muted">' + esc(text[item.kind]) + (item.location_type ? '' : '. ' + esc(text.place_unknown)) + '</div></td>'
            + '<td class="text-right text-nowrap">' + esc(item.fee ? BP.isk(item.fee) : text.free) + '</td><td class="text-right">' + removeButton('destinations', item.id) + '</td></tr>').join('')
            || emptyRow(3, text.no_places));

        $('#memberRows').html(programme.named.map(item => '<tr><td><i class="fas ' + (item.subject_type === 'role' ? 'fa-users' : 'fa-user') + '"></i> ' + esc(item.name) + (item.missing ? ' <span class="text-muted">' + esc(text.member_missing) + '</span>' : '') + '</td>'
            + '<td>' + esc(text[item.access]) + '</td><td class="text-right">' + (isAdmin ? removeButton('members', item.id) : '') + '</td></tr>').join('')
            || emptyRow(3, text.no_members));

        $('#levelCheapest').val(programme.cheapest_percent);
        ['me', 'te'].forEach(kind => $(kind === 'me' ? '#levelsMe' : '#levelsTe').html(programme[kind].map(row =>
            '<tr><td>' + row.level + '</td><td><input type="number" class="form-control form-control-sm" min="0" max="1000" step="any" required data-kind="' + kind + '" data-level="' + row.level + '" value="' + row.percent + '" aria-label="' + kind.toUpperCase() + ' ' + row.level + '"></td></tr>').join('')));
    }

    $('#pIssuer').on('change', () => $('#pIssuerCharacterGroup').toggle($('#pIssuer').val() === 'character'));

    $('#generalForm').on('submit', function(event) {
        event.preventDefault();
        const issuer = $('#pIssuer').val();
        change('PUT', '', {
            enabled: $('#pEnabled').is(':checked'),
            charges: $('#pCharges').is(':checked'),
            contract_issuer: issuer,
            issuer_character_id: issuer === 'character' ? Number($('#pIssuerCharacter').val()) || null : null,
            order_scope: $('#pScope').val(),
            hold_minutes: number('#pHold'),
            price_step: number('#pStep'),
            baseline_groups: ($('#pBaseline').val() || []).map(Number)
        }, text.saved);
    });

    $('#messagesForm').on('submit', function(event) {
        event.preventDefault();
        change('PUT', '', { dm_events: $('.message-event:checked').get().map(box => box.value) }, text.saved);
    });

    function editClass(item) {
        editing = item;
        $('#classTitle').text(item ? item.name : text.new_class);
        $('#className').val(item ? item.name : '');
        $('#classGroups').val(item ? item.groups.map(String) : []).trigger('change');
        $('#classCopy').val(item ? item.per_copy : 0);
        $('#classRun').val(item ? item.per_run : 0);
        $('#classMax').val(item && item.max_runs || '');
        $('#classMinimum').val(item && item.minimum || '');
        $('#classDefault').prop('checked', item ? item.is_default : !programme.classes.length);
        $('#classModal').appendTo('body').modal('show');
    }
    $('#classAdd').on('click', () => editClass(null));
    $('#classRows').on('click', '.class-edit', function() {
        editClass(programme.classes.find(item => item.id === $(this).data('id')));
    });
    $('#classForm').on('submit', function(event) {
        event.preventDefault();
        change(editing ? 'PUT' : 'POST', '/classes' + (editing ? '/' + editing.id : ''), {
            name: $('#className').val().trim(),
            groups: ($('#classGroups').val() || []).map(Number),
            per_copy: number('#classCopy'),
            per_run: number('#classRun'),
            max_runs: number('#classMax'),
            minimum: number('#classMinimum'),
            is_default: $('#classDefault').is(':checked')
        }, text.saved).done(() => $('#classModal').modal('hide'));
    });

    $('#priceForm').on('submit', function(event) {
        event.preventDefault();
        if (!$('#priceType').val()) return BP.toast('danger', text.pick_blueprint);
        change('POST', '/prices', { type_id: Number($('#priceType').val()), per_copy: number('#priceCopy'), per_run: number('#priceRun'), max_runs: number('#priceMax') }, text.saved)
            .done(() => { this.reset(); $('#priceType').empty(); });
    });
    $('#shopEnabled').on('change', function() {
        if (this.checked && !$('#shopSlug').val()) $('#shopSlug').val(programme.shop.suggested);
    });
    $('#shopState').on('click', '#shopCopy', () => BP.copy(programme.shop.url));
    $('#shopForm').on('submit', function(event) {
        event.preventDefault();
        change('PUT', '/shop', {
            shop_enabled: $('#shopEnabled').is(':checked'),
            shop_slug: $('#shopSlug').val().trim(),
            shop_title: $('#shopTitle').val(),
            shop_text: $('#shopText').val(),
            shop_shelves: $('#shopShelves').val() || [],
            shop_groups: ($('#shopGroups').val() || []).map(Number)
        }, text.saved);
    });
    $('#destinationForm').on('submit', function(event) {
        event.preventDefault();
        const picked = String($('#destinationPlace').val() || '').trim(), known = picked.match(/^(station|structure|system):(\d+)$/);
        if (!picked) return BP.toast('danger', text.pick_place);
        change('POST', '/destinations', Object.assign(
            { kind: $('#destinationKind').val(), fee: $('#destinationKind').val() === 'delivery' ? number('#destinationFee') : null },
            known ? { location_type: known[1], location_id: Number(known[2]) } : { name: picked }
        ), text.saved).done(() => { $('#destinationPlace').html('<option></option>').trigger('change'); $('#destinationFee').val(''); });
    });
    $('#memberForm').on('submit', function(event) {
        event.preventDefault();
        const [type, id] = ($('#memberPick').val() || '').split(':');
        if (!id) return BP.toast('danger', text.pick_member);
        change('POST', '/members', { access: $('#memberAccess').val(), subject_type: type, subject_id: Number(id) }, text.saved).done(() => $('#memberPick').empty());
    });

    $('#programme').on('click', '.row-remove', function() {
        if (confirm(text.sure_remove)) change('DELETE', '/' + $(this).data('kind') + '/' + $(this).data('id'));
    });

    // Only a programme nobody ever used can go. The others stop, and start again.
    function showList() {
        const action = (row, kind, look, icon, label, title) => '<button type="button" class="btn btn-sm ' + look + '" data-act="' + kind + '"' + (title ? ' title="' + esc(title) + '"' : '') + '><i class="fas ' + icon + '"></i> ' + esc(label) + '</button>';
        $('#programmeList').html(list.map(function(row) {
            const actions = [];
            if (!row.enabled) actions.push(action(row, 'start', 'btn-bp-primary', 'fa-play', text.start));
            else if (row.requests) actions.push(action(row, 'stop', 'btn-bp-secondary', 'fa-power-off', text.stop, text.stop_help));
            if (!row.requests && isAdmin) actions.push(action(row, 'remove', 'btn-danger', 'fa-trash', text.remove));

            return '<tr data-id="' + row.id + '"' + (programme && programme.id === row.id ? ' class="programme-open"' : '') + '>'
                + '<td><button type="button" class="btn btn-link p-0 text-left" data-act="open">' + esc(row.name) + '</button></td>'
                + '<td><span class="stock-badge ' + (row.enabled ? 'stock-free' : 'stock-none') + '">' + esc(row.enabled ? text.taking : text.stopped) + '</span></td>'
                + '<td>' + esc(row.charges ? text.charged : text.free) + '</td>'
                + '<td>' + (row.managers.length ? esc(row.managers.join(', ')) : '<span class="text-muted">' + esc(text.only_admins) + '</span>') + '</td>'
                + '<td>' + (row.requests ? esc(BP.fill(text.requests, { open: row.open, all: row.requests })) : '<span class="text-muted">' + esc(text.no_requests) + '</span>') + '</td>'
                + '<td class="text-right text-nowrap">' + actions.join(' ') + '</td></tr>';
        }).join(''));
    }

    $('#programmeList').on('click', 'tr', function(event) {
        const row = list.find(item => item.id === $(this).data('id'));
        const act = $(event.target).closest('[data-act]').data('act') || 'open';
        if (act === 'open') return load(row.id);
        if (act === 'remove' && !confirm(BP.fill(text.sure_programme, { name: row.name }))) return;

        const url = base + '/' + row.id;
        (act === 'remove' ? BP.send('DELETE', url) : BP.send('PUT', url, { enabled: act === 'start' })).done(function(response) {
            if (response.removed) {
                window.location = base;
                return;
            }
            show(response.programme);
            BP.toast('success', BP.fill(response.programme.enabled ? text.was_started : text.was_stopped, { name: row.name }));
        }).fail(failed);
    });

    function sendLevels(levels) {
        change('PUT', '/levels', Object.assign({ cheapest_percent: number('#levelCheapest') }, levels), text.saved);
    }
    $('#levelsForm').on('submit', function(event) {
        event.preventDefault();
        const levels = { me: {}, te: {} };
        // A cheapest price changed here moves the whole line, so only levels
        // changed by hand as well are sent along.
        const moved = number('#levelCheapest') !== programme.cheapest_percent;
        $('#levelsForm [data-level]').each(function() {
            const before = programme[$(this).data('kind')].find(row => row.level === $(this).data('level')).percent;
            if (!moved || Number($(this).val()) !== before) levels[$(this).data('kind')][$(this).data('level')] = Number($(this).val());
        });
        sendLevels(levels);
    });
    $('#levelsReset').on('click', () => sendLevels({ me: {}, te: {} }));

    function load(id) {
        BP.send('GET', base + '/' + id).done(response => show(response.programme)).fail(failed);
    }
    const asked = Number(new URLSearchParams(window.location.search).get('programme'));
    showList();
    load((list.find(row => row.id === asked) || list.find(row => row.enabled) || list[0]).id);
});
</script>
@endpush
