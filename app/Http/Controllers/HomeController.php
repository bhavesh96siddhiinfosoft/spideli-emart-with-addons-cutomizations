<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{

	public function __construct()
	{
		$this->middleware('auth');
	}

	public function index($id = null, $type = null)
	{
		$id = $id ?? @$_COOKIE['section_id'];
		$type = $type ?? @$_COOKIE['service_type'];
		
		switch ($type) {
			case "cab-service":
				return view('dashboard.cab', compact('id','type'));
			case "delivery-service":
				return view('dashboard.delivery', compact('id','type'));
			case "ecommerce-service":
				return view('dashboard.ecommerce', compact('id','type'));
			case "parcel_delivery":
				return view('dashboard.parcel', compact('id','type'));
			case "rental-service":
				return view('dashboard.rental', compact('id','type'));
			case "ondemand-service":
				return view('dashboard.ondemand', compact('id','type'));
			case "event-service":   // F5: Event Management
				return app(EventController::class)->dashboard($id);
			case "carpool-service":   // Carpool (second client document, from Poolmate)
				return app(\App\Http\Controllers\CarpoolController::class)->dashboard($id);
			case "travel-service":   // Travel (second client document, Part 3)
				return app(\App\Http\Controllers\TravelController::class)->dashboard($id);
			case "commodities-service":   // Commodities (second client document, Part 2)
				return app(\App\Http\Controllers\CommoditiesController::class)->dashboard($id);
			case "real-estate-service":   // Real Estate (second client document)
				return app(\App\Http\Controllers\RealEstateController::class)->dashboard($id);
			default:
				return view('dashboard.delivery', compact('id','type'));
		}
	}

	public function storeFirebaseService(Request $request)
	{
		if (!empty($request->serviceJson) && !Storage::disk('local')->has('firebase/credentials.json')) {
			Storage::disk('local')->put('firebase/credentials.json', file_get_contents(base64_decode($request->serviceJson)));
		}
	}
}
