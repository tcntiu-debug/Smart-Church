<?php

namespace Tests\Feature;

use App\Models\Outreach;
use App\Models\TiuMember;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * "Register Convert" - the evangelism / outreach form behind the dashboard
 * card of the same name and the Tracking-Integration row (`/outreach`).
 *
 * Two things this file exists to protect:
 *
 *   1. every field the church asked for is stored on `outreaches`, and
 *   2. the church member's own name and number are taken from the signed-in
 *      member - not from the request - because the form does not ask for them.
 *
 * Deliberately no RefreshDatabase: the suite runs against the application's
 * real connection, so the write test opens a transaction in setUp() and rolls
 * it back in tearDown().
 */
class OutreachCaptureTest extends TestCase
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
     * A member the profile-completeness middleware lets through (same query as
     * MyTaskProfileModalTest, including the birthday row the middleware also
     * insists on - without it every request would be redirected to /profile).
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
     * The form opens and asks for every field on the church's list.
     */
    public function test_the_form_lists_every_field_the_church_asked_for()
    {
        $response = $this->actingAs($this->member())->get('/outreach');

        $response->assertStatus(200);

        $response->assertSee('Register Convert');
        $response->assertSee('Date of evangelism');
        $response->assertSee('Location where evangelism/outreach took place');
        $response->assertSee('Name of person contacted during evangelism or outreach');
        $response->assertSee('Phone number of person contacted');
        $response->assertSee('Response or category of the person');
        $response->assertSee('Specific area or address of the person');
        $response->assertSee('Is there any other information you want us to know?');

        // The church member's own details are shown, not asked for.
        $response->assertSee('Capturing as:', false);
        $response->assertSee(
            trim($this->member()->first_name . ' ' . $this->member()->last_name),
            false
        );

        foreach (Outreach::RESPONSE_CATEGORIES as $label) {
            $response->assertSee(e($label), false);
        }
    }

    /**
     * A complete submission lands in `outreaches`, with the church member's
     * name and number read from the session.
     */
    public function test_a_convert_is_saved_with_the_signed_in_members_details()
    {
        $member = $this->member();

        $response = $this->actingAs($member)->postJson('/outreach', [
            'evangelism_date' => now()->toDateString(),
            'outreach_location' => 'Ikorodu Garage',
            'contact_name' => 'Test Convert',
            'contact_phone' => '08010000000',
            'response_category' => 'new_convert',
            'contact_address' => '12 Test Street, Ikorodu',
            'additional_information' => 'Praying for a job.',
            // An attempt to file the convert under somebody else's name: the
            // controller must ignore it.
            'church_member_name' => 'Somebody Else',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $record = Outreach::where('contact_name', 'Test Convert')
            ->where('contact_phone', '08010000000')
            ->first();

        $this->assertNotNull($record, 'The convert was not saved to the outreaches table.');

        $this->assertSame($member->tiu_member_id, (int) $record->church_member_id);
        $this->assertSame(
            trim($member->first_name . ' ' . $member->last_name),
            $record->church_member_name,
            'The church member name must come from the signed-in member, not the request.'
        );
        $this->assertSame((string) $member->phone_number, (string) $record->church_member_phone);

        $this->assertSame(now()->toDateString(), $record->evangelism_date->toDateString());
        $this->assertSame('Ikorodu Garage', $record->outreach_location);
        $this->assertSame('new_convert', $record->response_category);
        $this->assertSame('12 Test Street, Ikorodu', $record->contact_address);
        $this->assertSame('Praying for a job.', $record->additional_information);
        $this->assertSame('New convert — accepted Christ', $record->response_label);
    }

    /**
     * The required fields really are required, and the response has to be one
     * of the four the form offers.
     */
    public function test_required_fields_and_the_response_list_are_enforced()
    {
        $member = $this->member();

        $this->actingAs($member)->postJson('/outreach', [])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->actingAs($member)->postJson('/outreach', [
            'evangelism_date' => now()->toDateString(),
            'outreach_location' => 'Ikorodu Garage',
            'contact_name' => 'Test Convert',
            'contact_phone' => '08010000000',
            'response_category' => 'not_a_category',
        ])->assertStatus(422);

        $this->assertSame(
            0,
            Outreach::where('contact_name', 'Test Convert')->count(),
            'A rejected submission still wrote a row.'
        );
    }
}
