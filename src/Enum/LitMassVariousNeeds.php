<?php

namespace LiturgicalCalendar\AlexaNewsBrief\Enum;

/**
 * Enumeration of Masses and Prayers for Various Needs and Occasions.
 *
 * These are liturgical celebrations that can be used on days when there is no
 * obligatory memorial, feast, or solemnity, and when pastoral need suggests them.
 */
enum LitMassVariousNeeds: string
{
    use EnumToArrayTrait;

    // I. Pro sancta Ecclesia
    case PRO_ECCLESIA                                      = 'For the Church';
    case PRO_PAPA                                          = 'For the Pope';
    case PRO_EPISCOPO                                      = 'For the Bishop';
    case PRO_ELIGENDO_PAPA_VEL_EPISCOPO                    = 'For the Election of a Pope or a Bishop';
    case PRO_CONCILIO_VEL_SYNODO                           = 'For a Council or a Synod';
    case PRO_SACERDOTIBUS                                  = 'For Priests';
    case PRO_SEIPSO_SACERDOTE                              = 'For the Priest Himself';
    case IN_ANNIVERSARIO_PROPRIAE_ORDINATIONIS             = 'On the Anniversary of His Ordination';
    case PRO_MINISTRIS_ECCLESIAE                           = 'For Ministers of the Church';
    case PRO_VOCATIONIBUS_AD_SACROS_ORDINES                = 'For Vocations to Holy Orders';
    case PRO_LAICIS                                        = 'For the Laity';
    case IN_ANNIVERSARIIS_MATRIMONII_IN_ANNIVERSARIO       = 'On the Anniversaries of Marriage: On Any Anniversary';
    case IN_ANNIVERSARIIS_MATRIMONII_IN_XXV_ANNIVERSARIO   = 'On the Anniversaries of Marriage: On the Twenty-Fifth Anniversary';
    case IN_ANNIVERSARIIS_MATRIMONII_IN_L_ANNIVERSARIO     = 'On the Anniversaries of Marriage: On the Fiftieth Anniversary';
    case PRO_FAMILIA                                       = 'For the Family';
    case PRO_RELIGIOSIS                                    = 'For Religious';
    case IN_XXV_VEL_L_ANNIVERSARIO_PROFESSIONIS_RELIGIOSAE = 'On the Twenty-Fifth or Fiftieth Anniversary of Religious Profession';
    case PRO_VOCATIONIBUS_AD_VITAM_RELIGIOSAM              = 'For Vocations to Religious Life';
    case PRO_CONCORDIA_FOVENDA                             = 'For Promoting Harmony';
    case PRO_RECONCILIATIONE                               = 'For Reconciliation';
    case PRO_UNITATE_CHRISTIANORUM                         = 'For the Unity of Christians';
    case PRO_EVANGELIZATIONE_POPULORUM                     = 'For the Evangelization of Peoples';
    case PRO_CHRISTIANIS_PERSECUTIONE_VEXATIS              = 'For Persecuted Christians';
    case IN_CONVENTU_SPIRITUALI_VEL_PASTORALI              = 'For a Spiritual or Pastoral Gathering';

    // II. Pro circumstantiis publicis
    case PRO_PATRIA_VEL_CIVITATE                  = 'For the Nation or State';
    case PRO_REM_PUBLICAM_MODERANTIBUS            = 'For Those in Public Office';
    case PRO_COETU_MODERATORUM_NATIONUM           = 'For a Governing Assembly';
    case PRO_SUPREMO_NATIONIS_MODERATORE_VEL_REGE = 'For the Head of State or Ruler';
    case INITIO_ANNI_CIVILIS                      = 'At the Beginning of the Civil Year';
    case PRO_HUMANO_LABORE_SANCTIFICANDO          = 'For the Sanctification of Human Labor';
    case IN_AGRIS_CONSERENDIS                     = 'At Seedtime';
    case POST_COLLECTOS_FRUCTUS_TERRAE            = 'After the Harvest';
    case PRO_POPULORUM_PROGRESSIONE               = 'For the Progress of Peoples';
    case PRO_PACE_ET_IUSTITIA_SERVANDA            = 'For the Preservation of Peace and Justice';
    case TEMPORE_BELLI_VEL_EVERSIONIS             = 'In Time of War or Civil Disturbance';
    case PRO_PROFUGIS_ET_EXSULIBUS                = 'For Refugees and Exiles';
    case TEMPORE_FAMIS_VEL_PRO_FAME_LABORANTIBUS  = 'In Time of Famine or for Those Suffering Hunger';
    case TEMPORE_TERRAEMOTUS                      = 'In Time of Earthquake';
    case AD_PETENDAM_PLUVIAM                      = 'For Rain';
    case AD_POSTULANDAM_AERIS_SERENITATEM         = 'For Fine Weather';
    case AD_REPELLENDAS_TEMPESTATES               = 'For an End to Storms';

