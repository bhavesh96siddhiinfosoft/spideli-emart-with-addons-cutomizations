<?php

namespace App\Http\Controllers;

use App\Finance\Firestore;
use App\Finance\Regions;
use App\Helpers\RealEstate;
use App\Helpers\RealEstateWithdrawal;
use Illuminate\Http\Request;

/**
 * Real Estate > Withdrawals (user, 9 Dec): the agencies' withdrawal requests (made in the Store panel). The admin pays
 * each one by hand (bank transfer or the agency's Stripe / RazorPay / PayPal / Flutterwave account shown here), then
 * accepts it; or rejects it with a note (the amount goes back to the agency's wallet). App\Helpers\RealEstateWithdrawal.
 */
class RealEstateWithdrawalController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $db = app(Firestore::class);
        $rows = $agencies = [];
        $error = null;
        try {
            $sectionId = RealEstate::currentSection(RealEstate::sections($db));
            $allowed = Regions::allowedIds();
            foreach ($db->query('re_withdrawals', [], [], 2000) as $r) {
                $d = $r['data'] + ['id' => $r['id']];
                if (RealEstate::visible($d, $sectionId, $allowed)) {
                    $rows[] = $d;
                }
            }
            $ids = array_values(array_unique(array_filter(array_map(function ($d) { return (string)($d['agencyId'] ?? ''); }, $rows),
                function ($x) { return preg_match(RealEstate::ID, $x); })));
            foreach ($db->getMany(array_map(function ($x) { return 're_agencies/' . $x; }, $ids)) as $doc) {
                if ($doc) {
                    $agencies[$doc['id']] = $doc['data'];
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $error = trans('lang.re_read_error');
        }
        $status = in_array($request->query('status'), RealEstateWithdrawal::STATUSES, true) ? $request->query('status') : '';
        $pending = count(array_filter($rows, function ($d) { return ($d['status'] ?? '') === 'pending'; }));
        if ($status !== '') {
            $rows = array_values(array_filter($rows, function ($d) use ($status) { return ($d['status'] ?? '') === $status; }));
        }
        usort($rows, function ($a, $b) {
            return (($a['status'] ?? '') === 'pending' ? 0 : 1) <=> (($b['status'] ?? '') === 'pending' ? 0 : 1)
                ?: self::ts($b['createdAt'] ?? null) <=> self::ts($a['createdAt'] ?? null);
        });
        return view('realestate.withdrawals', compact('rows', 'agencies', 'status', 'pending', 'error'));
    }

    public function accept(Request $request, $id)
    {
        return $this->decide($request, $id, 'accept');
    }

    public function reject(Request $request, $id)
    {
        return $this->decide($request, $id, 'reject');
    }

    protected function decide(Request $request, $id, $action)
    {
        if (!preg_match('/^rew_[0-9]+_[a-z0-9]{10}$/', (string)$id)) {
            return redirect()->route('re.withdrawals')->with('re_error', trans('lang.re_not_found'));
        }
        $db = app(Firestore::class);
        $by = (string)optional(auth()->user())->email;
        try {
            $err = $action === 'accept'
                ? RealEstateWithdrawal::accept($db, $id, $request->input('reference'), $request->input('note'), $by)
                : RealEstateWithdrawal::reject($db, $id, $request->input('note'), $by);
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('re.withdrawals')->with('re_error', trans('lang.re_save_failed'));
        }
        if ($err !== '') {
            return redirect()->route('re.withdrawals')->with('re_error', $err);
        }
        return redirect()->route('re.withdrawals')->with('re_ok', trans($action === 'accept' ? 'lang.re_wd_accepted' : 'lang.re_wd_rejected'));
    }

    private static function ts($v)
    {
        return $v instanceof \DateTimeInterface ? $v->getTimestamp() : 0;
    }
}
