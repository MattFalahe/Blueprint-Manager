@extends('web::layouts.grids.12')

@section('title', trans('blueprint-manager::common.blueprint_library'))
@section('page_header', trans('blueprint-manager::common.blueprint_library'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/blueprint-manager/css/blueprint-manager.css') }}?v=4">
@endpush



@section('full')
<div class="blueprint-manager-wrapper">

<div class="container-fluid">
    <div class="row">
        <div class="col-12">

            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-book"></i>
                        {{ trans('blueprint-manager::common.blueprint_library') }}
                    </h3>
                </div>
                <div class="card-body">

                    {{-- Info Banner --}}
                    <div class="info-banner">
                        <i class="fas fa-info-circle"></i>
                        <strong>About Blueprint Library:</strong>
                        View your corporation's blueprints organized by the categories you configured in Settings.
                        Click on any blueprint to see detailed information including locations and research status.
                    </div>

                    @if($corporations->isEmpty())
                    <div class="warning-banner">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>No Blueprints Found:</strong>
                        No corporations with blueprints were found, or container configurations haven't been set up yet.
                        Go to <a href="{{ route('blueprint-manager.settings') }}">Settings</a> to configure blueprint containers.
                    </div>
                    @else

                    {{-- Filters --}}
                    <div class="library-filters">
                        <div class="filter-row">
                            <div class="filter-item">
                                <label for="corporationSelect">{{ trans('blueprint-manager::common.corporation') }}</label>
                                <select id="corporationSelect" class="form-control">
                                    <option value="">-- {{ trans('blueprint-manager::common.select_corporation') }} --</option>
                                    @foreach($corporations as $corp)
                                    <option value="{{ $corp->corporation_id }}">{{ $corp->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="filter-item">
                                <label for="categorySelect">{{ trans('blueprint-manager::common.category') }}</label>
                                <select id="categorySelect" class="form-control" disabled>
                                    <option value="">-- {{ trans('blueprint-manager::common.all_categories') }} --</option>
                                </select>
                            </div>
                            <div class="filter-item" style="flex: 0;">
                                <button type="button" class="btn btn-bp-primary" id="loadBlueprintsBtn" disabled>
                                    <i class="fas fa-sync"></i> {{ trans('blueprint-manager::common.refresh') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Blueprints Table --}}
                    <div class="table-responsive">
                        <table id="blueprintsTable" class="table table-striped table-hover" style="width:100%">
                            <thead>
                                <tr>
                                    <th>{{ trans('blueprint-manager::common.blueprint') }}</th>
                                    <th>{{ trans('blueprint-manager::common.category') }}</th>
                                    <th>{{ trans('blueprint-manager::common.type') }}</th>
                                    <th>{{ trans('blueprint-manager::common.quantity') }}</th>
                                    <th>{{ trans('blueprint-manager::common.me') }}</th>
                                    <th>{{ trans('blueprint-manager::common.te') }}</th>
                                    <th>{{ trans('blueprint-manager::common.runs') }}</th>
                                    <th>{{ trans('blueprint-manager::common.status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="8" class="text-center text-muted">
                                        <i class="fas fa-info-circle"></i> {{ trans('blueprint-manager::common.select_corporation') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    @endif

                </div>
            </div>

        </div>
    </div>
</div>

{{-- Blueprint Details Modal --}}
<div class="modal fade blueprint-manager-wrapper" id="blueprintDetailsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-clipboard-list"></i>
                    <span id="modalBlueprintName">Blueprint Details</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="blueprintDetailsContent">
                    <div class="text-center">
                        <i class="fas fa-spinner fa-spin fa-2x"></i>
                        <p>{{ trans('blueprint-manager::common.loading') }}</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ trans('blueprint-manager::common.close') }}</button>
            </div>
        </div>
    </div>
</div>

</div>
@endsection

@push('javascript')
<script>
$(document).ready(function() {
    // Bootstrap puts the backdrop on <body>; a dialog left inside SeAT's
    // content wrapper can end up under it and take no clicks. Each dialog
    // carries the wrapper class itself, so its styles survive the move.
    $('.blueprint-manager-wrapper .modal').on('show.bs.modal', function() {
        if (!$(this).parent().is('body')) {
            $(this).appendTo('body');
        }
    });

    let blueprintsTable;
    let selectedCorporationId = null;
    let selectedCategory = null;

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.toString().replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    // Initialize DataTable (empty initially)
    blueprintsTable = $('#blueprintsTable').DataTable({
        data: [],
        columns: [
            { data: 'type_name' },
            { data: 'category' },
            { data: 'is_bpo' },
            { data: 'quantity' },
            { data: 'me_stats' },
            { data: 'te_stats' },
            { data: 'runs' },
            { data: 'research' }
        ],
        order: [[0, 'asc']],
        pageLength: 25,
        responsive: true,
        columnDefs: [
            {
                targets: 2, // Type column
                render: function(data, type, row) {
                    if (type === 'display') {
                        return data ? '<span class="badge badge-bpo">BPO</span>' : '<span class="badge badge-bpc">BPC</span>';
                    }
                    return data ? 'BPO' : 'BPC';
                }
            },
            {
                targets: 1, // Category column
                render: function(data, type, row) {
                    if (type === 'display') {
                        return '<span class="category-badge">' + escapeHtml(data) + '</span>';
                    }
                    return data;
                }
            },
            {
                targets: 3, // Quantity column
                render: function(data, type, row) {
                    if (type === 'display') {
                        let html = '<span class="quantity-badge">' + data + '</span>';
                        if (row.locations > 1) {
                            html += ' <small class="text-muted">(' + row.locations + ' locations)</small>';
                        }
                        return html;
                    }
                    return data;
                }
            },
            {
                targets: 4, // ME stats column
                render: function(data, type, row) {
                    if (type === 'display') {
                        if (row.me_min === row.me_max) {
                            return '<span class="stat-badge"><i class="fas fa-cog"></i> ' + row.me_min + '</span>';
                        } else {
                            return '<span class="stat-badge"><i class="fas fa-cog"></i> ' + row.me_min + '-' + row.me_max + ' (avg: ' + row.me_avg + ')</span>';
                        }
                    }
                    return row.me_avg;
                }
            },
            {
                targets: 5, // TE stats column
                render: function(data, type, row) {
                    if (type === 'display') {
                        if (row.te_min === row.te_max) {
                            return '<span class="stat-badge"><i class="fas fa-clock"></i> ' + row.te_min + '</span>';
                        } else {
                            return '<span class="stat-badge"><i class="fas fa-clock"></i> ' + row.te_min + '-' + row.te_max + ' (avg: ' + row.te_avg + ')</span>';
                        }
                    }
                    return row.te_avg;
                }
            },
            {
                targets: 6, // Runs column
                render: function(data, type, row) {
                    if (type === 'display') {
                        if (row.is_bpo) {
                            return '<span class="text-muted">-</span>';
                        } else if (data && data.length > 0) {
                            return '<span class="stat-badge">' + data.join(', ') + '</span>';
                        } else {
                            return '<span class="text-muted">N/A</span>';
                        }
                    }
                    return data;
                }
            },
            {
                targets: 7, // Research column
                render: function(data, type, row) {
                    if (type === 'display') {
                        if (row.has_research) {
                            return '<span class="research-indicator"><i class="fas fa-flask"></i> In Research</span>';
                        }
                        return '<span class="text-muted">-</span>';
                    }
                    return row.has_research ? 'In Research' : '';
                }
            }
        ],
        createdRow: function(row, data, dataIndex) {
            $(row).addClass('clickable-row');
            $(row).attr('data-type-id', data.type_id);
        }
    });

    // Corporation selector change
    $('#corporationSelect').on('change', function() {
        selectedCorporationId = $(this).val();
        
        if (selectedCorporationId) {
            $('#categorySelect').prop('disabled', false);
            $('#loadBlueprintsBtn').prop('disabled', false);
            loadCategories();
            loadBlueprints();
        } else {
            $('#categorySelect').prop('disabled', true).html('<option value="">-- {{ trans('blueprint-manager::common.all_categories') }} --</option>');
            $('#loadBlueprintsBtn').prop('disabled', true);
            blueprintsTable.clear().draw();
            updateTableMessage('{{ trans('blueprint-manager::common.select_corporation') }}');
        }
    });

    // Category selector change
    $('#categorySelect').on('change', function() {
        selectedCategory = $(this).val();
        if (selectedCorporationId) {
            loadBlueprints();
        }
    });

    // Refresh button
    $('#loadBlueprintsBtn').on('click', function() {
        if (selectedCorporationId) {
            loadBlueprints();
        }
    });

    // Load categories for selected corporation
    function loadCategories() {
        $.ajax({
            url: '{{ route('blueprint-manager.library.categories', '') }}/' + selectedCorporationId,
            method: 'GET',
            success: function(response) {
                if (response.success) {
                    let html = '<option value="">-- {{ trans('blueprint-manager::common.all_categories') }} --</option>';
                    $.each(response.categories, function(category, count) {
                        const safe = escapeHtml(category);
                        html += '<option value="' + safe + '">' + safe + ' (' + escapeHtml(count) + ')</option>';
                    });
                    $('#categorySelect').html(html);
                }
            },
            error: function() {
                showAlert('danger', 'Failed to load categories');
            }
        });
    }

    // Load blueprints
    function loadBlueprints() {
        const btn = $('#loadBlueprintsBtn');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> {{ trans('blueprint-manager::common.loading') }}');
        
        updateTableMessage('{{ trans('blueprint-manager::common.loading') }}');

        $.ajax({
            url: '{{ route('blueprint-manager.library.data', '') }}/' + selectedCorporationId,
            method: 'GET',
            data: { category: selectedCategory || '' },
            success: function(response) {
                if (response.success) {
                    blueprintsTable.clear();
                    if (response.data.length > 0) {
                        blueprintsTable.rows.add(response.data).draw();
                    } else {
                        updateTableMessage('{{ trans('blueprint-manager::common.no_blueprints') }}');
                    }
                } else {
                    showAlert('danger', response.message);
                    updateTableMessage('Error loading blueprints');
                }
            },
            error: function(xhr) {
                const errorMsg = xhr.responseJSON?.message || 'Failed to load blueprints';
                showAlert('danger', errorMsg);
                updateTableMessage('Error loading blueprints');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-sync"></i> {{ trans('blueprint-manager::common.refresh') }}');
            }
        });
    }

    // Update table message
    function updateTableMessage(message) {
        blueprintsTable.clear().draw();
        $('#blueprintsTable tbody').html(
            '<tr><td colspan="8" class="text-center text-muted"><i class="fas fa-info-circle"></i> ' + escapeHtml(message) + '</td></tr>'
        );
    }

    // Row click - show details
    $('#blueprintsTable tbody').on('click', 'tr.clickable-row', function() {
        const typeId = $(this).data('type-id');
        const typeName = $(this).find('td:first').text();
        
        if (typeId && selectedCorporationId) {
            showBlueprintDetails(typeId, typeName);
        }
    });

    // Show blueprint details modal
    function showBlueprintDetails(typeId, typeName) {
        $('#modalBlueprintName').text(typeName);
        $('#blueprintDetailsContent').html(
            '<div class="text-center"><i class="fas fa-spinner fa-spin fa-2x"></i><p>{{ trans('blueprint-manager::common.loading') }}</p></div>'
        );
        $('#blueprintDetailsModal').modal('show');

        $.ajax({
            url: '{{ route('blueprint-manager.library.details', ['', '']) }}/' + selectedCorporationId + '/' + typeId,
            method: 'GET',
            success: function(response) {
                if (response.success) {
                    renderBlueprintDetails(response);
                } else {
                    $('#blueprintDetailsContent').html(
                        '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> ' + escapeHtml(response.message) + '</div>'
                    );
                }
            },
            error: function(xhr) {
                const errorMsg = xhr.responseJSON?.message || 'Failed to load details';
                $('#blueprintDetailsContent').html(
                    '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> ' + escapeHtml(errorMsg) + '</div>'
                );
            }
        });
    }

    // Render blueprint details
    function renderBlueprintDetails(data) {
        let html = '';

        // Research jobs section
        if (data.research_jobs && data.research_jobs.length > 0) {
            html += '<div class="location-group">';
            html += '<div class="location-header"><i class="fas fa-flask"></i> Active Research Jobs</div>';
            data.research_jobs.forEach(function(job) {
                const progress = Number(job.progress) || 0;
                html += '<div class="blueprint-item">';
                html += '<strong>' + escapeHtml(job.activity) + ':</strong> ' + escapeHtml(job.description) + '<br>';
                html += '<small>Time Remaining: ' + escapeHtml(job.time_remaining) + '</small>';
                html += '<div class="research-progress">';
                html += '<div class="research-progress-bar" style="width: ' + progress + '%">' + progress + '%</div>';
                html += '</div>';
                html += '</div>';
            });
            html += '</div>';
        }

        // Locations section
        html += '<h6>Locations (' + data.locations.length + ')</h6>';
        data.locations.forEach(function(location) {
            html += '<div class="location-group">';
            html += '<div class="location-header">';
            html += '<i class="fas fa-box"></i> ' + escapeHtml(location.container_name);
            html += ' <span class="badge badge-secondary ml-2">' + escapeHtml(location.quantity) + ' blueprints</span>';
            html += '</div>';

            location.blueprints.forEach(function(bp) {
                html += '<div class="blueprint-item">';
                html += '<div class="stats-group">';
                html += '<span class="stat-badge"><i class="fas fa-cog"></i> ME: ' + escapeHtml(bp.material_efficiency) + '</span>';
                html += '<span class="stat-badge"><i class="fas fa-clock"></i> TE: ' + escapeHtml(bp.time_efficiency) + '</span>';
                if (bp.runs !== -1) {
                    html += '<span class="stat-badge"><i class="fas fa-redo"></i> Runs: ' + escapeHtml(bp.runs) + '</span>';
                }
                html += '<span class="stat-badge"><i class="fas fa-layer-group"></i> Qty: ' + escapeHtml(bp.quantity) + '</span>';
                html += '</div>';
                html += '</div>';
            });
            html += '</div>';
        });

        $('#blueprintDetailsContent').html(html);
    }

    // Helper function to show alerts
    function showAlert(type, message) {
        const alert = $('<div class="alert alert-' + type + ' alert-dismissible fade show" role="alert">' +
            '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-triangle') + '"></i> ' +
            escapeHtml(message) +
            '<button type="button" class="close" data-dismiss="alert" aria-label="Close">' +
            '<span aria-hidden="true">&times;</span>' +
            '</button>' +
            '</div>');
        
        $('.container-fluid').prepend(alert);
        
        // Auto-dismiss after 5 seconds
        setTimeout(function() {
            alert.fadeOut(function() {
                $(this).remove();
            });
        }, 5000);
    }
});
</script>
@endpush
