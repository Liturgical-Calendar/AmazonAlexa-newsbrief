<?php

namespace LiturgicalCalendar\AlexaNewsBrief\Enum;

use LiturgicalCalendar\AlexaNewsBrief\Enum\LitMassVariousNeeds;

/**
 * Enumeration of possible values for the "Common" field of a festivity.
 *
 * The values represent different commons of saints used in the liturgy,
 * such as "Martyrs", "Pastors", "Virgins", etc.
 *
 * Note: The "common" field can also contain values from the LitMassVariousNeeds enum,
 * representing Masses for Various Needs and Occasions. The validation and translation
 * methods in this class handle both types.
 */
enum LitCommon: string
{
    use EnumToArrayTrait;

    case PROPRIO                = 'Proper';
    case DEDICATIONIS_ECCLESIAE = 'Dedication of a Church';
    case BEATAE_MARIAE_VIRGINIS = 'Blessed Virgin Mary';
    case MARTYRUM               = 'Martyrs';
    case PASTORUM               = 'Pastors';
    case DOCTORUM               = 'Doctors';
    case VIRGINUM               = 'Virgins';
    case SANCTORUM_ET_SANCTARUM = 'Holy Men and Women';

    // MARTYRUM
    case PRO_UNO_MARTYRE                      = 'For One Martyr';
    case PRO_PLURIBUS_MARTYRIBUS              = 'For Several Martyrs';
    case PRO_MISSIONARIIS_MARTYRIBUS          = 'For Missionary Martyrs';
    case PRO_UNO_MISSIONARIO_MARTYRE          = 'For One Missionary Martyr';
    case PRO_PLURIBUS_MISSIONARIIS_MARTYRIBUS = 'For Several Missionary Martyrs';
    case PRO_VIRGINE_MARTYRE                  = 'For a Virgin Martyr';
    case PRO_SANCTA_MULIERE_MARTYRE           = 'For a Holy Woman Martyr';

    // PASTORUM
    case PRO_PAPA                     = 'For a Pope';
    case PRO_EPISCOPO                 = 'For a Bishop';
    case PRO_UNO_PASTORE              = 'For One Pastor';
    case PRO_PLURIBUS_PASTORIBUS      = 'For Several Pastors';
    case PRO_FUNDATORIBUS_ECCLESIARUM = 'For Founders of a Church';
    case PRO_UNO_FUNDATORE            = 'For One Founder';
    case PRO_PLURIBUS_FUNDATORIBUS    = 'For Several Founders';
    case PRO_MISSIONARIIS             = 'For Missionaries';

    // VIRGINUM
    case PRO_UNA_VIRGINE         = 'For One Virgin';
    case PRO_PLURIBUS_VIRGINIBUS = 'For Several Virgins';

    // SANCTORUM_ET_SANCTARUM
    case PRO_PLURIBUS_SANCTIS                        = 'For Several Saints';
    case PRO_UNO_SANCTO                              = 'For One Saint';
    case PRO_ABBATE                                  = 'For an Abbot';
    case PRO_MONACHO                                 = 'For a Monk';
    case PRO_MONIALI                                 = 'For a Nun';
    case PRO_RELIGIOSIS                              = 'For Religious';
    case PRO_IIS_QUI_OPERA_MISERICORDIAE_EXERCUERUNT = 'For Those Who Practiced Works of Mercy';
    case PRO_EDUCATORIBUS                            = 'For Educators';
    case PRO_SANCTIS_MULIERIBUS                      = 'For Holy Women';

    case NONE = '';

    /**
     * General commons (top-level categories).
     *
     * @var array<LitCommon>
     */
    public const COMMUNES_GENERALIS = [
        self::PROPRIO,
        self::DEDICATIONIS_ECCLESIAE,
        self::BEATAE_MARIAE_VIRGINIS,
        self::MARTYRUM,
        self::PASTORUM,
        self::DOCTORUM,
        self::VIRGINUM,
        self::SANCTORUM_ET_SANCTARUM
    ];

    /**
     * Commons of Martyrs.
     *
     * @var array<LitCommon>
     */
    public const COMMUNE_MARTYRUM = [
        self::PRO_UNO_MARTYRE,
        self::PRO_PLURIBUS_MARTYRIBUS,
        self::PRO_MISSIONARIIS_MARTYRIBUS,
        self::PRO_UNO_MISSIONARIO_MARTYRE,
        self::PRO_PLURIBUS_MISSIONARIIS_MARTYRIBUS,
        self::PRO_VIRGINE_MARTYRE,
        self::PRO_SANCTA_MULIERE_MARTYRE
    ];

    /**
     * Commons of Pastors.
     *
     * @var array<LitCommon>
     */
    public const COMMUNE_PASTORUM = [
        self::PRO_PAPA,
        self::PRO_EPISCOPO,
        self::PRO_UNO_PASTORE,
        self::PRO_PLURIBUS_PASTORIBUS,
        self::PRO_FUNDATORIBUS_ECCLESIARUM,
        self::PRO_UNO_FUNDATORE,
        self::PRO_PLURIBUS_FUNDATORIBUS,
        self::PRO_MISSIONARIIS
    ];

    /**
     * Commons of Virgins.
     *
     * @var array<LitCommon>
     */
    public const COMMUNE_VIRGINUM = [
        self::PRO_UNA_VIRGINE,
        self::PRO_PLURIBUS_VIRGINIBUS
    ];

    /**
     * Commons of Holy Men and Women.
     *
     * @var array<LitCommon>
     */
    public const COMMUNE_SANCTORUM = [
        self::PRO_PLURIBUS_SANCTIS,
        self::PRO_UNO_SANCTO,
        self::PRO_ABBATE,
        self::PRO_MONACHO,
        self::PRO_MONIALI,
        self::PRO_RELIGIOSIS,
        self::PRO_IIS_QUI_OPERA_MISERICORDIAE_EXERCUERUNT,
        self::PRO_EDUCATORIBUS,
        self::PRO_SANCTIS_MULIERIBUS
    ];

    /**
     * Validates a common string value, which may contain a colon separator.
     *
     * Also accepts LitMassVariousNeeds enum values.
     *
     * @param string $value The value to validate (e.g., "Martyrs:For One Martyr" or "For the Church").
     * @return bool True if valid.
     */
    public static function isValidCommon(string $value): bool
    {
        // Check if it's a LitMassVariousNeeds value
        if (LitMassVariousNeeds::isValid($value)) {
            return true;
        }

        if (strpos($value, ':') !== false) {
            $parts = explode(':', $value);
            foreach ($parts as $part) {
                if (!self::isValid($part)) {
                    return false;
                }
            }
            return true;
        }
        return self::isValid($value);
    }

    /**
     * Validates an array of common string values.
     *
     * @param array<string> $values The values to validate.
     * @return bool True if all values are valid.
     */
    public static function areValidCommons(array $values): bool
    {
        foreach ($values as $value) {
            if (!self::isValidCommon($value)) {
                return false;
            }
        }
        return true;
    }
}
