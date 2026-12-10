<?php

namespace App\Http\Controllers;

use App\Models\Campus;
use App\Models\Outreach;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * "Register Convert" - the evangelism / outreach form on the dashboard.
 *
 * The form asks who was contacted and where; it does NOT ask for the church
 * member's own name and number. Those two columns still exist on `outreaches`,
 * filled here from the signed-in member (Auth::user()), so the record always
 * names whoever evangelised the person - and a member cannot file a convert
 * under somebody else's name.
 */
class OutreachController extends Controller
{
    /**
     * The form, plus the converts this member already captured.
     *
     * The pipeline is SFTP-only and cannot run artisan on the server, so the
     * `outreaches` table is created by `php artisan app:sync-schema` (the daily
     * 03:20 cron, or a hand run in cPanel Terminal). A page opened between the
     * upload and that run used to answer 500 - "Base table or view not found" -
     * so the read is guarded the same way as the notification bell in
     * AppServiceProvider: the page still renders, says the register is not ready,
     * and the submit button stays disabled instead of failing on POST.
     */
    public function index()
    {
        $member = Auth::user();

        $schemaReady = Schema::hasTable('outreaches');

        $captures = $schemaReady
            ? Outreach::query()
                ->where('church_member_id', $member->tiu_member_id ?? 0)
                ->orderByDesc('evangelism_date')
                ->orderByDesc('id')
                ->limit(10)
                ->get()
            : collect();

        return view('outreach.register', [
            'responseCategories' => Outreach::RESPONSE_CATEGORIES,
            'captures' => $captures,
            'schemaReady' => $schemaReady,
            'capturedByName' => $this->memberName($member),
            'capturedByPhone' => $member->phone_number ?? '',
        ]);
    }

    /**
     * Save one convert.
     *
     * Answers JSON because the form posts with $.ajax: `message` carries a
     * human sentence for either outcome, and `redirect` sends the page back to
     * the form so the new row appears in "Your recent converts" (the green
     * alert itself is the flashed session message the layout renders).
     */
    public function store(Request $request)
    {
        $member = Auth::user();

        if (! $member || ! $member->tiu_member_id) {
            return response()->json([
                'success' => false,
                'message' => 'You must be signed in as a member to register a convert.',
            ], 400);
        }

        try {
            if (! Schema::hasTable('outreaches')) {
                // Same window as index(): the table is created by
                // `app:sync-schema`, so say that instead of throwing a SQL error.
                Log::warning('Outreach - convert not saved: the outreaches table does not exist yet.');

                return response()->json([
                    'success' => false,
                    'message' => 'The outreach register is not ready on this server yet '
                        . '(the outreaches table has not been created). '
                        . 'An administrator needs to run php artisan app:sync-schema once.',
                ], 503);
            }

            $validated = $request->validate([
                'evangelism_date' => 'required|date',
                'outreach_location' => 'required|string|max:255',
                'contact_name' => 'required|string|max:150',
                'contact_phone' => 'required|string|max:30',
                'response_category' => ['required', 'string', Rule::in(array_keys(Outreach::RESPONSE_CATEGORIES))],
                'contact_address' => 'nullable|string|max:255',
                'additional_information' => 'nullable|string|max:2000',
            ]);

            $record = Outreach::create([
                // The church member who captured this convert: never posted by
                // the form, always taken from the session.
                'church_member_id' => $member->tiu_member_id,
                'church_member_name' => $this->memberName($member),
                'church_member_phone' => $member->phone_number ?? '',

                'evangelism_date' => $validated['evangelism_date'],
                'outreach_location' => $validated['outreach_location'],
                'contact_name' => $validated['contact_name'],
                'contact_phone' => $validated['contact_phone'],
                'response_category' => $validated['response_category'],
                'contact_address' => $validated['contact_address'] ?? null,
                'additional_information' => $validated['additional_information'] ?? null,

                // Null in single campus mode - see Campus::writeId().
                'campus_id' => Campus::writeId($member->campus_id ?? session('campus_id', 0)),
            ]);

            $message = 'Convert registered! ' . $record->contact_name . ' has been saved for follow-up.';

            Log::info('Outreach - convert registered', [
                'outreach_id' => $record->id,
                'church_member_id' => $record->church_member_id,
                'response_category' => $record->response_category,
            ]);

            $request->session()->flash('success', $message);

            return response()->json([
                'success' => true,
                'message' => $message,
                'redirect' => route('outreach.index'),
                'data' => $record,
            ]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json([
                'success' => false,
                'message' => implode(' ', array_map(function ($errors) {
                    return implode(' ', $errors);
                }, $ve->errors())),
            ], 422);
        } catch (\Illuminate\Database\QueryException $e) {
            // A schema problem (a column this deploy does not have yet) is the
            // log's business, not the member's: the raw SQL never reaches the page.
            Log::error('Outreach - database error while saving: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'The convert could not be saved because the outreach table is not ready. '
                    . 'Please ask an administrator to run php artisan app:sync-schema, then try again.',
            ], 500);
        } catch (\Exception $e) {
            Log::error('Outreach registration error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Could not save the convert: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * The member's full name as it is stored on the outreach row.
     */
    private function memberName($member): string
    {
        $name = trim(((string) ($member->first_name ?? '')) . ' ' . ((string) ($member->last_name ?? '')));

        return $name !== '' ? $name : 'Unknown member';
    }
}
