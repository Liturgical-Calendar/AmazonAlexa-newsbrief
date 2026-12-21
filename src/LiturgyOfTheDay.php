<?php

namespace LiturgicalCalendar\AlexaNewsBrief;

use GuzzleHttp\Client;
use Laminas\HttpHandlerRunner\Emitter\SapiEmitter;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\SimpleCache\CacheInterface;
use LiturgicalCalendar\AlexaNewsBrief\Enum\LitGrade;
use LiturgicalCalendar\AlexaNewsBrief\Enum\LitLocale;
use LiturgicalCalendar\AlexaNewsBrief\LitCalFeedItem;
use LiturgicalCalendar\AlexaNewsBrief\LiturgicalEvent;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;

/**
 * The LiturgyOfTheDay class is the main class of the Liturgical Calendar Alexa News Brief.
 *
 * It fetches metadata about all available calendars from the Liturgical Calendar API and
 * initialize the LiturgyOfTheDay object with the locale from the
 * GET parameter "locale". If the GET parameter "nationalcalendar" is
 * set, use it to set the national calendar and the locale. If the GET
 * parameter "diocesancalendar" is set, use it to set the diocesan
 * calendar, national calendar, and the locale. If the GET parameter
 * "timezone" is set, use it to set the timezone.
 *
 * It also sets up the locale and gettext translation environment.
 *
 * It fetches the liturgical data for the given locale and calendar from the Liturgical Calendar API
 * and stores the "litcal" array in $this->LitCalData.
 *
 * It then filters out only the events for today and converts each of these events into a LiturgicalEvent object,
 * and calls prepareMainText to generate the main text and optional SSML for each event. Finally, it creates a new
 * LitCalFeedItem for each event and adds it to the $this->LitCalFeed array.
 */
class LiturgyOfTheDay
{
    private Psr17Factory $psr17Factory;
    private ClientInterface $httpClient;
    private ?CacheInterface $cache = null;
    private string $MetadataURL;
    private string $CalendarURL;
    private string $Locale            = LitLocale::LATIN;
    private string $baseLocale        = LitLocale::LATIN;
    private string|false $setLocale   = LitLocale::LATIN;
    private ?string $NationalCalendar = null;
    private ?string $DiocesanCalendar = null;

    /** @var array<string, mixed> */
    private array $LitCalMetadata = [];

    /** @var array<int, array<string, mixed>> */
    private array $LitCalData = [];

    /** @var array<LitCalFeedItem> */
    private array $LitCalFeed = [];
    private \IntlDateFormatter $monthDayFmt;
    private const MANUAL_FIXES                  = [
        'it' => ['/SOLENNITÀ di Immacolata Concezione/' => "SOLENNITÀ dell'Immacolata Concezione"],
    ];
    private const PHONETIC_PRONUNCATION_MAPPING = [
        '/Blessed /'  => '<phoneme alphabet="ipa" ph="ˈblɛsɪd">Blessed</phoneme> ',
        '/Antiochia/' => '<phoneme alphabet="ipa" ph="ɑntɪˈokiɑ">Antiochia</phoneme>',
    ];
    private const ROMAN_NUMERAL_PATTERN_1_34    =
        '/^(I|II|III|IV|V|VI|VII|VIII|IX|X|XI|XII|XIII|XIV|XV|XVI|XVII|XVIII|XIX|' .
        'XX|XXI|XXII|XXIII|XXIV|XXV|XXVI|XXVII|XXVIII|XXIX|XXX|XXXI|XXXII|XXXIII|XXXIV) /';
    private const ROMAN_TO_ARABIC_MAPPING       = [
        'I'      => 1,
        'II'     => 2,
        'III'    => 3,
        'IV'     => 4,
        'V'      => 5,
        'VI'     => 6,
        'VII'    => 7,
        'VIII'   => 8,
        'IX'     => 9,
        'X'      => 10,
        'XI'     => 11,
        'XII'    => 12,
        'XIII'   => 13,
        'XIV'    => 14,
        'XV'     => 15,
        'XVI'    => 16,
        'XVII'   => 17,
        'XVIII'  => 18,
        'XIX'    => 19,
        'XX'     => 20,
        'XXI'    => 21,
        'XXII'   => 22,
        'XXIII'  => 23,
        'XXIV'   => 24,
        'XXV'    => 25,
        'XXVI'   => 26,
        'XXVII'  => 27,
        'XXVIII' => 28,
        'XXIX'   => 29,
        'XXX'    => 30,
        'XXXI'   => 31,
        'XXXII'  => 32,
        'XXXIII' => 33,
        'XXXIV'  => 34
    ];
    private \NumberFormatter $numberFormatter;

