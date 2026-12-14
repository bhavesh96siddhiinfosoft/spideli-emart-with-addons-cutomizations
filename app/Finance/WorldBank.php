<?php

namespace App\Finance;

use Illuminate\Support\Facades\Http;

/**
 * F56 ("Reports after tests" 56, 14 Dec 2026): economic indicators from the World Bank, the client's example of a data
 * source (data.worldbank.org/indicator, "Economy & Growth").
 *
 * 1. The file the World Bank gives, imported as downloaded: the CSV (API_{code}_DS2_...csv: a few information lines, then
 *    Country Name, Country Code, Indicator Name, Indicator Code, 1960 ... 2024) or the zip that holds it.
 * 2. The World Bank's free API (api.worldbank.org/v2, no key): the indicators the admin lists are fetched every week for
 *    the countries of the Finance regions (finance:daily, at most once in 6 days; "Fetch now" in the panel).
 *
 * Both write economic_indicators (one record per country and indicator: the latest year with a value) and
 * economic_indicator_history (the last 20 years), as the CSV import does. The World Bank's aggregates (regions, income
 * groups) are skipped; its 3-letter country codes become the 2-letter ones the app uses.
 */
class WorldBank
{
    public const SOURCE = 'World Bank (WDI)';
    public const API = 'https://api.worldbank.org/v2/';
    public const STATE = 'economic_indicator_feed/worldbank';
    public const HISTORY_YEARS = 20;
    public const EVERY_DAYS = 6;
    /** Suggested to the admin: GDP growth, inflation, GDP per capita growth, unemployment, current account, gross savings. */
    public const SUGGESTED = ['NY.GDP.MKTP.KD.ZG', 'FP.CPI.TOTL.ZG', 'NY.GDP.PCAP.KD.ZG', 'SL.UEM.TOTL.ZS', 'BN.CAB.XOKA.GD.ZS', 'NY.GNS.ICTR.ZS'];

