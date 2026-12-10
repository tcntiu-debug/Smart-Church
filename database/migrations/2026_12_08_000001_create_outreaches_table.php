<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOutreachesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * One row per person a member spoke to during an evangelism / outreach
     * exercise ("Register Convert" on the dashboard).
     *
     * The first two columns are the church member who captured the record: the
     * form does not ask for them, they come from the signed-in member
     * (OutreachController::store()), but they are stored here so a convert can
     * always be traced back to whoever evangelised them.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('outreaches', function (Blueprint $table) {
            $table->id();

            // The member who captured the convert (tiu_member.tiu_member_id).
            // Nullable on purpose: tiu_member rows are never deleted by the app
            // today, but a dangling id must not take the record with it.
            $table->unsignedBigInteger('church_member_id')->nullable()
                ->comment('tiu_member.tiu_member_id of the member who captured the record');
            $table->string('church_member_name', 150)
                ->comment('Name of the church member who captured the record');
            $table->string('church_member_phone', 30)->nullable()
                ->comment('Contact number of the church member who captured the record');

            $table->date('evangelism_date')->comment('Date the evangelism / outreach took place');
            $table->string('outreach_location', 255)
                ->comment('Where the evangelism / outreach took place');

            $table->string('contact_name', 150)->comment('Name of the person contacted');
            $table->string('contact_phone', 30)->nullable()
                ->comment('Phone number of the person contacted');

            // One of Outreach::RESPONSE_CATEGORIES:
            // new_convert | interested | follow_up | other
            $table->string('response_category', 50)
                ->comment('Response of the person contacted (Outreach::RESPONSE_CATEGORIES)');

            $table->string('contact_address', 255)->nullable()
                ->comment('Specific area / address of the person, when it differs from the outreach location');
            $table->text('additional_information')->nullable()
                ->comment('Anything else the member wants the church to know');

            // Campus of the member who captured the record. Left empty while the
            // church runs a single campus (Campus::writeId()), so a second campus
            // can be added later without rewriting the table.
            $table->unsignedBigInteger('campus_id')->nullable()
                ->comment('campus.cid - null in single campus mode');

            $table->timestamps();

            $table->index('church_member_id');
            $table->index('evangelism_date');
            $table->index('response_category');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('outreaches');
    }
}