    /** @var array<string> */
    private static array $genericSpelloutOrdinal = [
        'af', //Afrikaans
        'am', //Amharic
        'as', //Assamese
        'az', //Azerbaijani
        'bn', //Bengali
        'bo', //Tibetan
        'chr', //Cherokee,
        'de', //German : has also spellout-ordinal-n, spellout-ordinal-r, spellout-ordinal-s
              //        these seem to affect the article "the" preceding the ordinal,
              //        making it masculine, feminine, or neuter (or plural)
              //        but which is which between n-r-s? I believe r = masc, n = plural, s = neut?
              //        perhaps depends also on case: genitive, dative, etc.
        'dsb', //Lower Sorbian
        'dz', //Dzongha
        'en', //English
        'ee', //Ewe
        'es', //Esperanto
        'fi', //Finnish : also supports a myriad of other forms, too complicated to handle!
        'fil', //Filipino
        'gl', //Gallegan
        'gu', //Gujarati
        'ha', //Hausa
        'haw', //Hawaiian
        'hsb', //Upper Sorbian
        'hu', //Hungarian
        'id', //Indonesian
        'ig', //Igbo
        'ja', //Japanese
        'kk', //Kazakh
        'km', //Khmer
        'kn', //Kannada
        'kok', //Konkani
        'jy', //Kirghiz
        'lb', //Luxembourgish
        'lkt', //Lakota
        'ln', //Lingala
        'lo', //Lao
        'ml', //Malayalam
        'mn', //Mongolian
        'mr', //Marathi
        'ms', //Malay
        'my', //Burmese
        'ne', //Nepali
        'nl', //Dutch
        'om', //Oromo
        'or', //Oriva
        'pa', //Panjabi
        'ps', //Pushto
        'si', //Sinhalese
        'smn', //Inari Sami
        'sr', //Serbian
        'sw', //Swahili
        'ta', //Tamil
        'te', //Telugu
        'th', //Thai
        'to', //Tonga
        'tr', //Turkish
        'ug', //Uighur
        'ur', //Urdu
        'uz', //Uzbek
        'vi', //Vietnamese
        'wae', //Walser
        'yi', //Yiddish
        'yo', //Yoruba
        'zh', //Chinese
        'zu'  //Zulu
    ];

    /**
     * Languages that use spellout-ordinal-masculine and spellout-ordinal-feminine
     *
     * @var array<string>
     */
    private static array $mascFemSpelloutOrdinal = [
        'ar', //Arabic
        'ca', //Catalan
        'es', //Spanish : also supports plural forms, as well as a masculine adjective form (? spellout-ordinal-masculine-adjective)
        'fr', //French
        'he', //Hebrew
        'hi', //Hindi
        'it', //Italian
        'pt'  //Portuguese
    ];

    /**
     * Languages that use spellout-ordinal-masculine, spellout-ordinal-feminine, and spellout-ordinal-neuter
     *
     * @var array<string>
     */
    private static array $mascFemNeutSpelloutOrdinal = [
        'bg', //Bulgarian
        'be', //Belarusian
        'el', //Greek
        'hr', //Croatian
        'nb', //Norwegian Bokmål
        'ru', //Russian : also supports a myriad of other cases, too complicated to handle for now
        'sv'  //Swedish : also supports spellout-ordinal-reale ?
    ];

    //even though these do not yet support spellout-ordinal, however they do support digits-ordinal
    /*private static $noSpelloutOrdinal               = [
        'bs', //Bosnian
        'cs', //Czech
        'cy', //Welsh
        'et', //Estonian
        'fa', //Persian
        'fo', //Faroese
        'ga', //Irish
        'hy', //Armenian
        'is', //Icelandic
        'ka', //Georgian
        'kl', //Greenlandic aka Kalaallisut
        'ko', //Korean : supports specific forms spellout-ordinal-native etc. but too complicated to handle for now
        'lt', //Lithuanian
        'lv', //Latvian
        'mk', //Macedonian
        'mt', //Maltese
        'nn', //Norwegian Nynorsk
        'pl', //Polish
        'ro', //Romanian
        'se', //Northern Sami
        'sk', //Slovak
        'sl', //Slovenian
        'sq', //Albanian
        'uq'  //Ukrainian
    ];*/

    /**
     * Whatever does spellout-ordinal-common mean?
     * ChatGPT tells us:
     * In Danish, ordinals are formed by adding "-te" (for most ordinals) or "-ende" (for some specific cases).
     * Danish ordinal formation becomes relatively regular after the first few numbers, with "-te" being the primary suffix.
     * In Danish, ordinals may change depending on gender. For example, "2nd -> second": Anden (for common gender) vs. andet (for neuter gender).
     * Examples:
     *  - "anden plads" (second place)
     *  - "andet hus" (second house) for neuter gender
     *
     * So apparently it is very similar to spellout-ordinal with a few cases using neutral gender.
     *
     * @var array<string>
     */
    private static array $commonNeutSpelloutOrdinal = ['da'];  //Danish

