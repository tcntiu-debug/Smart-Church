@extends('layouts.app')

@section('content')
@php
    // Badge colour per response, so the list reads at a glance.
    $badges = [
        'new_convert' => 'success',
        'interested' => 'info',
        'follow_up' => 'warning',
        'other' => 'secondary',
    ];
@endphp

<div class="ms-panel">
    <div class="ms-panel-header">
        <h6>CONVERT DATA (EVANGELISM / OUTREACH)</h6>
    </div>
    <div class="ms-panel-body">
        @if(! $schemaReady)
            <div class="alert alert-warning mb-0">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>The outreach register is not ready on this server yet.</strong>
                The <code>outreaches</code> table has not been created, so there is nothing to list.
                An administrator needs to run <code>php artisan app:sync-schema</code> once.
            </div>
        @else
        <div class="d-flex flex-wrap align-items-center mb-3 gap-2">
            <button id="download-csv" class="btn btn-primary">Download CSV</button>
            <form id="convert-filter-form" class="d-flex flex-wrap align-items-start" method="GET" action="{{ route('admin.outreach-data') }}">
                <div class="col-md-3">
                    <label for="search" class="form-label">Search</label>
                    <input type="search" name="search" id="search" class="form-control" value="{{ $search ?? '' }}" placeholder="Person, phone, location or member" autocomplete="off">
                    <small class="form-text text-muted">Results update as you type.</small>
                </div>
                <div class="col-md-2">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $startDate ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $endDate ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label for="response_filter" class="form-label">Response</label>
                    <select name="response_filter" id="response_filter" class="form-control">
                        <option value="">All Responses</option>
                        @foreach($responseCategories as $key => $label)
                            <option value="{{ $key }}" {{ ($responseFilter ?? '') === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="member_filter" class="form-label">Captured By</label>
                    <select name="member_filter" id="member_filter" class="form-control">
                        <option value="">All Members</option>
                        @foreach($members as $memberName)
                            <option value="{{ $memberName }}" {{ ($memberFilter ?? '') === $memberName ? 'selected' : '' }}>{{ $memberName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1 align-self-end">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
            </form>
            <a href="{{ route('admin.outreach-data') }}" class="btn btn-secondary">Reset</a>
        </div>
        <p class="text-muted small mb-2">
            Every convert is listed. Pick one or both dates to narrow the list to the days the outreach ran.
        </p>
        <div class="table-responsive">
            <table id="convert-listing" class="table table-hover thead-primary w-100">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Date</th>
                        <th>Location</th>
                        <th>Person&nbsp;Contacted</th>
                        <th>Phone</th>
                        <th>Response</th>
                        <th>Area&nbsp;/&nbsp;Address</th>
                        <th>Other&nbsp;Information</th>
                        <th>Captured&nbsp;By</th>
                        <th>Captured&nbsp;By&nbsp;Phone</th>
                        <th>Captured&nbsp;On</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($converts as $convert)
                    @php
                        // Everything the detail modal prints, in one array so the
                        // "Other Information" link and the View button agree.
                        $detail = array_merge(
                            $convert->only([
                                'contact_name', 'contact_phone', 'contact_address', 'additional_information',
                                'outreach_location', 'church_member_name', 'church_member_phone',
                            ]),
                            [
                                'response_label' => $convert->response_label,
                                'evangelism_date' => $convert->evangelism_date
                                    ? $convert->evangelism_date->format('M d, Y') : '',
                                'captured_on' => $convert->created_at
                                    ? $convert->created_at->format('M d, Y h:i A') : '',
                            ]
                        );
                    @endphp
                    <tr>
                        <td>{{ ($converts->currentPage() - 1) * $converts->perPage() + $loop->iteration }}</td>
                        <td>{{ $convert->evangelism_date ? $convert->evangelism_date->format('M d, Y') : '—' }}</td>
                        <td>{{ $convert->outreach_location }}</td>
                        <td>{{ $convert->contact_name }}</td>
                        <td>{{ $convert->contact_phone ?: '—' }}</td>
                        <td>
                            <span class="badge badge-{{ $badges[$convert->response_category] ?? 'secondary' }}">{{ $convert->response_label }}</span>
                        </td>
                        <td>{{ $convert->contact_address ?: '—' }}</td>
                        <td>
                            @if($convert->additional_information)
                                <a href="#" class="open-convert-modal" data-convert="{{ json_encode($detail) }}">
                                    {{ \Illuminate\Support\Str::limit($convert->additional_information, 40) }}
                                </a>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>{{ $convert->church_member_name }}</td>
                        <td>{{ $convert->church_member_phone ?: '—' }}</td>
                        <td>{{ $convert->created_at ? $convert->created_at->format('M d, Y h:i A') : '—' }}</td>
                        <td>
                            <button type="button" class="btn btn-sm btn-info open-convert-modal" data-convert="{{ json_encode($detail) }}">
                                <i class="fas fa-eye"></i> View
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="12" class="text-center text-muted py-3">
                            No convert has been captured for this filter yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-center mt-3">
            {{ $converts->appends(request()->query())->links() }}
        </div>
        @endif
    </div>
</div>

{{-- One modal for the whole table: the row's data-convert JSON fills it, so the
     page does not carry a hidden modal per convert. --}}
<div class="modal fade" id="convertDetailModal" tabindex="-1" role="dialog" aria-labelledby="convertDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="convertDetailLabel">Convert details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <dl class="row mb-0 convert-detail">
                    <dt class="col-sm-4">Date of evangelism</dt>
                    <dd class="col-sm-8" data-field="evangelism_date"></dd>

                    <dt class="col-sm-4">Location</dt>
                    <dd class="col-sm-8" data-field="outreach_location"></dd>

                    <dt class="col-sm-4">Person contacted</dt>
                    <dd class="col-sm-8" data-field="contact_name"></dd>

                    <dt class="col-sm-4">Phone</dt>
                    <dd class="col-sm-8" data-field="contact_phone"></dd>

                    <dt class="col-sm-4">Response</dt>
                    <dd class="col-sm-8" data-field="response_label"></dd>

                    <dt class="col-sm-4">Area / address</dt>
                    <dd class="col-sm-8" data-field="contact_address"></dd>

                    <dt class="col-sm-4">Other information</dt>
                    <dd class="col-sm-8 convert-detail-text" data-field="additional_information"></dd>

                    <dt class="col-sm-4">Captured by</dt>
                    <dd class="col-sm-8" data-field="church_member_name"></dd>

                    <dt class="col-sm-4">Captured by phone</dt>
                    <dd class="col-sm-8" data-field="church_member_phone"></dd>

                    <dt class="col-sm-4">Captured on</dt>
                    <dd class="col-sm-8" data-field="captured_on"></dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
    /* Long answers ("Other information") keep their line breaks in the modal. */
    .convert-detail-text {
        white-space: pre-wrap;
        word-break: break-word;
    }
    .convert-detail dt {
        font-weight: 700;
    }
</style>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // ========== AUTO SEARCH WHILE TYPING ==========
        // Same contract as the First Timer View: the table is rendered server
        // side, so the box submits the GET form once typing pauses. The term
        // survives the reload and the caret is put back so typing can continue.
        var searchTimer = null;
        var $filterForm = $('#convert-filter-form');
        var $searchInput = $('#search');
        var lastSearch = $searchInput.val();

        $searchInput.on('input search', function() {
            var term = $(this).val();

            if (term === lastSearch) {
                return;
            }

            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                lastSearch = term;
                $filterForm.trigger('submit');
            }, 500);
        });

        $filterForm.on('submit', function() {
            clearTimeout(searchTimer);
        });

        if (lastSearch !== '' && document.activeElement === document.body) {
            $searchInput.trigger('focus');

            var searchBox = $searchInput.get(0);
            if (searchBox && searchBox.setSelectionRange) {
                try {
                    searchBox.setSelectionRange(lastSearch.length, lastSearch.length);
                } catch (e) {
                    // Some browsers disallow selection on type="search"; focus is enough.
                }
            }
        }

        // ========== DETAIL MODAL ==========
        // The row carries its own JSON; .text() writes it, so nothing a member
        // typed can turn into markup here.
        $(document).on('click', '.open-convert-modal', function(e) {
            e.preventDefault();

            var data = {};

            try {
                data = JSON.parse($(this).attr('data-convert') || '{}');
            } catch (err) {
                data = {};
            }

            var $modal = $('#convertDetailModal');

            $modal.find('[data-field]').each(function() {
                var key = $(this).data('field');
                var value = data[key];

                $(this).text(value === null || value === undefined || value === '' ? '—' : value);
            });

            $modal.modal('show');
        });

        // ========== DOWNLOAD CSV ==========
        // Exports the rows on screen, in the header order, without the Action
        // column - the same behaviour as the First Timer View.
        $('#download-csv').on('click', function() {
            var escapeCsvCell = function(cellData) {
                if (cellData === null || cellData === undefined) return '';
                var cellText = cellData.toString().trim();
                if (cellText.search(/("|,|\n)/g) >= 0) {
                    cellText = '"' + cellText.replace(/"/g, '""') + '"';
                }
                return cellText;
            };

            var csvRows = [];
            var headersToExclude = ['Action'];
            var headers = [];

            $('#convert-listing thead tr th').each(function() {
                var headerText = $(this).text().trim();
                if (headersToExclude.indexOf(headerText) === -1) {
                    headers.push(escapeCsvCell(headerText));
                }
            });
            csvRows.push(headers.join(','));

            $('#convert-listing tbody tr').each(function() {
                // Skip the "nothing captured" row.
                if ($(this).find('td[colspan]').length) {
                    return;
                }

                var rowData = [];
                $(this).find('td, th').each(function(index) {
                    var headerText = $('#convert-listing thead tr th').eq(index).text().trim();
                    if (headersToExclude.indexOf(headerText) === -1) {
                        rowData.push(escapeCsvCell($(this).text().trim()));
                    }
                });
                csvRows.push(rowData.join(','));
            });

            var blob = new Blob([csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
            var link = document.createElement('a');

            link.href = URL.createObjectURL(blob);
            link.download = 'convert-data-' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(link.href);
        });
    });
</script>
@endpush
