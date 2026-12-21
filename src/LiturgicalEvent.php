<?php

namespace LiturgicalCalendar\AlexaNewsBrief;

use LiturgicalCalendar\AlexaNewsBrief\Enum\LitColor;
use LiturgicalCalendar\AlexaNewsBrief\Enum\LitCommon;
use LiturgicalCalendar\AlexaNewsBrief\Enum\LitEventType;
use LiturgicalCalendar\AlexaNewsBrief\Enum\LitGrade;

/**
 * Represents a liturgical event/celebration.
 *
 * Similar to the class used in the Liturgical Calendar API,
 * except that it converts RFC 3339 datetime strings to DateTime objects
 * and does not implement JsonSerializable or a comparator function.
 *
 * @author  John R. D'Orazio <priest@johnromanodorazio.com>
 * @package LiturgicalCalendar\AlexaNewsBrief
 */
class LiturgicalEvent
{
    public string $tag;
    public string $name;
    public \DateTime $date;

    /** @var array<string> */
    public array $color;
    public string $type;
    public int $grade;
    public ?string $displayGrade;

    /** @var array<string> */
    public array $common;
    /** The Common (or Mass for various needs) as the API words it, in the requested language; '' for the Proper or none. */
    public string $commonLcl;
    public string $liturgicalYear;
    public bool $isVigilMass;


    /**
     * Constructor for LiturgicalEvent class.
     *
     * @param array<string, mixed> $event an array representing a liturgical event, with the following keys:
     *      - event_key {string}: the unique identifier for the event
     *      - name {string}: the name of the event
     *      - date {string}: an RFC 3339 datetime string representing the date (e.g. "2018-05-21T00:00:00+00:00")
     *      - color {array}: an array of strings representing the liturgical color(s)
     *      - type {string}: whether the event is "mobile" or "fixed"
     *      - grade {int}: the liturgical grade (e.g. 7=HIGHER_SOLEMNITY, 6=SOLEMNITY, 5=FEAST_LORD, etc.)
     *      - grade_display {?string}: the localized version of the grade for display on frontend applications
     *        (e.g. "Feast of the Lord", "Memorial", etc.)
     *      - common {array}: an array of strings representing the common(s)
     *      - common_lcl {string}: the common(s) as a translated phrase, e.g. "From the Common of Pastors: For a Bishop"
     *      - liturgical_year {string}: the liturgical year (e.g. "A", "B", etc.)
     *      - is_vigil_mass {bool}: boolean indicating if the event is a vigil Mass
     */
    public function __construct(array $event)
    {
        $type  = self::stringField($event, 'type');
        $grade = isset($event['grade']) && is_int($event['grade']) ? $event['grade'] : -1;
        /** @var array<string> $colorStrings */
        $colorStrings = array_filter(self::arrayField($event, 'color'), 'is_string');
        /** @var array<string> $commonStrings */
        $commonStrings = array_filter(self::arrayField($event, 'common'), 'is_string');

        $this->tag          = self::stringField($event, 'event_key');
        $this->name         = self::stringField($event, 'name');
        $this->date         = new \DateTime(self::stringField($event, 'date', 'now'));
        $this->color        = LitColor::areValid($colorStrings) ? $colorStrings : ['???'];
        $this->type         = LitEventType::isValid($type) ? $type : '';
        $this->grade        = LitGrade::isValid($grade) ? $grade : -1;
        $this->displayGrade = isset($event['grade_display']) && is_string($event['grade_display']) ? $event['grade_display'] : null;
        $this->common       = LitCommon::areValidCommons($commonStrings) ? $commonStrings : [];
        // Decided on the raw values, so a Common this skill does not know yet cannot hide the Proper.
        $this->commonLcl      = in_array(LitCommon::PROPRIO->value, $commonStrings, true) ? '' : self::stringField($event, 'common_lcl');
        $this->liturgicalYear = self::stringField($event, 'liturgical_year');
        $this->isVigilMass    = ( $event['is_vigil_mass'] ?? false ) === true;
    }

    /**
     * @param array<string, mixed> $event
     */
    private static function stringField(array $event, string $key, string $default = ''): string
    {
        return isset($event[$key]) && is_string($event[$key]) ? $event[$key] : $default;
    }

    /**
     * @param array<string, mixed> $event
     * @return array<mixed>
     */
    private static function arrayField(array $event, string $key): array
    {
        return isset($event[$key]) && is_array($event[$key]) ? $event[$key] : [];
    }
}
