<?php

namespace App\Http\Controllers;

use App\Finance\Audit;
use App\Finance\Firestore;
use App\Finance\Value;
use Illuminate\Http\Request;

/**
 * F65 (client, 15 Dec 2026): a Spideli signature on every receipt. One setting, settings/receipt_signature:
 *   enabled (bool), name (e.g. "Spideli SA"), title (e.g. "Direction"), image (a PNG / JPEG data URL, at most 150 KB).
 * The image is kept in the document itself so every receipt (print pages, the website's PDF, the apps) can draw it
 * without Storage rules or CORS. settings/* is readable by the panels and the apps.
 */
class ReceiptSignatureController extends Controller
{
    const DOC = 'settings/receipt_signature';
    const MAX_BYTES = 153600;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function edit()
    {
        $doc = app(Firestore::class)->get(self::DOC)['data'] ?? [];
        return view('settings.app.receiptSignature', ['s' => $doc]);
    }

    public function save(Request $request)
    {
        $request->validate([
            'name' => 'nullable|string|max:80',
            'title' => 'nullable|string|max:80',
            'image' => 'nullable|file|mimes:png,jpg,jpeg|max:150',
        ], [
            'image.max' => trans('lang.f65_image_too_big'),
            'image.mimes' => trans('lang.f65_image_type'),
        ]);
        $db = app(Firestore::class);
        $before = $db->get(self::DOC)['data'] ?? [];
        $image = (string)($before['image'] ?? '');
        if ($request->boolean('remove_image')) {
            $image = '';
        }
        if ($request->hasFile('image')) {
            $f = $request->file('image');
            $bytes = file_get_contents($f->getRealPath());
            $info = @getimagesizefromstring($bytes);
            if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true) || strlen($bytes) > self::MAX_BYTES) {
                return back()->withInput()->with('error', trans('lang.f65_image_type'));
            }
            $image = 'data:' . image_type_to_mime_type($info[2]) . ';base64,' . base64_encode($bytes);
        }
        $after = [
            'enabled' => $request->boolean('enabled'),
            'name' => trim((string)$request->input('name', '')),
            'title' => trim((string)$request->input('title', '')),
            'image' => $image,
        ];
        if ($after['enabled'] && $after['image'] === '' && $after['name'] === '') {
            return back()->withInput()->with('error', trans('lang.f65_empty'));
        }
        $log = function ($d) { return ['enabled' => $d['enabled'] ?? false, 'name' => $d['name'] ?? '', 'title' => $d['title'] ?? '', 'image' => empty($d['image']) ? '' : 'image (' . strlen($d['image']) . ' characters)']; };
        $db->batch([
            $db->write('set', self::DOC, $after + ['updatedAt' => Value::serverTimestamp()]),
            Audit::write($db, 'settings.receipt_signature', 'settings', 'receipt_signature', $log($before), $log($after)),
        ]);
        return redirect()->route('settings.app.receiptSignature')->with('success', trans('lang.f65_saved'));
    }
}
