<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\TiuMember;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Download CSV on /fview.
 *
 * The regression these tests pin down: the button used to serialize the table
 * on screen, so a date range that filled more than one page of 50 rows
 * downloaded only the 50 rows of whichever page the admin was looking at. The
 * file now comes from the same query as the table, with the date range and the
 * other filters applied and the pagination ignored.
 *
 * Deliberately no RefreshDatabase: the suite runs against the application's real
 * connection. Every test writes inside a transaction opened in setUp() and rolled
 * back in tearDown(), so no row survives the run.
 */
class AdminFirstTimerExportTest extends TestCase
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

    public function test_the_download_covers_the_whole_date_range_and_not_only_the_first_page()
    {
        $admin = $this->admin();
        $prefix = 'ZzExport' . substr(uniqid(), -6);

        // 55 records inside the range - more than one page of 50 - so at least
        // five of them are past page 1 on /fview.
        for ($i = 1; $i <= 55; $i++) {
            $this->createFirstTimer([
                'first_name' => $prefix . 'Row' . $i,
                'register_date' => date('Y-m-d H:i:s', strtotime('2025-03-01 08:00:00') + ($i * 3600)),
            ]);
        }

        // One record outside the range: it must not leak into the file.
        $this->createFirstTimer([
            'first_name' => $prefix . 'Outside',
            'register_date' => '2024-01-15 10:00:00',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.first-timers.export', [
            'start_date' => '2025-03-01',
            'end_date' => '2025-03-31',
        ]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString(
            'attachment; filename=first_timers_export_',
            $response->headers->get('content-disposition')
        );

        $csv = $response->streamedContent();

        // Every one of the 55 in-range rows is in the file...
        $this->assertSame(
            55,
            substr_count($csv, $prefix . 'Row'),
            'The download only carried the rows of the page on screen.'
        );

        // ...and the one from outside the range is not.
        $this->assertStringNotContainsString($prefix . 'Outside', $csv);

        // Parse the file: header row, then the "No." column must count to the
        // last row - a file cut at the page boundary would restart or stop.
        $lines = preg_split('/\r\n|\n/', trim($csv));
        $header = str_getcsv(ltrim($lines[0], "\xEF\xBB\xBF"), ',', '"');

        $this->assertSame('No.', $header[0]);
        $this->assertSame('Name', $header[1]);

        $rows = [];
        foreach (array_slice($lines, 1) as $line) {
            if ($line === '') {
                continue;
            }
            $rows[] = str_getcsv($line, ',', '"');
        }

        $this->assertNotEmpty($rows);
        $this->assertSame(
            count($rows),
            (int) $rows[count($rows) - 1][0],
            'The exported rows are not numbered continuously to the end of the file.'
        );
    }

    public function test_the_download_follows_the_search_and_gender_filters()
    {
        $admin = $this->admin();
        $needle = 'ZzExportFilter' . substr(uniqid(), -6);

        $this->createFirstTimer(['first_name' => $needle . 'Female', 'gender' => 'Female']);
        $this->createFirstTimer(['first_name' => $needle . 'Male', 'gender' => 'Male']);

        $response = $this->actingAs($admin)->get(route('admin.first-timers.export', [
            'search' => $needle,
            'gender_filter' => 'Female',
        ]));

        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString($needle . 'Female', $csv);
        $this->assertStringNotContainsString($needle . 'Male', $csv);
    }

    public function test_the_download_link_carries_the_selected_date_range()
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.first-timers', [
            'start_date' => '2025-01-01',
            'end_date' => '2025-12-31',
        ]));

        $response->assertOk();

        $expected = route('admin.first-timers.export', [
            'start_date' => '2025-01-01',
            'end_date' => '2025-12-31',
        ]);

        $response->assertSee(e($expected), false);
    }

    public function test_the_download_is_refused_to_other_roles()
    {
        $member = $this->admin('Member');

        $response = $this->actingAs($member)->get(route('admin.first-timers.export', [
            'start_date' => '2025-01-01',
            'end_date' => '2025-12-31',
        ]));

        $response->assertRedirect('/mytask');
        $response->assertSessionHas('error', 'Access Denied');
    }

    /**
     * A complete member built inside the test's transaction: the tests must not
     * depend on a real administrator having filled every profile field, and a
     * Super User bypasses the campus filter, so no real row can hide the test's.
     */
    private function admin(string $role = 'Super User'): TiuMember
    {
        $suffix = substr(uniqid(), -8);

        $memberId = DB::table('tiu_member')->insertGetId([
            'first_name' => 'ZZ',
            'last_name' => 'ExportAdmin',
            'phone_number' => '0000000' . $suffix,
            'email' => 'zz-export-' . $suffix . '@example.invalid',
            'gender' => 'Male',
            'marital_status' => 'Single',
            'member_role' => $role,
            'email_verified' => '1',
            'date_registered' => now()->toDateTimeString(),
            'occupation' => 'IT and Tech',
            'password' => bcrypt('not-used-by-acting-as'),
            'status' => '1',
            'subgroup' => '',
            'oversight_extra1' => '',
            'cluster' => '[]',
            'residential_address' => 'Test address',
            'next_of_kin_name' => 'Test Kin',
            'next_of_kin_phone' => '00000000002',
            'house_fellowship' => '[]',
            'accountability_extra3' => '',
            'age' => '25-34',
            'parent_gaudian' => '',
            'Phone' => '00000000001',
            'Relationship' => 'Sibling',
            'community_other' => '',
            'campus_id' => Campus::isSingle() ? null : DB::table('campus')->value('cid'),
        ]);

        DB::table('birthday')->insert([
            'tiu_member_id' => $memberId,
            'birthday' => '1990-01-01',
        ]);

        return TiuMember::findOrFail($memberId);
    }

    private function createFirstTimer(array $overrides = []): int
    {
        return (int) DB::table('first_timer')->insertGetId(array_merge([
            'first_name' => 'ZZ',
            'last_name' => 'ExportTest',
            'phone_number' => '00000000000',
            'email' => 'zz-export-' . uniqid() . '@example.invalid',
            'gender' => 'Male',
            'age' => '25-34',
            'occupation' => 'IT and Tech',
            'attendant_type' => 'Visiting',
            'attendance_count' => 0,
            'status' => 'Not Assigned',
            'register_date' => now()->toDateTimeString(),
            'address' => 'Test address',
        ], $overrides));
    }
}

