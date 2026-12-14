<?php

namespace App\Http\Controllers;

use App\Finance\Audit;
use App\Finance\Firestore;
use App\Finance\Value;
use Illuminate\Http\Request;

/**
 * F62 (client, 14 Dec 2026): the names of the services (the 13 service types: Ecommerce Service, Cab Service, Tontine
 * Service, ...) in English and French. Only the two names change: services/{id}.names {en, fr}, and name = the English one;
 * the flag the apps and panels rely on stays as it is.
 */
class ServiceNamesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function services(Firestore $db)
    {
        $rows = $db->query('services', [], [], 200);
        usort($rows, function ($a, $b) { return strcasecmp((string)($a['data']['name'] ?? ''), (string)($b['data']['name'] ?? '')); });
        return $rows;
    }

    public function index()
    {
        return view('section.service_names', ['rows' => $this->services(app(Firestore::class))]);
    }

    public function save(Request $request)
    {
        $db = app(Firestore::class);
        $en = (array)$request->input('en', []);
        $fr = (array)$request->input('fr', []);
        $writes = [];
        $errors = [];
        foreach ($this->services($db) as $s) {
            $id = $s['id'];
            if (!array_key_exists($id, $en)) {
                continue;
            }
            $nameEn = trim((string)$en[$id]);
            $nameFr = trim((string)($fr[$id] ?? ''));
            if ($nameEn === '' || mb_strlen($nameEn) > 120 || mb_strlen($nameFr) > 120) {
                $errors[] = ($s['data']['name'] ?? $id) . ': ' . trans('lang.f62_error');
                continue;
            }
            $before = ['name' => $s['data']['name'] ?? '', 'names' => $s['data']['names'] ?? null];
            $after = ['name' => $nameEn, 'names' => ['en' => $nameEn, 'fr' => $nameFr]];
            if ($before['name'] === $after['name'] && ($before['names']['fr'] ?? null) === $nameFr && ($before['names']['en'] ?? null) === $nameEn) {
                continue;
            }
            $writes[] = $db->write('update', 'services/' . $id, $after + ['updatedAt' => Value::serverTimestamp()]);
            $writes[] = Audit::write($db, 'content.service_names', 'services', $id, $before, $after);
        }
        if ($errors) {
            return back()->withInput()->with('error', implode(' ', $errors));
        }
        if ($writes) {
            $db->batch($writes);
        }
        return redirect()->route('section.service-names')->with('success', $writes ? trans('lang.f62_saved') : trans('lang.f62_nothing'));
    }
}
