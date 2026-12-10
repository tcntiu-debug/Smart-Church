# Outreach / Evangelism — "Register Convert"

One row per person a member spoke to during an evangelism or outreach exercise.
The form is reached from the dashboard card **Register Convert** (Quick Actions)
and from **Tracking-Integration → Register Convert** in the sidebar
(`/outreach`).

## The form

`resources/views/outreach/register.blade.php` follows the same card layout as
the First Timer register page (`/ft-register`), and posts with `$.ajax` so a
validation failure is reported on the page instead of blanking it.

| Field on the form | Column on `outreaches` | Required |
| --- | --- | --- |
| Church member's name | `church_member_name` | filled automatically |
| Church member's contact number | `church_member_phone` | filled automatically |
| Date of evangelism | `evangelism_date` (`date`) | yes |
| Location where evangelism/outreach took place | `outreach_location` | yes |
| Name of person contacted | `contact_name` | yes |
| Phone number of person contacted | `contact_phone` | yes |
| Response or category of the person | `response_category` | yes |
| Specific area or address of the person | `contact_address` | no |
| Is there any other information you want us to know? | `additional_information` (text) | no |

### The church member's own details are not asked for

The church asked for the member's name and number on the paper form, but on the
app those two are **not inputs**. `OutreachController::store()` writes them from
the signed-in member (`Auth::user()`), so:

* nobody retypes their own name and phone number at every outreach, and
* a convert cannot be filed under somebody else's name — a posted
  `church_member_name` is ignored.

The page still shows them in a blue banner ("Capturing as: …") so the member can
see what is being stored with the convert. `church_member_id` holds the
`tiu_member.tiu_member_id`, which is what a follow-up report joins on.

### Responses

`response_category` stores a key from `App\Models\Outreach::RESPONSE_CATEGORIES`
(`new_convert`, `interested`, `follow_up`, `other`); the labels on the form live
in that same constant, and `$outreach->response_label` renders one. "Other"
carries no free text of its own — the *other information* box is what explains
it.

## Database

`database/migrations/2026_12_08_000001_create_outreaches_table.php` creates the
`outreaches` table (indexed on `church_member_id`, `evangelism_date` and
`response_category`). `campus_id` is stamped with `Campus::writeId()`, so it
stays empty in single campus mode like every other table.

The table is also registered in `App\Console\Commands\SyncSchema` — the SFTP-only
deploy pipeline has no shell to run `php artisan migrate`, so
`php artisan app:sync-schema` (run by `app:post-deploy`) creates it.

## Admin Console → Convert Data (`/outreach-data`)

`AdminOutreachController::index()` renders
`resources/views/admin/outreach-data.blade.php`, laid out like the First Timer
View (`/fview`): the same `ms-panel`, the same search box + Start / End date
filters, server-side pagination (50 per page) and a client-side **Download CSV**.

| Column | Column on `outreaches` |
| --- | --- |
| No. | row number across pages |
| Date | `evangelism_date` |
| Location | `outreach_location` |
| Person Contacted | `contact_name` |
| Phone | `contact_phone` |
| Response | `response_category`, as a coloured badge (`response_label`) |
| Area / Address | `contact_address` |
| Other Information | `additional_information` (truncated; opens the detail modal) |
| Captured By | `church_member_name` |
| Captured By Phone | `church_member_phone` |
| Captured On | `created_at` |
| Action | **View** — one modal filled from the row's `data-convert` JSON |

Filters: **Search** (person, phone, address, location, other information and the
capturing member - it submits itself once typing pauses), **Start Date** /
**End Date** on the date of the outreach (one date alone reads as "from" / "up
to"; both make a window), **Response** and **Captured By** dropdowns (the latter
only lists members who actually captured a convert). Nothing is hidden by
default - the whole list is shown until a filter is used.

The page is gated to **Super User / Admin** exactly like `/fview` (everybody
else is redirected to `/mytask` with "Access Denied"), and Admins still get the
campus filter - inert in single campus mode.

`AdminConsole → Convert Data` in the sidebar points at it
(`resources/views/partials/nav.blade.php`).

## Showing the data

After a successful capture the controller flashes a green message and answers
JSON with a `redirect`, so the page returns to the form where the record is now
first in **Your recent converts** (the last 10 rows this member captured). A
church-wide list is not part of this change; when it is added it should read
`outreaches` the same way (see `response_label`).

## Troubleshooting

**The page answered 500 "Server Error" right after the first deploy.** The
`outreaches` table only exists once `app:sync-schema` has run, and the pipeline
is SFTP-only, so there is a window between the upload and that run (or the daily
03:20 cron). `OutreachController::index()` now asks `Schema::hasTable()` first:
the form still renders, a warning says the register is not ready, the submit
button is disabled, and `store()` answers 503 with the same instruction instead
of throwing SQL at the member. The fix is the command:

```
php artisan app:sync-schema
```

Run it in cPanel Terminal (or `php artisan migrate --path=database/migrations/2026_12_08_000001_create_outreaches_table.php`).

**The page answers 404** while the dashboard card is visible: the server is
still serving a route cache baked before `/outreach` existed. Run
`php artisan route:clear` (or `route:cache`) once. The card and the sidebar row
are built with `url('/outreach')` on purpose, so a stale cache cannot take the
dashboard down.

**Still a 500 after the command**: the exception is in
`storage/logs/laravel.log` - the page itself only ever fails on a missing view
(`View [outreach.register] not found`, i.e. the file was not uploaded) or a
database error, and both are logged with the SQL/statement that failed.