    /**
     * Construct the Liturgy of the Day object.
     *
     * Fetches metadata about all available calendars from the Liturgical Calendar API and
     * initialize the LiturgyOfTheDay object with the locale from the
     * GET parameter "locale". If the GET parameter "nationalcalendar" is
     * set, use it to set the national calendar and the locale. If the GET
     * parameter "diocesancalendar" is set, use it to set the diocesan
     * calendar, national calendar, and the locale. If the GET parameter
     * "timezone" is set, use it to set the timezone.
     *
     * @param string $apiURL The base URL of the Liturgical Calendar API.
     * @param ClientInterface|null $httpClient Optional PSR-18 HTTP client. If not provided, a default Guzzle client is used.
     * @param CacheInterface|null $cache Optional PSR-16 cache. If provided, metadata and calendar data will be cached.
     * @throws \Exception
     */
    public function __construct(string $apiURL, ?ClientInterface $httpClient = null, ?CacheInterface $cache = null)
    {
        $this->psr17Factory = new Psr17Factory();
        $this->httpClient   = $httpClient ?? new Client();
        $this->cache        = $cache;
        $this->MetadataURL  = $apiURL . '/calendars';
        $this->CalendarURL  = $apiURL . '/calendar';
        $this->sendMetadataReq();

        $this->Locale = self::requestedLocale();
        $this->applyNationalCalendar(self::queryParam('nationalcalendar') ?? '');
        $this->applyDiocesanCalendar(self::queryParam('diocesancalendar') ?? '');

        $timezone = self::queryParam('timezone');
        ini_set('date.timezone', $timezone !== null && self::isValidTimezone($timezone) ? $timezone : 'Europe/Vatican');
    }

    /**
     * A query parameter, when it was sent as a single string.
     */
    private static function queryParam(string $name): ?string
    {
        return isset($_GET[$name]) && is_string($_GET[$name]) ? $_GET[$name] : null;
    }

    /**
     * The locale the request asked for, canonicalized; Latin when it asked for none or for one that is not supported.
     */
    private static function requestedLocale(): string
    {
        $localeParam = self::queryParam('locale');
        return $localeParam !== null && LitLocale::isValid($localeParam)
            ? ( \Locale::canonicalize($localeParam) ?? LitLocale::LATIN )
            : LitLocale::LATIN;
    }

    /**
     * Selects the requested national calendar, and its first locale (the Vatican keeps the requested one).
     *
     * @throws \InvalidArgumentException when the API does not know the calendar.
     */
    private function applyNationalCalendar(string $calendarId): void
    {
        if ($calendarId === '') {
            return;
        }
        $this->assertKnownCalendar($calendarId, 'national');
        $this->NationalCalendar = $calendarId;
        $this->CalendarURL     .= '/nation/' . $this->NationalCalendar;
        if ($calendarId !== 'VA') {
            // TODO: allow to request a different locale among those that are supported by the requested calendar
            $this->Locale = self::firstLocale($this->calendarMetadata('national_calendars', $calendarId));
        }
    }

    /**
     * Selects the requested diocesan calendar, and the first locale of its nation.
     *
     * @throws \InvalidArgumentException when the API does not know the calendar.
     */
    private function applyDiocesanCalendar(string $calendarId): void
    {
        if ($calendarId === '') {
            return;
        }
        $this->assertKnownCalendar($calendarId, 'diocesan');
        $this->DiocesanCalendar = $calendarId;
        $this->CalendarURL     .= '/diocese/' . $this->DiocesanCalendar;
        $diocese                = $this->calendarMetadata('diocesan_calendars', $calendarId);
        $nation                 = isset($diocese['nation']) && is_string($diocese['nation']) ? $diocese['nation'] : '';
        // TODO: allow to request a different locale among those that are supported by the requested calendar
        $this->Locale = self::firstLocale($this->calendarMetadata('national_calendars', $nation));
    }

    /**
     * @param 'national'|'diocesan' $kind
     * @throws \InvalidArgumentException when the API's metadata does not list the calendar.
     */
    private function assertKnownCalendar(string $calendarId, string $kind): void
    {
        // Calendar ids are strings; anything else in decoded metadata is not a key to match or list.
        $keys = array_values(array_filter($this->metadataList("{$kind}_calendars_keys"), 'is_string'));
        if (false === in_array($calendarId, $keys, true)) {
            throw new \InvalidArgumentException(
                "Request failed. Requested {$kind} calendar '{$calendarId}' is not supported. "
                . "Supported {$kind} calendars are: " . implode(', ', $keys)
            );
        }
    }

    /**
     * The metadata of one calendar of a metadata list; [] when the list does not have it.
     *
     * @return array<mixed>
     */
    private function calendarMetadata(string $listKey, string $calendarId): array
    {
        foreach ($this->metadataList($listKey) as $calendar) {
            if (is_array($calendar) && isset($calendar['calendar_id']) && $calendar['calendar_id'] === $calendarId) {
                return $calendar;
            }
        }
        return [];
    }

