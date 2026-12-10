<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One person contacted during an evangelism / outreach exercise, plus the
 * church member who captured them ("Register Convert" on the dashboard).
 *
 * The `church_member_*` columns are filled by OutreachController::store() from
 * the signed-in member, never from the form: the member capturing a convert is
 * not asked to type their own name and number again.
 */
class Outreach extends Model
{
    use HasFactory;

    protected $table = 'outreaches';

    /**
     * The responses the form offers, as stored in `response_category`.
     *
     * The keys are what the database holds (stable, easy to count in a report);
     * the values are what the member picks on the form and what every screen
     * shows. "Other" carries no free text of its own - the "Is there any other
     * information you want us to know?" box is what explains it.
     */
    public const RESPONSE_CATEGORIES = [
        'new_convert' => 'New convert — accepted Christ',
        'interested' => 'Interested in attending our church',
        'follow_up' => 'Contact for follow-up / further discussion',
        'other' => 'Other',
    ];

    protected $fillable = [
        'church_member_id',
        'church_member_name',
        'church_member_phone',
        'evangelism_date',
        'outreach_location',
        'contact_name',
        'contact_phone',
        'response_category',
        'contact_address',
        'additional_information',
        'campus_id',
    ];

    protected $casts = [
        'evangelism_date' => 'date',
    ];

    /**
     * The person contacted, in the words on the form.
     */
    public function getResponseLabelAttribute(): string
    {
        return self::RESPONSE_CATEGORIES[$this->response_category] ?? (string) $this->response_category;
    }

    /**
     * The church member who captured this record.
     */
    public function member()
    {
        return $this->belongsTo(TiuMember::class, 'church_member_id', 'tiu_member_id');
    }
}
