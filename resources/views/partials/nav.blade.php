@php
$member_role = session('member_role', 'Guest');
$user_departments = session('department_name', '[]');
$user_departments = json_decode($user_departments, true) ?: [];
$church_type_id = session('church_type_id', '');
$lead_of_dept = session('lead_of_dept', '');
$lead_church_type_ids = session('lead_of_church_type', '');
$userIsHODOrLead = session('userIsHODOrLead', false);

// /celebrations arrived after this server's route cache may have been baked, and
// route() throws RouteNotFoundException on a name the cached table does not know.
// This sidebar is on every signed-in page, so an unknown name cost the whole page
// for every non-staff role while a Super User (who is sent to the staff list) saw
// nothing wrong. Ask first, and drop the row instead - same guard as the push
// block in layouts/app.blade.php (docs/CPANEL-DEPLOYMENT.md section 6).
$hasCelebrations = \Illuminate\Support\Facades\Route::has('birthdays.celebrations');
@endphp

{{-- One rule for every @if below: the Super User passes all of them. They are
     the role above the rest, so whatever a menu offers another role it offers
     them too (enforced by tests/Feature/SuperUserAccessTest.php). The single
     exception is the members' birthday list (/celebrations): a Super User reads
     the staff list (/birthdays) instead. --}}