    /**
     * The first locale a calendar's metadata lists; Latin when it lists none.
     *
     * @param array<mixed> $calendar
     */
    private static function firstLocale(array $calendar): string
    {
        $locales = isset($calendar['locales']) && is_array($calendar['locales']) ? $calendar['locales'] : [];
        return isset($locales[0]) && is_string($locales[0]) ? $locales[0] : LitLocale::LATIN;
    }

    /**
     * Sets up the locale and gettext translation environment.
     *
     * We set the locale to either $this->Locale or the language part of $this->Locale (which is the locale
     * from the national calendar if applicable, Latin otherwise), since the national calendar locale is the
     * actual locale used for the translations. The country code shouldn't be too
     * relevant for the translations.
     *
     * We also set up the gettext translation environment, which is used to
     * translate the texts for the liturgical day.
     */
    private function prepareL10N(): void
    {
        $this->baseLocale = \Locale::getPrimaryLanguage($this->Locale) ?? LitLocale::LATIN;
        $localeArray      = [
            $this->Locale . '.utf8',
            $this->Locale . '.UTF-8'
        ];
        if ($this->baseLocale !== $this->Locale) {
            $localeArray[] = $this->baseLocale . '.utf8';
            $localeArray[] = $this->baseLocale . '.UTF-8';
            $localeArray[] = $this->baseLocale . '_' . LitLocale::$primaryRegion[$this->baseLocale] . '.utf8';
            $localeArray[] = $this->baseLocale . '_' . LitLocale::$primaryRegion[$this->baseLocale] . '.UTF-8';
            $localeArray[] = $this->baseLocale . '_' . LitLocale::$primaryRegion[$this->baseLocale];
            $localeArray[] = $this->baseLocale;
        }
        if ($this->baseLocale === $this->Locale) {
            $localeArray[] = $this->Locale . '_' . LitLocale::$primaryRegion[$this->Locale] . '.utf8';
            $localeArray[] = $this->Locale . '_' . LitLocale::$primaryRegion[$this->Locale] . '.UTF-8';
            $localeArray[] = $this->Locale . '_' . LitLocale::$primaryRegion[$this->Locale];
            $localeArray[] = $this->Locale;
        }
        $this->setLocale = setlocale(LC_ALL, $localeArray);
        bindtextdomain('litcal', 'i18n');
        textdomain('litcal');
        $monthDayFmt = \IntlDateFormatter::create(
            $this->Locale,
            \IntlDateFormatter::FULL,
            \IntlDateFormatter::FULL,
            'UTC',
            \IntlDateFormatter::GREGORIAN,
            'd MMMM'
        );
        if ($monthDayFmt === null) {
            throw new \RuntimeException('Failed to create IntlDateFormatter');
        }
        $this->monthDayFmt     = $monthDayFmt;
        $this->numberFormatter = new \NumberFormatter($this->baseLocale, \NumberFormatter::SPELLOUT);
        if (in_array($this->baseLocale, self::$genericSpelloutOrdinal)) {
            $this->numberFormatter->setTextAttribute(\NumberFormatter::DEFAULT_RULESET, '%spellout-ordinal');
        } elseif (in_array($this->baseLocale, self::$mascFemSpelloutOrdinal) || in_array($this->baseLocale, self::$mascFemNeutSpelloutOrdinal)) {
            $this->numberFormatter->setTextAttribute(\NumberFormatter::DEFAULT_RULESET, '%spellout-ordinal-feminine');
        } elseif (in_array($this->baseLocale, self::$commonNeutSpelloutOrdinal)) {
            $this->numberFormatter->setTextAttribute(\NumberFormatter::DEFAULT_RULESET, '%spellout-ordinal-common');
        } else {
            $this->numberFormatter = new \NumberFormatter($this->baseLocale, \NumberFormatter::ORDINAL);
        }
    }

    /** Cache TTL for metadata: 1 week in seconds */
    private const METADATA_CACHE_TTL = 604800;

    /** Cache TTL for calendar data: 1 day in seconds */
    private const CALENDAR_CACHE_TTL = 86400;

    /**
     * Sends a request to the Liturgical Calendar API's /calendars path to retrieve
     * metadata about all available liturgical calendars.
     *
     * If caching is enabled, the metadata will be cached for 1 week.
     *
     * If the request fails, it will die with an error message.
     *
     * If the request succeeds, it will decode the JSON response
     * and store the "litcal_metadata" array in $this->LitCalMetadata.
     *
     * @throws \Exception
     */
    private function sendMetadataReq(): void
    {
        $cacheKey = 'litcal_metadata_' . md5($this->MetadataURL);

        // Try to get from cache first
        if ($this->cache !== null) {
            $cachedMetadata = $this->cache->get($cacheKey);
            if (is_array($cachedMetadata)) {
                /** @var array<string, mixed> $typedMetadata */
                $typedMetadata        = $cachedMetadata;
                $this->LitCalMetadata = $typedMetadata;
                return;
            }
        }

        $request = $this->psr17Factory->createRequest('GET', $this->MetadataURL)
            ->withHeader('Accept', 'application/json');

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new \RuntimeException('Could not send request. HTTP client error: ' . $e->getMessage(), 0, $e);
        }