    /** ISO 3166 alpha-3 (World Bank country codes) => alpha-2. */
    public const ISO3 = [
        'AFG' => 'AF', 'ALA' => 'AX', 'ALB' => 'AL', 'DZA' => 'DZ', 'ASM' => 'AS', 'AND' => 'AD', 'AGO' => 'AO', 'AIA' => 'AI', 'ATA' => 'AQ', 'ATG' => 'AG',
        'ARG' => 'AR', 'ARM' => 'AM', 'ABW' => 'AW', 'AUS' => 'AU', 'AUT' => 'AT', 'AZE' => 'AZ', 'BHS' => 'BS', 'BHR' => 'BH', 'BGD' => 'BD', 'BRB' => 'BB',
        'BLR' => 'BY', 'BEL' => 'BE', 'BLZ' => 'BZ', 'BEN' => 'BJ', 'BMU' => 'BM', 'BTN' => 'BT', 'BOL' => 'BO', 'BES' => 'BQ', 'BIH' => 'BA', 'BWA' => 'BW',
        'BVT' => 'BV', 'BRA' => 'BR', 'IOT' => 'IO', 'BRN' => 'BN', 'BGR' => 'BG', 'BFA' => 'BF', 'BDI' => 'BI', 'CPV' => 'CV', 'KHM' => 'KH', 'CMR' => 'CM',
        'CAN' => 'CA', 'CYM' => 'KY', 'CAF' => 'CF', 'TCD' => 'TD', 'CHL' => 'CL', 'CHN' => 'CN', 'CXR' => 'CX', 'CCK' => 'CC', 'COL' => 'CO', 'COM' => 'KM',
        'COG' => 'CG', 'COD' => 'CD', 'COK' => 'CK', 'CRI' => 'CR', 'CIV' => 'CI', 'HRV' => 'HR', 'CUB' => 'CU', 'CUW' => 'CW', 'CYP' => 'CY', 'CZE' => 'CZ',
        'DNK' => 'DK', 'DJI' => 'DJ', 'DMA' => 'DM', 'DOM' => 'DO', 'ECU' => 'EC', 'EGY' => 'EG', 'SLV' => 'SV', 'GNQ' => 'GQ', 'ERI' => 'ER', 'EST' => 'EE',
        'SWZ' => 'SZ', 'ETH' => 'ET', 'FLK' => 'FK', 'FRO' => 'FO', 'FJI' => 'FJ', 'FIN' => 'FI', 'FRA' => 'FR', 'GUF' => 'GF', 'PYF' => 'PF', 'ATF' => 'TF',
        'GAB' => 'GA', 'GMB' => 'GM', 'GEO' => 'GE', 'DEU' => 'DE', 'GHA' => 'GH', 'GIB' => 'GI', 'GRC' => 'GR', 'GRL' => 'GL', 'GRD' => 'GD', 'GLP' => 'GP',
        'GUM' => 'GU', 'GTM' => 'GT', 'GGY' => 'GG', 'GIN' => 'GN', 'GNB' => 'GW', 'GUY' => 'GY', 'HTI' => 'HT', 'HMD' => 'HM', 'VAT' => 'VA', 'HND' => 'HN',
        'HKG' => 'HK', 'HUN' => 'HU', 'ISL' => 'IS', 'IND' => 'IN', 'IDN' => 'ID', 'IRN' => 'IR', 'IRQ' => 'IQ', 'IRL' => 'IE', 'IMN' => 'IM', 'ISR' => 'IL',
        'ITA' => 'IT', 'JAM' => 'JM', 'JPN' => 'JP', 'JEY' => 'JE', 'JOR' => 'JO', 'KAZ' => 'KZ', 'KEN' => 'KE', 'KIR' => 'KI', 'PRK' => 'KP', 'KOR' => 'KR',
        'KWT' => 'KW', 'KGZ' => 'KG', 'LAO' => 'LA', 'LVA' => 'LV', 'LBN' => 'LB', 'LSO' => 'LS', 'LBR' => 'LR', 'LBY' => 'LY', 'LIE' => 'LI', 'LTU' => 'LT',
        'LUX' => 'LU', 'MAC' => 'MO', 'MDG' => 'MG', 'MWI' => 'MW', 'MYS' => 'MY', 'MDV' => 'MV', 'MLI' => 'ML', 'MLT' => 'MT', 'MHL' => 'MH', 'MTQ' => 'MQ',
        'MRT' => 'MR', 'MUS' => 'MU', 'MYT' => 'YT', 'MEX' => 'MX', 'FSM' => 'FM', 'MDA' => 'MD', 'MCO' => 'MC', 'MNG' => 'MN', 'MNE' => 'ME', 'MSR' => 'MS',
        'MAR' => 'MA', 'MOZ' => 'MZ', 'MMR' => 'MM', 'NAM' => 'NA', 'NRU' => 'NR', 'NPL' => 'NP', 'NLD' => 'NL', 'NCL' => 'NC', 'NZL' => 'NZ', 'NIC' => 'NI',
        'NER' => 'NE', 'NGA' => 'NG', 'NIU' => 'NU', 'NFK' => 'NF', 'MKD' => 'MK', 'MNP' => 'MP', 'NOR' => 'NO', 'OMN' => 'OM', 'PAK' => 'PK', 'PLW' => 'PW',
        'PSE' => 'PS', 'PAN' => 'PA', 'PNG' => 'PG', 'PRY' => 'PY', 'PER' => 'PE', 'PHL' => 'PH', 'PCN' => 'PN', 'POL' => 'PL', 'PRT' => 'PT', 'PRI' => 'PR',
        'QAT' => 'QA', 'REU' => 'RE', 'ROU' => 'RO', 'RUS' => 'RU', 'RWA' => 'RW', 'BLM' => 'BL', 'SHN' => 'SH', 'KNA' => 'KN', 'LCA' => 'LC', 'MAF' => 'MF',
        'SPM' => 'PM', 'VCT' => 'VC', 'WSM' => 'WS', 'SMR' => 'SM', 'STP' => 'ST', 'SAU' => 'SA', 'SEN' => 'SN', 'SRB' => 'RS', 'SYC' => 'SC', 'SLE' => 'SL',
        'SGP' => 'SG', 'SXM' => 'SX', 'SVK' => 'SK', 'SVN' => 'SI', 'SLB' => 'SB', 'SOM' => 'SO', 'ZAF' => 'ZA', 'SGS' => 'GS', 'SSD' => 'SS', 'ESP' => 'ES',
        'LKA' => 'LK', 'SDN' => 'SD', 'SUR' => 'SR', 'SJM' => 'SJ', 'SWE' => 'SE', 'CHE' => 'CH', 'SYR' => 'SY', 'TWN' => 'TW', 'TJK' => 'TJ', 'TZA' => 'TZ',
        'THA' => 'TH', 'TLS' => 'TL', 'TGO' => 'TG', 'TKL' => 'TK', 'TON' => 'TO', 'TTO' => 'TT', 'TUN' => 'TN', 'TUR' => 'TR', 'TKM' => 'TM', 'TCA' => 'TC',
        'TUV' => 'TV', 'UGA' => 'UG', 'UKR' => 'UA', 'ARE' => 'AE', 'GBR' => 'GB', 'USA' => 'US', 'UMI' => 'UM', 'URY' => 'UY', 'UZB' => 'UZ', 'VUT' => 'VU',
        'VEN' => 'VE', 'VNM' => 'VN', 'VGB' => 'VG', 'VIR' => 'VI', 'WLF' => 'WF', 'ESH' => 'EH', 'YEM' => 'YE', 'ZMB' => 'ZM', 'ZWE' => 'ZW',
        'XKX' => 'XK',   // Kosovo (the World Bank's code)
    ];