<aside id="ms-side-nav" class="side-nav fixed ms-aside-scrollable ms-aside-left">
  {{-- Close control carried by the panel itself: on phones the navbar toggler
       sits behind the open 255px panel, so without this there is no way out.
       It reuses the theme's `.ms-toggler` slideLeft contract (see
       public/assets/js/framework.js), the same one the navbar button and the
       backdrop in layouts/app drive - no script of its own. --}}
  <button type="button"
          class="ms-aside-close ms-toggler"
          data-target="#ms-side-nav"
          data-toggle="slideLeft"
          aria-controls="ms-side-nav"
          aria-label="Close menu"
          title="Close menu">
    <i class="fas fa-times" aria-hidden="true"></i>
  </button>

  <div class="logo-sn ms-d-block-lg">
    <a class="pl-0 ml-0 text-center" href="{{ url('/mytask') }}">
      <img src="{{ asset('assets/img/tiupix/tiupix-logo.png') }}" alt="logo">
    </a>
  </div>

  <ul class="accordion ms-main-aside fs-14" id="side-nav-accordion">

    <!-- DASHBOARD (Visible to all logged-in users) -->
    <li class="menu-item">
      <a href="{{ route('home') }}"><span><i class="fas fa-home fs-16"></i>Dashboard</span></a>
    </li>

    <!-- MY BOX -->
    <li class="menu-item">
      <a href="#" class="has-chevron" data-toggle="collapse" data-target="#my_box">
        <span><i class="fas fa-inbox fs-16"></i>My Box</span>
      </a>
      <ul id="my_box" class="collapse" data-parent="#side-nav-accordion">
        <li><a href="{{ url('/profile') }}">Profile</a></li>
        <li><a href="{{ url('/mtouchpoint') }}">My SubGroup</a></li>
        <li><a href="{{ route('child-ceremony.index') }}">Child Ceremony</a></li>
        <li><a href="{{ url('/gallery') }}">Photos</a></li>
        {{-- Everyone else reads the birthdays on the members' list; staff have
             the same list under Welcome Center, without the reminder status
             either way (BirthdayController::canManageReminders). --}}
        @unless(in_array($member_role, \App\Http\Controllers\BirthdayController::STAFF_ROLES, true))
          @if($hasCelebrations)
          <li><a href="{{ route('birthdays.celebrations') }}">Birthdays</a></li>
          @endif
        @endunless
      </ul>
    </li>

    <!-- Week List -->
    {{-- The same five roles WeekListController::index() admits; Super User was
         missing here, so the one role that may see everything had no menu to
         /weeklist. --}}
    @if(in_array($member_role, ['Super User', 'Worker', 'Admin', 'Admins', 'Workers']))
    <li class="menu-item">
      <a href="{{ url('/weeklist') }}"><span><i class="fas fa-users"></i>Week List</span></a>
    </li>
    @endif

    <!-- HOD-Lead View (New Version) -->
    @if($member_role == "Super User" || $member_role == "Admin" || $userIsHODOrLead)
      <li class="menu-item">
        <a href="#" class="has-chevron" data-toggle="collapse" data-target="#my_lead">
          <span><i class="fas fa-user-tie fs-16"></i>HOD-Lead View</span>
        </a>
        <ul id="my_lead" class="collapse" data-parent="#side-nav-accordion">
          <li><a href="{{ url('/lead/department') }}">Department View</a></li>
          <li><a href="{{ url('/lead/house-fellowship') }}">House Fellowship View</a></li>
          <li><a href="{{ url('/lead/cluster') }}">Cluster View</a></li>
          <li><a href="{{ url('/ftlead') }}">First Timers View</a></li>
        </ul>
      </li>
    @endif

    <!-- Welcome Center -->
    @if($member_role == "Super User" || $member_role == "Admin" || (in_array('28', $user_departments) && $member_role == "Worker"))
    <li class="menu-item">
      <a href="#" class="has-chevron" data-toggle="collapse" data-target="#welcome_center">
        <span><i class="fas fa-heart fs-16"></i>Welcome Center</span>
      </a>
      <ul id="welcome_center" class="collapse" data-parent="#side-nav-accordion">
        <li><a href="{{ url('/birthdays') }}">Birthdays</a></li>
        <li><a href="{{ url('/admin-announcements') }}">Announcements</a></li>
        <li><a href="{{ route('child-ceremony.admin') }}">Child Ceremony Requests</a></li>
      </ul>
    </li>
    @endif

    <!-- Marketplace -->
    <li class="menu-item">
      <a href="#" class="has-chevron" data-toggle="collapse" data-target="#marketplace_menu">
        <span><i class="fas fa-store fs-16"></i>Marketplace</span>
      </a>
      <ul id="marketplace_menu" class="collapse">
        <li><a href="{{ url('/my-business') }}">My Business</a></li>
        <li><a href="{{ url('/purchase') }}">Purchase</a></li>
      </ul>
    </li>

    <!-- Shared Resource -->
    <li class="menu-item">
      <a href="#" class="has-chevron" data-toggle="collapse" data-target="#resource_menu">
        <span><i class="fas fa-folder fs-16"></i>Shared Resource</span>
      </a>
      <ul id="resource_menu" class="collapse">
        {{-- route() and not url('/public'): /public is the folder that holds
             index.php, so on the live hosts that URL answers with the login page
             (see the comment on the route in routes/web.php). --}}
        <li><a href="{{ route('resources.public') }}">Public</a></li>
        <li><a href="{{ url('/private') }}">Private</a></li>
      </ul>
    </li>

    <!-- TRACKING & INTEGRATION -->
    @if($member_role == "Super User" || $member_role == "Admin" || (in_array('23', $user_departments) && ($member_role == "Worker") || $member_role == "Lead"))
    <li class="menu-item">
      <a href="#" class="has-chevron" data-toggle="collapse" data-target="#tracking_integration">
        <span><i class="fas fa-chart-line fs-16"></i>Tracking-Integration</span>
      </a>
      <ul id="tracking_integration" class="collapse">
        <li><a href="{{ route('my-tasks.index') }}">My Task</a></li>
        <li><a href="{{ url('/ft-register') }}">Register First Timer</a></li>
        <li><a href="{{ url('/outreach') }}">Register Convert</a></li>
        <li class="menu-item">
          <a href="#" id="airtimeTopupBtn">
            <span>Airtime Topup</span>
          </a>
        </li>
        @if($member_role == "Lead" || $member_role == "Admin" || $member_role == "Super User")
        <li><a href="{{ url('/pending-tasks') }}">Task Reminder</a></li>
        <li><a href="{{ url('/fview') }}">First Timer View</a></li>
        <li><a href="{{ url('/fthangout') }}">Hangout Data</a></li>
        @endif
        {{-- The history of released first timers (last guide, last task, last
             comment) used to be a button on /weeklist. It lives here because it
             is a tracking report, not part of the weekly call list. Same roles as
             WeekListController::guideHistory(), which refuses everybody else. --}}
        @if(in_array($member_role, ['Admin', 'Admins', 'Super User']))
        <li><a href="{{ route('weeklist.guide-history') }}">Guide History</a></li>
        @endif
      </ul>
    </li>
    @endif

    <!-- CHILDREN ADMIN (Super User, Admin, or Children Church Teachers - dept 11) -->
    @if($member_role == "Super User" || $member_role == "Admin" || in_array('11', $user_departments))
    <li class="menu-item">
      <a href="#" class="has-chevron" data-toggle="collapse" data-target="#children_admin">
        <span><i class="fas fa-child fs-16"></i>Children Admin</span>
      </a>
      <ul id="children_admin" class="collapse">
        <li><a href="{{ url('/children-church') }}">Children Check-in</a></li>
        <li><a href="{{ route('children-church.manage') }}">Children Records</a></li>
      </ul>
    </li>
    @endif

    <!-- ADMIN ONLY MENUS -->
    @if($member_role == "Super User" || $member_role == "Admin")
    <hr>

    <!-- ADMIN CONSOLE -->
    <li class="menu-item">
      <a href="#" class="has-chevron" data-toggle="collapse" data-target="#admin_console_1">
        <span><i class="fas fa-user-shield fs-16"></i>Admin Console</span>
      </a>
      <ul id="admin_console_1" class="collapse">
        <li><a href="{{ url('/fviewupdate') }}">First Timers Update</a></li>
        <li><a href="{{ url('/outreach-data') }}">Convert Data</a></li>
        <li><a href="{{ url('/mview') }}">Member View</a></li>
        <li><a href="{{ url('/mregister') }}">Member Register</a></li>
        <li><a href="{{ url('/prayer-suggestion-list') }}">Prayer/Suggestion</a></li>
        <li><a href="{{ route('admin.assignments.drag-drop') }}">Assign First Timer</a></li>
        <li><a href="{{ url('/aoverview') }}">Task Overview</a></li>
        <li><a href="{{ url('/airtime_admin') }}">Credit History</a></li>
        {{-- Reminder status belongs to the Super User alone. An Admin reads this
             console too, so the row is hidden from them: the URL is refused for
             them anyway (BirthdayController::canViewReminderStatus) and a link
             that only ever answers "Access Denied" should not be offered. --}}
        @if($member_role === "Super User")
        <li><a href="{{ route('birthdays.status') }}">Reminder Status</a></li>
        @endif
      </ul>
    </li>

    <!-- ANALYTICS & MAPS -->
    <li class="menu-item">
      <a href="#" class="has-chevron" data-toggle="collapse" data-target="#analytics_maps">
        <span><i class="fas fa-map-marked-alt fs-16"></i>Analytics & Maps</span>
      </a>
      <ul id="analytics_maps" class="collapse">
        <li><a href="{{ url('/report-barcharts') }}">Bar Charts Report</a></li>
        <li><a href="{{ url('/report-piecharts') }}">Pie Charts Report</a></li>
        <li><a href="{{ url('/department-view') }}">Department List</a></li>
        <li><a href="{{ url('/attendance-analysis') }}">Attendance Analysis</a></li>
        <li><a href="{{ url('/map-view') }}">Community Map</a></li>
      </ul>
    </li>

    <!-- SETTINGS & CONFIG -->
    <li class="menu-item">
      <a href="#" class="has-chevron" data-toggle="collapse" data-target="#settings_config">
        <span><i class="fas fa-cogs fs-16"></i>Settings & Config</span>
      </a>
      <ul id="settings_config" class="collapse">
        <li><a href="{{ url('/setting') }}">General Settings</a></li>
        <li><a href="{{ url('/etask') }}">Set Weekly Task</a></li>
        <li><a href="{{ url('/group') }}">Subgroup Management</a></li>
        <li><a href="{{ url('/config-departments') }}">Department Config</a></li>
        <li><a href="{{ url('/config-community') }}">Community Config</a></li>
        <li><a href="{{ url('/admin-marketplace') }}">Marketplace Admin</a></li>
        <li><a href="{{ url('/manage-resources') }}">Manage Resources</a></li>
      </ul>
    </li>
    @endif

    <!-- POLICY -->
    <li class="menu-item">
      <a href="#" class="has-chevron" data-toggle="collapse" data-target="#policy_menu">
        <span><i class="fas fa-user-secret fs-16"></i>Policy</span>
      </a>
      <ul id="policy_menu" class="collapse">
        <li><a href="{{ url('/privacy-policy') }}">Privacy Policy</a></li>
        <li><a href="{{ url('/data-policy') }}">Data Use Policy</a></li>
      </ul>
    </li>

    <!-- DISPLAY MODE (dark / light) -->
    @include('partials.theme-toggle', ['variant' => 'sidebar'])

    <!-- LOGOUT -->
    <li class="menu-item">
      <form method="POST" action="{{ route('logout') }}" id="logout-form" style="display: inline;">
        @csrf
        <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
          <span><i class="fas fa-sign-out-alt"></i>Log Out</span>
        </a>
      </form>
    </li>
  </ul>
