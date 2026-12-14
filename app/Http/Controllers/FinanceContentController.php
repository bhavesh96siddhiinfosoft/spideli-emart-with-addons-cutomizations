<?php

namespace App\Http\Controllers;

use App\Finance\Content;
use App\Finance\FinanceException;
use App\Finance\Firestore;
use App\Finance\FirestoreError;
use App\Finance\FxFeed;
use App\Finance\Regions;
use Illuminate\Http\Request;

/**
 * Spideli Finance, admin Phase D3b (spec 6.13): the content customers read -
 * economic indicators, exchange rates, securities and their prices, IPOs,
 * stock collections, news and billers. One list and one form for every kind
 * (App\Finance\Content::SCHEMAS); exchange rates have their own page, and
 * indicators, rates and prices can be imported from CSV.
 */
class FinanceContentController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function db()
    {
        return app(Firestore::class);
    }

    private function can($route)
    {
        return in_array($route, json_decode(session('user_permissions') ?? '[]', true) ?: [], true);
    }

    private function failure(\Throwable $e)
    {
        if ($e instanceof FinanceException) {
            return __($e->getMessage());
        }
        report($e);
        return $e instanceof FirestoreError
            ? 'Firebase refused the request (' . $e->status . '). Nothing was changed.'
            : 'Something went wrong. Nothing was changed.';
    }

    private static function kind($kind)
    {
        abort_unless(isset(Content::SCHEMAS[$kind]), 404);
        return Content::SCHEMAS[$kind];
    }

    /**
     * The strictest convert.maxRateAgeHours of the finance regions (default
     * 48): a rate older than this is refused in at least one region.
     */
    private function maxRateAge()
    {
        $regions = new Regions($this->db());
        $min = null;
        foreach ($regions->visible(true) as $r) {
            [$wallet] = $regions->moduleSettings('wallet', [$r['id']]);
            $h = (int)($wallet['convert']['maxRateAgeHours'] ?? 0);
            $min = min($min ?? PHP_INT_MAX, $h > 0 ? $h : 48);
        }
        return $min ?? 48;
    }

    public function index(Request $request)
    {
        $kind = $request->input('tab', 'indicators');
        $manage = $this->can('finance.content.manage');
        if ($kind === 'rates') {
            $content = new Content($this->db());
            $fixed = [];
            foreach ($this->db()->query('exchange_rate_fixed', [], [], 200) as $f) {
                if (($f['data']['active'] ?? true) !== false) {
                    $fixed[$f['id']] = $f['data'];
                }
            }
            $latest = $content->latestRates();
            $feed = new FxFeed($this->db());   // F47
            return view('finance.content.rates', ['tab' => 'rates', 'latest' => $latest, 'fixed' => $fixed,
                'maxAge' => $this->maxRateAge(), 'canManage' => $manage, 'feed' => $feed->state(), 'health' => $feed->health($latest)]);
        }
        $s = self::kind($kind);
        $rows = $this->db()->query($s['collection'], [], [], 1000);
        $regionNames = [];
        $region = '';
        if ($kind === 'billers') {
            // F4: each region has its own billers; a regional admin sees their regions' only.
            $regions = new Regions($this->db());
            foreach ($regions->all() as $r) {
                $regionNames[$r['id']] = $r['name'] ?? $r['id'];
            }
            $mine = Regions::allowedIds();
            $region = (string)$request->input('region', '');
            $rows = array_values(array_filter($rows, function ($r) use ($mine, $region) {
                $rid = (string)($r['data']['regionId'] ?? '');
                return (!$mine || in_array($rid, $mine, true)) && ($region === '' || $rid === $region || ($region === '-' && $rid === ''));
            }));
            $regionFilter = array_intersect_key($regionNames, $regions->visible(true));
        }
        usort($rows, function ($a, $b) use ($s) {
            return [(int)($a['data']['order'] ?? 0), (string)($a['data'][$s['label']] ?? '')] <=> [(int)($b['data']['order'] ?? 0), (string)($b['data'][$s['label']] ?? '')];
        });
        $wb = $kind === 'indicators' ? new \App\Finance\WorldBank($this->db()) : null;   // F56
        return view('finance.content.index', ['tab' => $kind, 's' => $s, 'rows' => $rows, 'canManage' => $manage,
            'regionNames' => $regionNames, 'regionFilter' => $regionFilter ?? [], 'region' => $region,
            'worldBank' => $wb ? $wb->state() : null, 'wbCountries' => $wb ? $wb->regionCountries() : []]);
    }

    public function form($kind, $id = null)
    {
        $s = self::kind($kind);
        $record = null;
        if ($id) {
            $doc = $this->db()->get($s['collection'] . '/' . $id);
            abort_unless($doc, 404);
            $record = $doc['data'];
            abort_unless($this->regionAllowed($kind, $record), 404);
        }
        $options = [];
        foreach ($s['fields'] as $key => $f) {
            if ($f[0] === 'region') {
                // F4: the Finance regions this admin may use (and the record's own, so an edit keeps it).
                $options[$key] = [];
                $regions = new Regions($this->db());
                $visible = $regions->visible(true);
                foreach ($regions->all() as $r) {
                    if (isset($visible[$r['id']]) || $r['id'] === ($record[$key] ?? null)) {
                        $options[$key][$r['id']] = ($r['name'] ?? $r['id']) . ' (' . ($r['countryCode'] ?? '?') . ', ' . ($r['currency'] ?: '?') . ')';
                    }
                }
            }
            if ($f[0] === 'multiselect') {
                $options[$key] = [];
                $from = Content::SCHEMAS[$f['from']];
                foreach ($this->db()->query($from['collection'], [], [], 2000) as $d) {
                    $options[$key][$d['id']] = ($d['data'][$from['label']] ?? $d['id']) . (isset($d['data']['name']) && $from['label'] !== 'name' ? ' - ' . $d['data']['name'] : '');
                }
                asort($options[$key]);
            }
        }
        return view('finance.content.form', ['tab' => $kind, 's' => $s, 'id' => $id, 'r' => $record, 'options' => $options]);
    }

    public function save(Request $request, $kind, $id = null)
    {
        $s = self::kind($kind);
        try {
            $existing = null;
            if ($id) {
                $doc = $this->db()->get($s['collection'] . '/' . $id);
                abort_unless($doc, 404);
                $existing = $doc['data'];
            }
            $input = $request->all();
            if ($kind === 'billers') {
                abort_unless($existing === null || $this->regionAllowed($kind, $existing), 404);
                $input = $this->withRegion($input);
            }
            $data = Content::fromInput($kind, $input, $existing);
            $id = (new Content($this->db()))->save($kind, $id, $data);
            $msg = __('Saved.');
            if ($kind === 'billers' && trim((string)$request->input('samples')) !== '' && is_string($data['accountPattern'] ?? null)) {
                $tests = Content::testPattern($data['accountPattern'], $request->input('samples'));
                $msg .= ' ' . __('Pattern test:') . ' ' . implode(', ', array_map(function ($sample, $ok) { return $sample . ($ok ? ' ✓' : ' ✗'); }, array_keys($tests), $tests));
            }
            return redirect()->route('finance.content.edit', [$kind, $id])->with('success', $msg)->withInput($request->only('samples'));
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $this->failure($e));
        }
    }

    /**
     * F4: a biller's region must be a Finance region this admin may use; its
     * country and currency are the region's (never typed).
     */
    private function withRegion(array $input)
    {
        $rid = (string)($input['regionId'] ?? '');
        $visible = (new Regions($this->db()))->visible(true);
        if (!isset($visible[$rid])) {
            throw new \App\Finance\FinanceException('invalid', __('Choose the region (one with Finance switched on).'));
        }
        $r = $visible[$rid];
        if (empty($r['currency']) || empty($r['countryCode'])) {
            throw new \App\Finance\FinanceException('invalid', __('This region has no currency or country. Set them in Region Management.'));
        }
        $input['currency'] = $r['currency'];
        $input['country'] = strtoupper($r['countryCode']);
        return $input;
    }

    /** F4: a regional admin only opens billers of their regions. */
    private function regionAllowed($kind, array $record)
    {
        $mine = Regions::allowedIds();
        return $kind !== 'billers' || !$mine || in_array((string)($record['regionId'] ?? ''), $mine, true);
    }

    public function rateAdd(Request $request)
    {
        try {
            $at = trim((string)$request->input('observedAt')) === '' ? null
                : \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', (string)$request->input('observedAt'), new \DateTimeZone(config('app.timezone')));
            if ($at === false) {
                throw new FinanceException('invalid', 'The observation time is not valid.');
            }
            (new Content($this->db()))->addRate($request->input('from'), $request->input('to'), $request->input('rate'), $request->input('source'),
                (string)$request->input('kind', 'official'), $at, $request->boolean('fixed') ? true : null);
            return back()->with('success', __('Rate posted.') . ($request->boolean('fixed') ? ' ' . __('It will be re-posted every morning.') : ''));
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $this->failure($e));
        }
    }

    /** F56: the World Bank feed: save its indicators and on / off, or fetch now. */
    public function worldBank(Request $request, $action)
    {
        try {
            $wb = new \App\Finance\WorldBank($this->db());
            $user = auth()->user();
            $by = $user ? (string)$user->email : 'admin';
            if ($action === 'run') {
                $r = $wb->run(true, 'admin:' . $by);
                return back()->with($r['lastStatus'] === 'failed' ? 'error' : 'success', __('World Bank: :n indicator(s) updated.', ['n' => $r['lastRecords']])
                    . ($r['lastProblems'] ? ' ' . implode(' ', $r['lastProblems']) : ''));
            }
            $wb->configure($request->boolean('enabled'), (string)$request->input('indicators'), $by);
            return back()->with('success', $request->boolean('enabled') ? __('Saved: the World Bank indicators will be fetched every week.') : __('Saved: the World Bank feed is off.'));
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $this->failure($e));
        }
    }

    /** F47: the fxapi.app feed: on / off, or fetch the needed rates now. */
    public function rateFeed($action)
    {
        try {
            $feed = new FxFeed($this->db());
            $user = auth()->user();
            $by = $user ? (string)$user->email : 'admin';
            if ($action === 'run') {
                $r = $feed->run(true, 'admin:' . $by);
                $msg = $r['status'] === 'nothing' ? __('No region needs an exchange rate (conversion and exchange rates are off).')
                    : __(':n rate(s) posted from fxapi.app.', ['n' => count($r['posted'])]);
                if ($r['fixed']) {
                    $msg .= ' ' . __('Fixed rates kept: :pairs.', ['pairs' => implode(', ', $r['fixed'])]);
                }
                return back()->with($r['problems'] && !$r['posted'] ? 'error' : 'success', $msg . ($r['problems'] ? ' ' . implode(' ', $r['problems']) : ''));
            }
            $feed->setEnabled($action === 'on', $by);
            return back()->with('success', $action === 'on' ? __('Rates will be fetched from fxapi.app every hour.') : __('Rates are no longer fetched from fxapi.app.'));
        } catch (\Throwable $e) {
            return back()->with('error', $this->failure($e));
        }
    }

    public function rateUnfix($pair)
    {
        abort_unless(preg_match('/^[A-Z]{3}_[A-Z]{3}$/', $pair), 404);
        try {
            (new Content($this->db()))->unfix($pair);
            return back()->with('success', __('No longer re-posted every morning.'));
        } catch (\Throwable $e) {
            return back()->with('error', $this->failure($e));
        }
    }

    public function import(Request $request, $what)
    {
        abort_unless(isset(Content::IMPORTS[$what]), 404);
        try {
            $f = $request->file('file');
            if (!$f || !$f->isValid()) {
                throw new FinanceException('invalid', 'Choose the CSV file.');
            }
            $ext = strtolower($f->getClientOriginalExtension());
            // F56: a World Bank file as downloaded (its CSV, or the zip that holds it)
            if ($what === 'indicators' && in_array($ext, ['csv', 'txt', 'zip'], true) && $f->getSize() <= 10 * 1024 * 1024
                && ($ext === 'zip' || \App\Finance\WorldBank::isWorldBankCsv((string)file_get_contents($f->getRealPath(), false, null, 0, 4096)))) {
                $r = (new \App\Finance\WorldBank($this->db()))->importFile($f->getRealPath());
                return back()->with('success', __('World Bank file imported: :n indicator(s), :c new (unpublished), for :countries.', ['n' => $r['rows'], 'c' => $r['created'],
                    'countries' => $r['countries'] ? implode(', ', $r['countries']) : __('every country')]));
            }
            if (!in_array($ext, ['csv', 'txt'], true) || $f->getSize() > 2 * 1024 * 1024) {
                throw new FinanceException('invalid', 'A .csv file of at most 2 MB.');
            }
            $r = (new Content($this->db()))->import($what, $f->getRealPath());
            return back()->with('success', __('Imported rows:') . ' ' . $r['rows'] . '.');
        } catch (\Throwable $e) {
            return back()->with('error', $this->failure($e));
        }
    }

    /** An empty CSV with the expected columns, for the team to fill in. */
    public function template($what)
    {
        abort_unless(isset(Content::IMPORTS[$what]), 404);
        return response(implode(',', Content::IMPORTS[$what]) . "\n", 200, [
            'Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="spideli-' . $what . '.csv"',
        ]);
    }
}
