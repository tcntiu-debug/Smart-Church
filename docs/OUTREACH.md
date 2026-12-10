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

## Showing the data

After a successful capture the controller flashes a green message and answers
JSON with a `redirect`, so the page returns to the form where the record is now
first in **Your recent converts** (the last 10 rows this member captured). A
church-wide list is not part of this change; when it is added it should read
`outreaches` the same way (see `response_label`).
