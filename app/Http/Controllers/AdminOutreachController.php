<?php

namespace App\Http\Controllers;

use App\Models\Outreach;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * /outreach-data - "Convert Data": the admin list of the converts captured with
 * the Register Convert form on the dashboard.
 *
 * Built like /fview (AdminFirstTimerController::index): the same panel, the same
 * search box and Start / End date filters (here on `evangelism_date`, the date of
 * the outreach), server-side pagination and a client-side CSV download.
 *
 * The columns the church asked for beyond the form are who captured the record:
 * `church_member_name` / `church_member_phone` are written by
 * OutreachController::store() from the member who was signed in, so the list can
 * always name the evangelist.
 */
class AdminOutreachController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * The convert table with its filters.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $memberRole = $user->member_role ?? '';
        $userCampusId = $user->campus_id ?? session('campus_id', 0);

        // Same gate as the First Timer View and the Admin Console row.
        if (! in_array($memberRole, ['Super User', 'Admin'])) {
            return redirect('/mytask')->with('error', 'Access Denied');
        }

        $search = trim((string) $request->get('search', ''));
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $responseFilter = $request->get('response_filter');
        $memberFilter = $request->get('member_filter');

        // The pipeline is SFTP-only: `outreaches` is created by
        // `php artisan app:sync-schema` (daily 03:20 cron or a hand run). Until
        // that has happened the page says so instead of answering 500 with
        // "Base table or view not found" - same guard as OutreachController.
        $schemaReady = Schema::hasTable('outreaches');

        $converts = collect();
        $members = collect();

        if ($schemaReady) {
            $query = Outreach::query();

            // Dates: each bound stands on its own, so one date alone means
            // "from" or "up to" instead of hiding every row until both are
            // picked. Nothing hides by default - the church asked for the whole
            // list, narrowed by the dates when they are given.
            if ($startDate && $endDate) {
                $query->whereBetween('evangelism_date', [$startDate, $endDate]);
            } elseif ($startDate) {
                $query->where('evangelism_date', '>=', $startDate);
            } elseif ($endDate) {
                $query->where('evangelism_date', '<=', $endDate);
            }

            if ($responseFilter && array_key_exists($responseFilter, Outreach::RESPONSE_CATEGORIES)) {
                $query->where('response_category', $responseFilter);
            }

            if ($memberFilter) {
                $query->where('church_member_name', $memberFilter);
            }

            // Free text across every column an admin is likely to know: the
            // person contacted, where they were met, and the member who
            // captured them. Applied before pagination, so it reaches the whole
            // table rather than the current page.
            if ($search !== '') {
                $like = '%' . $search . '%';

                $query->where(function ($q) use ($like) {
                    $q->where('contact_name', 'like', $like)
                        ->orWhere('contact_phone', 'like', $like)
                        ->orWhere('contact_address', 'like', $like)
                        ->orWhere('outreach_location', 'like', $like)
                        ->orWhere('additional_information', 'like', $like)
                        ->orWhere('church_member_name', 'like', $like)
                        ->orWhere('church_member_phone', 'like', $like);
                });
            }

            // Campus filter for Admins; Super Users read every campus. Inert in
            // single campus mode (Campus::filterId() is null there).
            if ($memberRole !== 'Super User' && ! empty($userCampusId)) {
                $query->forCurrentCampus('campus_id', $userCampusId);
            }

            $converts = $query->orderByDesc('evangelism_date')
                ->orderByDesc('id')
                ->paginate(50)
                ->appends($request->query());

            // "Captured By" dropdown: only members who actually captured
            // something, so the list stays short.
            $members = Outreach::query()
                ->select('church_member_name')
                ->distinct()
                ->orderBy('church_member_name')
                ->pluck('church_member_name');
        }

        return view('admin.outreach-data', [
            'converts' => $converts,
            'members' => $members,
            'responseCategories' => Outreach::RESPONSE_CATEGORIES,
            'search' => $search,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'responseFilter' => $responseFilter,
            'memberFilter' => $memberFilter,
            'schemaReady' => $schemaReady,
        ]);
    }
}