    // III. Ad diversa
    case PRO_REMISSIONE_PECCATORUM                           = 'For the Forgiveness of Sins';
    case AD_POSTULANDAM_CONTINENTIAM                         = 'For Chastity';
    case AD_POSTULANDAM_CARITATEM                            = 'For Charity';
    case PRO_FAMILIARIBUS_ET_AMICIS                          = 'For Relatives and Friends';
    case PRO_AFFLIGENTIBUS_NOS                               = 'For Our Oppressors';
    case PRO_CAPTIVITATE_DETENTIS                            = 'For Those Held in Captivity';
    case PRO_DETENTIS_IN_CARCERE                             = 'For Those in Prison';
    case PRO_INFIRMIS                                        = 'For the Sick';
    case PRO_MORIENTIBUS                                     = 'For the Dying';
    case AD_POSTULANDAM_GRATIAM_BENE_MORIENDI                = 'For the Grace of a Happy Death';
    case IN_QUACUMQUE_NECESSITATE                            = 'In Any Need';
    case GIVING_THANKS_TO_GOD_FOR_THE_GIFT_OF_HUMAN_LIFE_USA = 'For Giving Thanks to God for the Gift of Human Life [USA]';
    case PRO_GRATIIS_DEO_REDDENDIS                           = 'For Giving Thanks to God';

    /**
     * Masses for the Holy Church (I. Pro sancta Ecclesia).
     *
     * @var array<LitMassVariousNeeds>
     */
    public const PRO_SANCTA_ECCLESIA = [
        self::PRO_ECCLESIA,
        self::PRO_PAPA,
        self::PRO_EPISCOPO,
        self::PRO_ELIGENDO_PAPA_VEL_EPISCOPO,
        self::PRO_CONCILIO_VEL_SYNODO,
        self::PRO_SACERDOTIBUS,
        self::PRO_SEIPSO_SACERDOTE,
        self::IN_ANNIVERSARIO_PROPRIAE_ORDINATIONIS,
        self::PRO_MINISTRIS_ECCLESIAE,
        self::PRO_VOCATIONIBUS_AD_SACROS_ORDINES,
        self::PRO_LAICIS,
        self::IN_ANNIVERSARIIS_MATRIMONII_IN_ANNIVERSARIO,
        self::IN_ANNIVERSARIIS_MATRIMONII_IN_XXV_ANNIVERSARIO,
        self::IN_ANNIVERSARIIS_MATRIMONII_IN_L_ANNIVERSARIO,
        self::PRO_FAMILIA,
        self::PRO_RELIGIOSIS,
        self::IN_XXV_VEL_L_ANNIVERSARIO_PROFESSIONIS_RELIGIOSAE,
        self::PRO_VOCATIONIBUS_AD_VITAM_RELIGIOSAM,
        self::PRO_CONCORDIA_FOVENDA,
        self::PRO_RECONCILIATIONE,
        self::PRO_UNITATE_CHRISTIANORUM,
        self::PRO_EVANGELIZATIONE_POPULORUM,
        self::PRO_CHRISTIANIS_PERSECUTIONE_VEXATIS,
        self::IN_CONVENTU_SPIRITUALI_VEL_PASTORALI
    ];

    /**
     * Masses for Public Circumstances (II. Pro circumstantiis publicis).
     *
     * @var array<LitMassVariousNeeds>
     */
    public const PRO_CIRCUMSTANTIIS_PUBLICIS = [
        self::PRO_PATRIA_VEL_CIVITATE,
        self::PRO_REM_PUBLICAM_MODERANTIBUS,
        self::PRO_COETU_MODERATORUM_NATIONUM,
        self::PRO_SUPREMO_NATIONIS_MODERATORE_VEL_REGE,
        self::INITIO_ANNI_CIVILIS,
        self::PRO_HUMANO_LABORE_SANCTIFICANDO,
        self::IN_AGRIS_CONSERENDIS,
        self::POST_COLLECTOS_FRUCTUS_TERRAE,
        self::PRO_POPULORUM_PROGRESSIONE,
        self::PRO_PACE_ET_IUSTITIA_SERVANDA,
        self::TEMPORE_BELLI_VEL_EVERSIONIS,
        self::PRO_PROFUGIS_ET_EXSULIBUS,
        self::TEMPORE_FAMIS_VEL_PRO_FAME_LABORANTIBUS,
        self::TEMPORE_TERRAEMOTUS,
        self::AD_PETENDAM_PLUVIAM,
        self::AD_POSTULANDAM_AERIS_SERENITATEM,
        self::AD_REPELLENDAS_TEMPESTATES
    ];

    /**
     * Masses for Various Needs (III. Ad diversa).
     *
     * @var array<LitMassVariousNeeds>
     */
    public const AD_DIVERSA = [
        self::PRO_REMISSIONE_PECCATORUM,
        self::AD_POSTULANDAM_CONTINENTIAM,
        self::AD_POSTULANDAM_CARITATEM,
        self::PRO_FAMILIARIBUS_ET_AMICIS,
        self::PRO_AFFLIGENTIBUS_NOS,
        self::PRO_CAPTIVITATE_DETENTIS,
        self::PRO_DETENTIS_IN_CARCERE,
        self::PRO_INFIRMIS,
        self::PRO_MORIENTIBUS,
        self::AD_POSTULANDAM_GRATIAM_BENE_MORIENDI,
        self::IN_QUACUMQUE_NECESSITATE,
        self::GIVING_THANKS_TO_GOD_FOR_THE_GIFT_OF_HUMAN_LIFE_USA,
        self::PRO_GRATIIS_DEO_REDDENDIS
    ];
}