    private $db;

    public function __construct(Firestore $db = null)
    {
        $this->db = $db ?: app(Firestore::class);
    }

    /* ------------------------------------------------------------ the downloaded file */

    /** Whether a CSV text is the World Bank's layout (its header row somewhere in the first lines). */
    public static function isWorldBankCsv($text)
    {
        return self::headerLine(preg_split('/\r\n|\n|\r/', (string)$text)) !== null;
    }

    private static function headerLine(array $lines)
    {
        foreach (array_slice($lines, 0, 10) as $i => $l) {
            $cells = array_map('trim', str_getcsv($l));
            if (($cells[0] ?? '') === 'Country Name' && in_array('Country Code', $cells, true) && in_array('Indicator Code', $cells, true)) {
                return $i;
            }
        }
        return null;
    }

    /** The CSV text of an uploaded file: the file itself, or the API_... CSV inside a World Bank zip. */
    public static function textOf($path)
    {
        $head = (string)@file_get_contents($path, false, null, 0, 4);
        if ($head === "PK\x03\x04") {
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) {
                throw new FinanceException('invalid', 'This zip file cannot be opened.');
            }
            $text = null;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = basename((string)$zip->getNameIndex($i));
                if (preg_match('/^API_.*\.csv$/i', $name) && $zip->statIndex($i)['size'] < 20 * 1024 * 1024) {
                    $text = $zip->getFromIndex($i);
                    break;
                }
            }
            $zip->close();
            if ($text === null || $text === false) {
                throw new FinanceException('invalid', 'This zip has no World Bank data file (API_….csv).');
            }
            return $text;
        }
        return (string)file_get_contents($path);
    }

    /**
     * The series of a World Bank CSV: [[iso2, countryName, indicatorCode, indicatorName, [year => value]]]. Aggregates and
     * countries without a value are left out.
     */
    public static function parseCsv($text)
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', (string)$text);
        $lines = preg_split('/\r\n|\n|\r/', $text);
        $h = self::headerLine($lines);
        if ($h === null) {
            throw new FinanceException('invalid', 'This is not a World Bank data file (no "Country Name, Country Code, Indicator Name, Indicator Code" row).');
        }
        $head = array_map('trim', str_getcsv($lines[$h]));
        $col = array_flip($head);
        $years = [];
        foreach ($head as $i => $c) {
            if (preg_match('/^(19|20)\d\d$/', $c)) {
                $years[$i] = (int)$c;
            }
        }
        $out = [];
        foreach (array_slice($lines, $h + 1) as $l) {
            if (trim($l) === '') {
                continue;
            }
            $c = str_getcsv($l);
            $iso2 = self::ISO3[strtoupper(trim($c[$col['Country Code']] ?? ''))] ?? null;
            if (!$iso2) {
                continue;   // an aggregate (Africa Eastern and Southern, World, Low income, ...)
            }
            $values = [];
            foreach ($years as $i => $y) {
                $v = trim((string)($c[$i] ?? ''));
                if ($v !== '' && is_numeric($v)) {
                    $values[$y] = (float)$v;
                }
            }
            if ($values) {
                $out[] = [$iso2, trim($c[$col['Country Name']] ?? ''), trim($c[$col['Indicator Code']] ?? ''), trim($c[$col['Indicator Name']] ?? ''), $values];
            }
        }
        return $out;
    }

    /** The series of a World Bank API answer ([meta, rows]). */
    public static function parseApi(array $json)
    {
        $by = [];
        foreach ((array)($json[1] ?? []) as $r) {
            $iso2 = strtoupper((string)($r['country']['id'] ?? ''));
            $iso3 = strtoupper((string)($r['countryiso3code'] ?? ''));
            if (isset(self::ISO3[$iso3])) {
                $iso2 = self::ISO3[$iso3];
            }
            if (!preg_match('/^[A-Z]{2}$/', $iso2) || !in_array($iso2, self::ISO3, true) || !is_numeric($r['value'] ?? null) || !preg_match('/^\d{4}$/', (string)($r['date'] ?? ''))) {
                continue;
            }
            $code = (string)($r['indicator']['id'] ?? '');
            $k = $iso2 . '|' . $code;
            $by[$k] = $by[$k] ?? [$iso2, (string)($r['country']['value'] ?? ''), $code, (string)($r['indicator']['value'] ?? ''), []];
            $by[$k][4][(int)$r['date']] = (float)$r['value'];
        }
        return array_values($by);
    }

    /** The 2-letter countries of the Finance regions ([] = none set). */
    public function regionCountries()
    {
        $out = [];
        foreach ((new Regions($this->db))->all() as $r) {
            $cc = strtoupper((string)($r['countryCode'] ?? ''));
            if (!empty($r['financeEnabled']) && preg_match('/^[A-Z]{2}$/', $cc)) {
                $out[$cc] = true;
            }
        }
        $out = array_keys($out);
        sort($out);
        return $out;
    }

    /**
     * Writes the series: one economic_indicators record per country and indicator (the latest year with a value; the
     * one before it becomes previousValue), and the last 20 years in economic_indicator_history. $only = the countries
     * to keep ([] = all). A record already there keeps its "published" and display order. Returns [records, created].
     */
    public function store(array $series, array $only = [], $reason = 'file')
    {
        $existing = [];
        foreach ($this->db->query('economic_indicators', [], [], 5000) as $d) {
            $existing[strtoupper($d['data']['country'] ?? '') . '|' . ($d['data']['code'] ?? '')] = $d;
        }
        $writes = [];
        $records = 0;
        $created = 0;
        $tz = new \DateTimeZone(config('app.timezone'));
        foreach ($series as [$iso2, $countryName, $code, $name, $values]) {
            if (($only && !in_array($iso2, $only, true)) || $code === '' || !$values) {
                continue;
            }
            ksort($values);
            $last = max(array_keys($values));
            $old = $existing[$iso2 . '|' . $code] ?? null;
            $prevYears = array_values(array_filter(array_keys($values), function ($y) use ($last) { return $y < $last; }));
            $rec = [
                'country' => $iso2, 'code' => $code, 'name' => $name !== '' ? $name : $code, 'value' => round($values[$last], 6),
                'unit' => strpos($name, '%') !== false ? '%' : '', 'period' => (string)$last,
                'periodEnd' => new \DateTimeImmutable($last . '-12-31', $tz), 'source' => self::SOURCE,
                'sourceUrl' => 'https://data.worldbank.org/indicator/' . rawurlencode($code) . '?locations=' . $iso2,
                'published' => $old ? ($old['data']['published'] ?? false) : false, 'order' => $old ? (int)($old['data']['order'] ?? 0) : 0,
                'updatedAt' => Value::serverTimestamp(),
            ];
            if ($prevYears) {
                $rec['previousValue'] = round($values[max($prevYears)], 6);
            }
            $id = $old ? $old['id'] : Money::random(20);
            $writes[] = $this->db->write($old ? 'update' : 'create', 'economic_indicators/' . $id, $old ? $rec : $rec + ['createdAt' => Value::serverTimestamp()]);
            foreach ($values as $y => $v) {
                if ($y > $last - self::HISTORY_YEARS) {
                    $writes[] = $this->db->write('set', 'economic_indicator_history/' . $id . '_' . $y,
                        ['indicatorId' => $id, 'period' => (string)$y, 'periodEnd' => new \DateTimeImmutable($y . '-12-31', $tz), 'value' => round($v, 6)]);
                }
            }
            $existing[$iso2 . '|' . $code] = ['id' => $id, 'data' => $rec];
            $records++;
            $created += $old ? 0 : 1;
        }
        foreach (array_chunk($writes, 400) as $chunk) {
            $chunk[] = Audit::write($this->db, 'content.worldbank_' . $reason, 'economic_indicators', 'worldbank', null, ['writes' => count($chunk)]);
            $this->db->batch($chunk);
        }
        return [$records, $created];
    }

    /** Imports a downloaded World Bank file (CSV or its zip), keeping the countries of the Finance regions. */
    public function importFile($path)
    {
        $series = self::parseCsv(self::textOf($path));
        if (!$series) {
            throw new FinanceException('invalid', 'The file has no country with a value.');
        }
        $only = $this->regionCountries();
        [$records, $created] = $this->store($series, $only, 'file');
        if (!$records) {
            throw new FinanceException('invalid', 'None of the countries of your Finance regions is in this file.');
        }
        return ['rows' => $records, 'created' => $created, 'countries' => $only];
    }

    /* ------------------------------------------------------------ the weekly feed */

    public function state()
    {
        $doc = $this->db->get(self::STATE);
        return $doc ? $doc['data'] : [];
    }

    /** The indicator codes the feed fetches (letters, digits and dots, e.g. NY.GDP.MKTP.KD.ZG). */
    public static function codes($text)
    {
        $codes = array_values(array_unique(array_filter(array_map(function ($c) { return strtoupper(trim($c)); }, preg_split('/[\s,;]+/', (string)$text)), 'strlen')));
        foreach ($codes as $c) {
            if (!preg_match('/^[A-Z0-9]{2,}(\.[A-Z0-9_]+){1,6}$/', $c)) {
                throw new FinanceException('invalid', 'Not a World Bank indicator code: ' . $c . ' (e.g. NY.GDP.MKTP.KD.ZG).');
            }
        }
        if (count($codes) > 30) {
            throw new FinanceException('invalid', 'At most 30 indicators.');
        }
        return $codes;
    }

    /** Saves the feed's settings (on / off, the indicator codes): audited. */
    public function configure($enabled, $codesText, $by)
    {
        $codes = self::codes($codesText);
        if ($enabled && !$codes) {
            throw new FinanceException('invalid', 'List at least one indicator code to turn the feed on.');
        }
        $before = $this->state();
        $this->db->batch([
            $this->db->write('merge', self::STATE, ['enabled' => (bool)$enabled, 'indicators' => $codes, 'changedBy' => (string)$by, 'changedAt' => Value::serverTimestamp()]),
            Audit::write($this->db, 'content.worldbank_feed', 'economic_indicator_feed', 'worldbank',
                ['enabled' => $before['enabled'] ?? false, 'indicators' => $before['indicators'] ?? []], ['enabled' => (bool)$enabled, 'indicators' => $codes]),
        ]);
    }

    /**
     * Fetches the listed indicators for the Finance regions' countries and stores them. $force = "Fetch now" (else: only
     * when on and the last run is at least 6 days old). Returns the result written to the state.
     */
    public function run($force = false, $by = 'job')
    {
        $st = $this->state();
        if (!$force) {
            $last = $st['lastRunAt'] ?? null;
            if (($st['enabled'] ?? false) !== true || ($last instanceof \DateTimeInterface && $last > new \DateTimeImmutable('-' . self::EVERY_DAYS . ' days'))) {
                return null;
            }
        }
        $codes = (array)($st['indicators'] ?? []);
        $countries = $this->regionCountries();
        $problems = [];
        $records = 0;
        if (!$codes) {
            $problems[] = 'No indicator listed.';
        } elseif (!$countries) {
            $problems[] = 'No Finance region has a country code (Region Management).';
        } else {
            foreach ($codes as $code) {
                try {
                    $r = Http::timeout(30)->acceptJson()->get(self::API . 'country/' . implode(';', $countries) . '/indicator/' . rawurlencode($code),
                        ['format' => 'json', 'per_page' => 2000, 'mrv' => self::HISTORY_YEARS]);
                    $json = $r->json();
                    if (!$r->successful() || !is_array($json) || isset($json[0]['message'])) {
                        $problems[] = $code . ': ' . (string)($json[0]['message'][0]['value'] ?? ('HTTP ' . $r->status()));
                        continue;
                    }
                    $series = self::parseApi($json);
                    if (!$series) {
                        $problems[] = $code . ': no value for these countries.';
                        continue;
                    }
                    $records += $this->store($series, $countries, 'feed')[0];
                } catch (\Throwable $e) {
                    report($e);
                    $problems[] = $code . ': the World Bank could not be reached.';
                }
            }
        }
        $result = ['lastRunAt' => new \DateTimeImmutable(), 'lastRecords' => $records, 'lastProblems' => $problems, 'lastBy' => (string)$by,
            'lastStatus' => $problems ? ($records ? 'partial' : 'failed') : 'ok'];
        $this->db->batch([$this->db->write('merge', self::STATE, $result)]);
        return $result;
    }
}