</aside>

<!-- Airtime Topup Modal -->
<div id="airtimeModalContainer" style="display:none;">
    <div class="modal fade" id="airtimeModal" tabindex="-1" role="dialog" aria-labelledby="airtimeModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="airtimeModalLabel">Airtime Topup Available 7am-6pm</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>You will be credited with <strong>N200</strong> airtime.</p>
                    <p>This may take a few minutes. Only one request per week is allowed.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="confirmAirtimeBtn">Continue</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    function initAirtimeFeature() {
        if (typeof jQuery === 'undefined' || typeof jQuery.fn.modal === 'undefined') {
            setTimeout(initAirtimeFeature, 100);
            return;
        }
        
        var $ = jQuery;
        
        var modalContainer = $('#airtimeModalContainer');
        if (modalContainer.length && !$('#airtimeModal').parent().is('body')) {
            modalContainer.children().appendTo('body');
            modalContainer.remove();
        }
        
        $(document).on('click', '#airtimeTopupBtn', function(e) {
            e.preventDefault();
            $('#airtimeModal').modal('show');
        });
        
        $(document).on('click', '#confirmAirtimeBtn', function() {
            var btn = $(this);

            // One post per click. Disabling the button below is too late for a
            // second delegated handler or a click already queued in the same
            // tick: two requests race for the same user/year/week row and the
            // loser is rejected by airtime_history.unique_user_week.
            if (btn.prop('disabled')) {
                return;
            }

            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');
            $.ajax({
                url: '{{ url("/airtime-request") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}'
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        alert(response.message);
                        $('#airtimeModal').modal('hide');
                        return;
                    }

                    // A repeat is explained by the server ("... on Mon, 19 Oct
                    // 2026 at 10:15 AM"), so it is not an error: the request it
                    // names already went through. Only a real fault gets the
                    // "Error:" prefix.
                    alert(response.already_requested ? response.message : 'Error: ' + response.message);

                    if (response.already_requested) {
                        $('#airtimeModal').modal('hide');
                    }
                },
                error: function() {
                    alert('Server error. Please try again.');
                },
                complete: function() {
                    btn.prop('disabled', false).html('Continue');
                }
            });
        });
    }
    
    initAirtimeFeature();
})();
</script>