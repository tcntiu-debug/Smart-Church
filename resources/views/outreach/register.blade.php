@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header">
            <h5>Register Convert</h5>
        </div>
        <div class="card-body">
            <form id="outreach-form" method="POST" action="{{ route('outreach.store') }}">
                @csrf
                <div id="error-message" class="alert alert-danger" style="display:none;"></div>

                {{-- The deploy creates `outreaches` through `app:sync-schema`; until
                     that has run the page still renders (OutreachController::index)
                     but nothing can be saved, so say why and disable the button. --}}
                @if(! $schemaReady)
                <div class="alert alert-warning" id="schema-not-ready">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>The outreach register is not ready on this server yet.</strong>
                    The <code>outreaches</code> table has not been created, so converts cannot be saved.
                    An administrator needs to run <code>php artisan app:sync-schema</code> once.
                </div>
                @endif

                {{-- The church member capturing the convert. The form does not ask
                     for these two: OutreachController::store() writes them from the
                     signed-in member, so a convert is always credited to whoever
                     evangelised them. Shown here only so it is clear what is being
                     saved alongside the convert. --}}
                <div class="alert alert-info mb-3">
                    <i class="fas fa-user-check"></i>
                    <strong>Capturing as:</strong> {{ $capturedByName }}
                    @if($capturedByPhone)
                        &middot; {{ $capturedByPhone }}
                    @endif
                    <div class="small">Your name and contact number are saved with this convert automatically.</div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="evangelism_date">Date of evangelism <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="evangelism_date" name="evangelism_date"
                               value="{{ old('evangelism_date', now()->toDateString()) }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="outreach_location">Location where evangelism/outreach took place <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="outreach_location" name="outreach_location"
                               placeholder="e.g. Ikorodu Garage" value="{{ old('outreach_location') }}" required>
                    </div>
                </div>

                <div class="admin-section-divider">
                    <span><b>Person Contacted</b></span>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="contact_name">Name of person contacted during evangelism or outreach <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="contact_name" name="contact_name"
                               placeholder="Full name" value="{{ old('contact_name') }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="contact_phone">Phone number of person contacted <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" id="contact_phone" name="contact_phone"
                               placeholder="08012345678" value="{{ old('contact_phone') }}" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="response_category">Response or category of the person <span class="text-danger">*</span></label>
                        <select class="form-control" id="response_category" name="response_category" required>
                            <option value="">select</option>
                            @foreach($responseCategories as $value => $label)
                                <option value="{{ $value }}" @if(old('response_category') === $value) selected @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="contact_address">Specific area or address of the person <small>(if different from outreach location)</small></label>
                        <input type="text" class="form-control" id="contact_address" name="contact_address"
                               placeholder="Area / address" value="{{ old('contact_address') }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label for="additional_information">Is there any other information you want us to know?</label>
                        <textarea class="form-control" id="additional_information" name="additional_information"
                                  placeholder="Anything else the follow-up team should know" rows="3">{{ old('additional_information') }}</textarea>
                    </div>
                </div>

                <button type="submit" id="submit-btn" class="btn btn-primary w-100 mt-3" @if(! $schemaReady) disabled @endif>
                    <span id="loading-spinner" style="display:none;"><i class="fas fa-spinner fa-spin"></i> Registering...</span>
                    <span id="btn-text">SUBMIT</span>
                </button>

                <p class="mb-0 mt-3 text-center">
                    <a class="btn-link" href="{{ route('home') }}">Home</a>
                </p>
            </form>
        </div>
    </div>

    {{-- What this member already captured: the proof the record landed in
         `outreaches`, and the list a follow-up conversation starts from. --}}
    @if($captures->isNotEmpty())
    <div class="card mt-3">
        <div class="card-header">
            <h5>Your recent converts</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Person contacted</th>
                            <th>Phone</th>
                            <th>Response</th>
                            <th>Location</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($captures as $capture)
                        <tr>
                            <td>{{ $capture->evangelism_date ? $capture->evangelism_date->format('M d, Y') : '—' }}</td>
                            <td>{{ $capture->contact_name }}</td>
                            <td>{{ $capture->contact_phone ?: '—' }}</td>
                            <td>{{ $capture->response_label }}</td>
                            <td>{{ $capture->outreach_location }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>

<style>
    .admin-section-divider {
        width: 100%;
        text-align: center;
        border-bottom: 1px solid #ccc;
        line-height: 0.1em;
        margin: 20px 0 30px;
    }
    .admin-section-divider span {
        background: #fff;
        padding: 0 10px;
        color: #555;
        font-size: 0.9em;
    }

    /* ---- Dark mode twin (see docs/DISPLAY-MODE.md) -----------------------
       The divider pill is painted white while style.css forces the <b> label
       to #fff, so the pill must follow the card surface to stay readable.
       Palette: surface #252851, border #242750, muted #b9bcd8. */
    .ms-dark-theme .admin-section-divider {
        border-bottom-color: #242750;
    }
    .ms-dark-theme .admin-section-divider span {
        background: #252851;
        color: #b9bcd8;
    }
</style>
@endsection

@push('scripts')
<script>
$(function () {
    // jQuery and Bootstrap are already on the page (layouts/app.blade.php), so
    // this only has to post the form and report the result.
    $('#outreach-form').on('submit', function (e) {
        e.preventDefault();

        $('#error-message').hide();

        $('#loading-spinner').show();
        $('#btn-text').hide();
        $('#submit-btn').prop('disabled', true);

        $.ajax({
            url: '{{ route("outreach.store") }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function (response) {
                if (response.success) {
                    // The green confirmation is flashed by the controller and
                    // rendered by the layout, so the page goes back to the form -
                    // where the new convert is now first in "Your recent converts".
                    window.location.href = response.redirect || '{{ route('outreach.index') }}';
                }
            },
            error: function (xhr) {
                var errorMsg = 'An error occurred. Please try again.';

                if (xhr.responseJSON && xhr.responseJSON.message) {
                    if (typeof xhr.responseJSON.message === 'object') {
                        errorMsg = Object.values(xhr.responseJSON.message).join(', ');
                    } else {
                        errorMsg = xhr.responseJSON.message;
                    }
                }

                $('#error-message').html(errorMsg).fadeIn();
                $('html, body').animate({ scrollTop: $('#error-message').offset().top - 100 }, 'slow');
            },
            complete: function () {
                $('#loading-spinner').hide();
                $('#btn-text').show();
                $('#submit-btn').prop('disabled', false);
            }
        });
    });
});
</script>
@endpush