        $resultStatus = $response->getStatusCode();
        if ($resultStatus !== 200) {
            throw new \RuntimeException('Metadata request failed. HTTP status code: ' . $resultStatus);
        }

        $result = $response->getBody()->getContents();

        /** @var array<string, mixed>|null $responseData */
        $responseData = json_decode($result, true);
        if (JSON_ERROR_NONE !== json_last_error() || !is_array($responseData)) {
            throw new \RuntimeException('Metadata request failed. Could not decode metadata JSON data. ' . json_last_error_msg());
        }

        $litcalMetadata = $responseData['litcal_metadata'] ?? [];
        if (is_array($litcalMetadata)) {
            /** @var array<string, mixed> $typedMetadata */
            $typedMetadata        = $litcalMetadata;
            $this->LitCalMetadata = $typedMetadata;

            // Store in cache
            if ($this->cache !== null) {
                if (!$this->cache->set($cacheKey, $typedMetadata, self::METADATA_CACHE_TTL)) {
                    error_log('Failed to cache metadata for key: ' . $cacheKey);
                }
            }
        }
    }


    /**
     * Sends a request to the calendar API at $this->CalendarURL
     * with the Accept-Language header set to $this->Locale and the
     * Accept header set to application/json.
     *
     * If caching is enabled, the calendar data will be cached for 1 day.
     *
     * If the request fails, it will die with an error message.
     *
     * If the request succeeds, it will decode the JSON response
     * and store the "litcal" array in $this->LitCalData.
     */
    private function sendReq(): void
    {
        $cacheKey = 'litcal_calendar_' . md5($this->CalendarURL . '_' . $this->Locale);

        // Try to get from cache first
        if ($this->cache !== null) {
            $cachedData = $this->cache->get($cacheKey);
            if (is_array($cachedData)) {
                /** @var array<int, array<string, mixed>> $typedData */
                $typedData        = $cachedData;
                $this->LitCalData = $typedData;
                return;
            }
        }

        $body    = $this->psr17Factory->createStream(http_build_query(['year_type' => 'CIVIL']));
        $request = $this->psr17Factory->createRequest('POST', $this->CalendarURL)
            ->withHeader('Accept-Language', $this->Locale)
            ->withHeader('Accept', 'application/json')
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withBody($body);

        try {
            $response = $this->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new \RuntimeException('Could not send request. HTTP client error: ' . $e->getMessage(), 0, $e);
        }

        $resultStatus = $response->getStatusCode();
        if ($resultStatus !== 200) {
            throw new \RuntimeException(
                "Request to API /calendar route failed at URL '{$this->CalendarURL}'. HTTP status code: " . $resultStatus
            );
        }

        $result = $response->getBody()->getContents();

        /** @var array<string, mixed>|null $jsonData */
        $jsonData = json_decode($result, true);
        if (JSON_ERROR_NONE !== json_last_error() || !is_array($jsonData)) {
            throw new \RuntimeException('Request failed. Could not decode calendar JSON data. ' . json_last_error_msg());
        }

        if (false === array_key_exists('litcal', $jsonData)) {
            throw new \RuntimeException('Request failed. Cannot elaborate JSON data.');
        }

        $litcal = $jsonData['litcal'];
        /** @var array<int, array<string, mixed>> $litcalData */
        $litcalData       = is_array($litcal) ? $litcal : [];
        $this->LitCalData = $litcalData;

        // Store in cache
        if ($this->cache !== null) {
            if (!$this->cache->set($cacheKey, $litcalData, self::CALENDAR_CACHE_TTL)) {
                error_log('Failed to cache calendar data for key: ' . $cacheKey);
            }
        }
    }

    /**
     * This function takes the LitCal data and filters out only the events for today.
     * It then converts each of these events into a LiturgicalEvent object, and calls prepareMainText
     * to generate the main text and optional SSML for each event. Finally, it creates a new LitCalFeedItem
     * for each event and adds it to the $this->LitCalFeed array.
     */
    private function filterEventsToday(): void
    {
        $dateToday    = new \DateTime('now', new \DateTimeZone('UTC'));
        $dateTodayStr = $dateToday->format('Y-m-d');
        // For the publishDate, add 15 minutes offset
        $publishDate = clone $dateToday;
        $publishDate->add(new \DateInterval('PT15M'));
        $idx = 0;
        foreach ($this->LitCalData as $value) {
            // API returns RFC 3339 datetime strings like "2018-05-21T00:00:00+00:00"
            // Extract date portion (YYYY-MM-DD) directly from string for performance
            $dateValue    = isset($value['date']) && is_string($value['date']) ? $value['date'] : '';
            $eventDateStr = substr($dateValue, 0, 10);
            if ($eventDateStr === $dateTodayStr) {
                // retransform each entry from an associative array to a LiturgicalEvent class object
                $event                                     = new LiturgicalEvent($value);
                ['mainText' => $mainText, 'ssml' => $ssml] = $this->prepareMainText($event, $idx);
                $titleText                                 = _('Liturgy of the Day') . ' ';
                if ($this->baseLocale === LitLocale::ENGLISH) {
                    $titleText .= $event->date->format('F jS');
                } else {
                    $titleText .= $this->monthDayFmt->format($event->date->format('U'));
                }
                $this->LitCalFeed[] = new LitCalFeedItem($event, $publishDate, $titleText, $mainText, $ssml);
                $idx++;
            }
        }
    }

    private static function detectRomanNumeral(string $str): int|false
    {
        if (preg_match(self::ROMAN_NUMERAL_PATTERN_1_34, $str, $matches) === 1) {
            return self::ROMAN_TO_ARABIC_MAPPING[$matches[1]];
        }
        return false;
    }

    /**
     * The Common a celebration below the rank of Feast is said from, as the API words it in the requested language,
     * Latin included; '' for the Proper, a higher rank, or when the API sent none. No phrase is built here.
     */
    private function commonPhrase(LiturgicalEvent $event): string
    {
        return $event->grade < LitGrade::FEAST->value ? $event->commonLcl : '';
    }

    /**
     * A list from the calendars metadata; [] when the API did not send it.
     *
     * @return array<mixed>
     */
    private function metadataList(string $key): array
    {
        return isset($this->LitCalMetadata[$key]) && is_array($this->LitCalMetadata[$key]) ? $this->LitCalMetadata[$key] : [];
    }

    /** Sundays whose grade need not be said ("Feast of the Lord"): Ordinary Time, Advent, Lent and Easter. */
    private const SUNDAY_TAG_PATTERNS = [
        '/OrdSunday[0-9]{1,2}(_vigil){0,1}/',
        '/Advent[1-4](_vigil){0,1}/',
        '/Lent[1-5](_vigil){0,1}/',
        '/Easter[1-7](_vigil){0,1}/'
    ];

    /**
     * The Alexa voice and SSML language for each base locale; any other speaks with Joanna in the request's locale.
     * https://developer.amazon.com/it-IT/docs/alexa/custom-skills/speech-synthesis-markup-language-ssml-reference.html#supported-locales-for-the-xmllang-attribute
     */
    private const VOICES = [
        // Supported voices: Ivy, Joanna, Joey, Justin, Kendra, Kimberly, Matthew, Salli
        'en' => ['Joanna', 'en-US'],
        // Supported voices: Conchita, Enrique, Lucia
        'es' => ['Conchita', 'es-ES'],
        // Supported voices: Celine, Lea, Mathieu
        'fr' => ['Celine', 'fr-FR'],
        // Supported voice: Hans, Marlene, Vicki
        'de' => ['Marlene', 'de-DE'],
        // Supported voices: Carla, Giorgio, Bianca
        'it' => ['Carla', 'it-IT'],
        // Supported voices: Vitoria, Camila, Ricardo
        'pt' => ['Vitoria', 'pt-BR'],
    ];

    /**
     * Prepares the main text for a given LiturgicalEvent, given its index in the LitCalFeed array.
     *
     * This function takes into account the grade of the event and its relative position in the LitCalFeed array
     * and returns a string that can be used as the main text for that event.
     *
     * @param LiturgicalEvent $event The LiturgicalEvent to generate the main text for.
     * @param int $idx The index of the LiturgicalEvent in the LitCalFeed array.
     * @return array{mainText: string, ssml: string|null} A two-element array containing the main text and the SSML string.
     */
    private function prepareMainText(LiturgicalEvent $event, int $idx): array
    {
        $isSunday = self::isSundayOrdAdvLentEaster($event->tag);
        if ($isSunday) {
            $this->spellOutSundayNumber($event);
        }

        if ($event->grade === LitGrade::WEEKDAY->value) {
            /**translators: CTXT: weekdays, followed by the name of the day exactly as the API gives it, in the nominative, then a full stop. */
            return ['mainText' => _('Today is') . ' ' . $event->name . '.', 'ssml' => null];
        }

        $mainText = $this->celebrationSentence($event, $idx, $isSunday);
        $mainText = preg_replace('/  +/', ' ', $mainText) ?? $mainText;
        $mainText = $this->applyManualFixes($mainText);
        return ['mainText' => $mainText, 'ssml' => $this->buildSsml($mainText)];
    }

    private static function isSundayOrdAdvLentEaster(string $tag): bool
    {
        foreach (self::SUNDAY_TAG_PATTERNS as $pattern) {
            if (preg_match($pattern, $tag) === 1) {
                return true;
            }
        }
        return false;
    }

    /**
     * "XXIII Sunday …" reads as "Twenty-third Sunday …", in the language's own ordinal words.
     */
    private function spellOutSundayNumber(LiturgicalEvent $event): void
    {
        $startsWithRoman = self::detectRomanNumeral($event->name);
        if ($startsWithRoman !== false) {
            $replacement  = $this->numberFormatter->format($startsWithRoman);
            $replacedName = preg_replace(self::ROMAN_NUMERAL_PATTERN_1_34, $replacement . ' ', $event->name);
            $event->name  = $replacedName ?? $event->name;
        }
    }

    /**
     * The sentence for anything above a weekday: a vigil Mass, a celebration below a higher solemnity (with its
     * Common), or a higher solemnity.
     */
    private function celebrationSentence(LiturgicalEvent $event, int $idx, bool $isSunday): string
    {
        if ($event->isVigilMass) {
            return $this->vigilSentence($event, $isSunday);
        }
        if ($event->grade < LitGrade::HIGHER_SOLEMNITY->value) {
            return trim($this->daySentence($event, $idx, $isSunday) . ' ' . $this->commonPhrase($event));
        }
        return sprintf(
            /**translators: CTXT: higher grade solemnity with precedence over other solemnities. 1. (also|''), 2. name of the festivity. %2$s is the name exactly as the API gives it, in the nominative: it cannot be declined, so word the sentence around it (a colon may help). */
            _('Today is %1$s the day of %2$s.'),
            $this->also($idx),
            $event->name
        );
    }

    private function vigilSentence(LiturgicalEvent $event, bool $isSunday): string
    {
        $name = trim(str_replace(_('Vigil Mass'), '', $event->name));
        if ($isSunday) {
            return sprintf(
                /**translators: 1. name of the festivity. %1$s is the name exactly as the API gives it, in the nominative: it cannot be declined, so word the sentence around it (a colon may help). */
                _('This evening there will be a Vigil Mass for the %1$s.'),
                $name
            );
        }
        return sprintf(
            /**translators: 1. grade of the festivity, 2. name of the festivity. %2$s is the name exactly as the API gives it, in the nominative: it cannot be declined, so word the sentence around it (a colon may help). */
            _('This evening there will be a Vigil Mass for the %1$s %2$s.'),
            $this->gradeLabel($event->grade),
            $name
        );
    }

    /**
     * The sentence for a celebration below a higher solemnity, before its Common.
     */
    private function daySentence(LiturgicalEvent $event, int $idx, bool $isSunday): string
    {
        if ($event->displayGrade !== null) {
            return $this->displayGradeSentence($event, $idx, $event->displayGrade);
        }
        if ($event->grade === LitGrade::FEAST_LORD->value) {
            return $isSunday
                ? sprintf(
                    /**translators: CTXT: Sundays. 1. (also|''), 2. name of the festivity. %2$s is the name exactly as the API gives it, in the nominative: it cannot be declined, so word the sentence around it (a colon may help). */
                    _('Today is %1$s the %2$s.'),
                    $this->also($idx),
                    $event->name
                )
                : sprintf(
                    /**translators: CTXT: Feast of the Lord. 1. (also|''), 2. grade of the festivity, 3. name of the festivity. %3$s is the name exactly as the API gives it, in the nominative: it cannot be declined, so word the sentence around it (a colon may help). */
                    _('Today is %1$s the %2$s, %3$s.'),
                    $this->also($idx),
                    LitGrade::FEAST_LORD->i18n($this->Locale, false),
                    $event->name
                );
        }
        if (strpos($event->tag, 'SatMemBVM') !== false) {
            return sprintf(
                /**translators: CTXT: Saturday memorial BVM. 1. (also|''), 2. name of the festivity */
                _('Today is %1$s the %2$s.'),
                $this->also($idx),
                $event->name
            );
        }
        return sprintf(
            /**translators: CTXT: (optional) memorial or feast. 1. (also|''), 2. grade of the festivity, 3. name of the festivity. %3$s is the name exactly as the API gives it, in the nominative: it cannot be declined, so word the sentence around it (a colon may help). */
            _('Today is %1$s the %2$s of %3$s.'),
            $this->also($idx),
            $this->gradeLabel($event->grade),
            $event->name
        );
    }

    /**
     * The sentence when the API gives the grade as it should be displayed ('' when it should not be said).
     */
    private function displayGradeSentence(LiturgicalEvent $event, int $idx, string $displayGrade): string
    {
        if ($displayGrade === '') {
            return sprintf(
                /**translators: 1. (also|''), 2. name of the festivity */
                _('Today is %1$s the %2$s.'),
                $this->also($idx),
                $event->name
            );
        }
        return sprintf(
            /**translators: 1. (also|''), 2. grade of the festivity, 3. name of the festivity */
            _('Today is %1$s the %2$s of %3$s.'),
            $this->also($idx),
            $displayGrade,
            $event->name
        );
    }

    /**
     * "also" for every celebration of the day after the first.
     */
    private function also(int $idx): string
    {
        return $idx > 0 ? _('also') : '';
    }

    private function gradeLabel(int $grade): string
    {
        return LitGrade::tryFrom($grade)?->i18n($this->Locale, false) ?? '';
    }

    private function applyManualFixes(string $mainText): string
    {
        foreach (LiturgyOfTheDay::MANUAL_FIXES[$this->baseLocale] ?? [] as $pattern => $replacement) {
            $mainText = preg_replace($pattern, $replacement, $mainText) ?? $mainText;
        }
        return $mainText;
    }

    /**
     * The SSML for the main text, in the voice for the locale, with the phonetic fixes; null if it cannot be built.
     */
    private function buildSsml(string $mainText): ?string
    {
        $speak                  = new \SimpleXMLElement('<speak></speak>');
        $voice                  = $speak->addChild('voice');
        $lang                   = $voice->addChild('lang', htmlspecialchars($mainText, ENT_XML1, 'UTF-8'));
        [$voiceName, $language] = self::VOICES[$this->baseLocale] ?? ['Joanna', str_replace('_', '-', $this->Locale)];
        $voice->addAttribute('name', $voiceName);
        $lang->addAttribute('xml:lang', $language, 'http://www.w3.org/XML/1998/namespace');

        $speakXml = $speak->asXML();
        if ($speakXml === false) {
            return null;
        }
        $dom                     = new \DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput       = false;
        $dom->loadXML($speakXml);
        $ssml = $dom->saveXML($dom->documentElement);
        if ($ssml === false) {
            return null;
        }
        // Fix some phonetic pronunciations
        foreach (LiturgyOfTheDay::PHONETIC_PRONUNCATION_MAPPING as $key => $value) {
            if (preg_match($key, $mainText) === 1) {
                $ssml = preg_replace($key, $value, $ssml) ?? $ssml;
            }
        }
        return $ssml;
    }

    /**
     * Determines if the given timezone is valid.
     */
    private static function isValidTimezone(string $timezone): bool
    {
        return in_array($timezone, \DateTimeZone::listIdentifiers(), true);
    }

    /**
     * Sends the Alexa Flash Briefing response.
     *
     * This method will send either a single JSON object or an array of JSON objects, depending on the number of
     * LiturgicalEvent objects in the LitCalFeed array. If the LitCalFeed array contains only one event, it will
     * send the JSON representation of the single event. If the LitCalFeed array contains more than one event,
     * it will send the JSON representation of the LitCalFeed array itself.
     *
     * Uses PSR-7 Response and Laminas SapiEmitter for standards-compliant output.
     */
    private function sendResponse(): void
    {
        $emitter = new SapiEmitter();

        if (count($this->LitCalFeed) === 0) {
            $body     = $this->psr17Factory->createStream(
                json_encode(['error' => 'Missing data from response: LitCalFeed is empty']) ?: ''
            );
            $response = $this->psr17Factory->createResponse(500)
                ->withHeader('Content-Type', 'application/json')
                ->withBody($body);
            $emitter->emit($response);
            return;
        }

        $data = count($this->LitCalFeed) === 1
            ? $this->LitCalFeed[0]
            : $this->LitCalFeed;

        $jsonData = json_encode($data);
        if ($jsonData === false) {
            error_log('Failed to encode response data: ' . json_last_error_msg());
            $body     = $this->psr17Factory->createStream(
                json_encode(['error' => 'Failed to encode response data']) ?: ''
            );
            $response = $this->psr17Factory->createResponse(500)
                ->withHeader('Content-Type', 'application/json')
                ->withBody($body);
            $emitter->emit($response);
            return;
        }

        $body     = $this->psr17Factory->createStream($jsonData);
        $response = $this->psr17Factory->createResponse(200)
            ->withHeader('Content-Type', 'application/json')
            ->withBody($body);

        $emitter->emit($response);
    }

    /**
     * Initializes the LiturgicalCalendar\AlexaNewsBrief\LiturgyOfTheDay object.
     *
     * This method will call the other methods in the correct order to generate and send the Alexa Flash Briefing response.
     */
    public function init(): void
    {
        $this->sendReq();
        $this->prepareL10N();
        $this->filterEventsToday();
        $this->sendResponse();
    }
}
