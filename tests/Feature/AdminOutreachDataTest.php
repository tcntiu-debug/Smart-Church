<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Outreach;
use App\Models\TiuMember;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Admin Console -> "Convert Data" (`/outreach-data`): the table that lists the
 * converts captured with the dashboard Register Convert form.
 *
 * What it protects, in the church's own words: "a table like first time view
 * table with all needed header ... and the member data that collected the data
 * ... there should be filter also and dates".
 *
 * Deliberately no RefreshDatabase: the suite runs against the application's
 * real connection, so setUp() opens a transaction and tearDown() rolls it back.
 */
class AdminOutreachDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();

        parent::tearDown();
    }

    /**
     * A member the profile-completeness middleware lets through, with the
     * birthday row it also insists on (same query as MyTaskProfileModalTest).
     */
    private function member(): TiuMember
    {
        $member = TiuMember::query()
            ->whereNotNull('marital_status')
            ->whereNotNull('age')
            ->whereNotNull('occupation')
            ->whereNotNull('next_of_kin_name')
            ->whereNotNull('next_of_kin_phone')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('birthday')
                    ->whereColumn('birthday.tiu_member_id', 'tiu_member.tiu_member_id')
                    ->whereNotNull('birthday.birthday');
            })
            ->first();

        if (! $member) {
            $this->markTestSkipped('No member with a complete profile available.');
        }

        return $member;
    }

    /**
     * The same member wearing the role the page admits.
     */
    private function admin(): TiuMember
    {
        $admin = clone $this->member();
        $admin->member_role = 'Admin';

        return $admin;
    }

    /**
     * One convert, captured by the admin (which is what the register form does).
     */
    private function convert(array $overrides = []): Outreach
    {
        $admin = $this->admin();

        return Outreach::create(array_merge([
            'church_member_id' => $admin->tiu_member_id,
            'church_member_name' => trim($admin->first_name . ' ' . $admin->last_name),
            'church_member_phone' => (string) $admin->phone_number,
            'evangelism_date' => '2026-11-10',
            'outreach_location' => 'Ikorodu Garage',
            'contact_name' => 'Convert Alpha',
            'contact_phone' => '08010000000',
            'response_category' => 'new_convert',
            'contact_address' => '12 Test Street',
            'additional_information' => 'Praying for a job.',
            // Same as OutreachController::store(): null in single campus mode.
            'campus_id' => Campus::writeId($admin->campus_id),
        ], $overrides));
    }

    /**
     * The page opens as an Admin and carries every column the church listed,
     * including who captured the convert.
     */
    public function test_the_table_lists_every_column_and_the_capturing_member()
    {
        $convert = $this->convert();
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get('/outreach-data');

        $response->assertStatus(200);
        $response->assertSee('CONVERT DATA');

        // Headers. The table wraps long headings with &nbsp;, so the raw HTML
        // has to be searched for those (assertSee escapes by default).
        foreach ([
            'No.', 'Date', 'Location', 'Person&nbsp;Contacted', 'Phone', 'Response',
            'Area&nbsp;/&nbsp;Address', 'Other&nbsp;Information', 'Captured&nbsp;By',
            'Captured&nbsp;By&nbsp;Phone', 'Captured&nbsp;On', 'Action',
        ] as $header) {
            $response->assertSee($header, false);
        }

        // The convert itself, and the member who captured it.
        $response->assertSee($convert->contact_name);
        $response->assertSee($convert->outreach_location);
        $response->assertSee($convert->contact_phone);
        $response->assertSee($convert->response_label);
        $response->assertSee($convert->contact_address);
        $response->assertSee($convert->church_member_name);
        $response->assertSee((string) $convert->church_member_phone);

        // The dates the church asked for: the day of the outreach and the day
        // the record was captured.
        $response->assertSee($convert->evangelism_date->format('M d, Y'));
        $response->assertSee($convert->created_at->format('M d, Y h:i A'));

        // Filters: the same boxes the First Timer View has.
        $response->assertSee('name="start_date"', false);
        $response->assertSee('name="end_date"', false);
        $response->assertSee('name="search"', false);
        $response->assertSee('name="response_filter"', false);
        $response->assertSee('name="member_filter"', false);
    }

    /**
     * The dates, the search box and the two dropdowns each narrow the table.
     */
    public function test_the_dates_search_and_dropdowns_narrow_the_table()
    {
        $this->convert([
            'contact_name' => 'Inside Window',
            'evangelism_date' => '2026-11-10',
            'response_category' => 'new_convert',
        ]);

        $this->convert([
            'contact_name' => 'Outside Window',
            'evangelism_date' => '2026-01-05',
            'response_category' => 'other',
            'church_member_name' => 'Some Other Member',
            'church_member_phone' => '08099998888',
        ]);

        $admin = $this->admin();

        // Both dates = a window.
        $this->actingAs($admin)->get('/outreach-data?start_date=2026-11-01&end_date=2026-11-30')
            ->assertStatus(200)
            ->assertSee('Inside Window')
            ->assertDontSee('Outside Window');

        // One date alone reads as "from" / "up to".
        $this->actingAs($admin)->get('/outreach-data?start_date=2026-11-01')
            ->assertSee('Inside Window')
            ->assertDontSee('Outside Window');

        // Free text, including the member who captured the convert.
        $this->actingAs($admin)->get('/outreach-data?search=Outside')
            ->assertSee('Outside Window')
            ->assertDontSee('Inside Window');

        $this->actingAs($admin)->get('/outreach-data?search=' . urlencode('Some Other Member'))
            ->assertSee('Outside Window')
            ->assertDontSee('Inside Window');

        // Response and capturer dropdowns.
        $this->actingAs($admin)->get('/outreach-data?response_filter=other')
            ->assertSee('Outside Window')
            ->assertDontSee('Inside Window');

        $this->actingAs($admin)->get('/outreach-data?member_filter=' . urlencode('Some Other Member'))
            ->assertSee('Outside Window')
            ->assertDontSee('Inside Window');
    }

    /**
     * The same gate as the First Timer View: a plain member is sent away, and a
     * Super User still reads the page.
     */
    public function test_only_admins_and_super_users_can_open_the_convert_table()
    {
        $plain = clone $this->member();
        $plain->member_role = 'Member';

        $this->actingAs($plain)->get('/outreach-data')->assertRedirect('/mytask');

        $superUser = clone $this->member();
        $superUser->member_role = 'Super User';

        $this->actingAs($superUser)->get('/outreach-data')->assertStatus(200);
    }
}
