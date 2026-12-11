<?php

namespace App\Helpers;

/**
 * Carpool's own vehicle catalogue (user, 11 Dec, D30: "as Poolmate", only for the Carpool service; the Cab / Rental / Parcel
 * sections keep car_make, car_model and vehicle_type untouched). Poolmate's three admin lists:
 *   carpool_vehicle_types/{cpvt_…}   name, pricePerKm (the suggested price per seat per km), active, order
 *   carpool_vehicle_brands/{cpvb_…}  name, active
 *   carpool_vehicle_models/{cpvm_…}  name, brandId, brandName, active
 * Customers' cars (carpool_vehicles) keep makeId / makeName / modelId / modelName / vehicleTypeId, pointing here.
 */
class CarpoolCatalogue
{
    const KINDS = [
        'types' => ['collection' => 'carpool_vehicle_types', 'prefix' => 'cpvt_', 'route' => 'cp.vtypes', 'title' => 'cp_vtypes', 'icon' => 'ri-caravan-fill', 'img' => 'images/car.png'],
        'brands' => ['collection' => 'carpool_vehicle_brands', 'prefix' => 'cpvb_', 'route' => 'cp.brands', 'title' => 'cp_brands', 'icon' => 'ri-car-fill', 'img' => 'images/car.png'],
        'models' => ['collection' => 'carpool_vehicle_models', 'prefix' => 'cpvm_', 'route' => 'cp.models', 'title' => 'cp_models', 'icon' => 'ri-roadster-fill', 'img' => 'images/car.png'],
    ];

    public static function clean($kind, array $d)
    {
        $out = ['name' => trim((string)($d['name'] ?? '')), 'active' => ($d['active'] ?? true) !== false];
        if ($kind === 'types') {
            $out['pricePerKm'] = is_numeric($d['pricePerKm'] ?? null) ? (float)$d['pricePerKm'] : null;
            $out['order'] = (int)($d['order'] ?? 0);
        }
        if ($kind === 'models') {
            $out['brandId'] = (string)($d['brandId'] ?? '');
            $out['brandName'] = (string)($d['brandName'] ?? '');
        }
        return $out;
    }

    /** A list: [id => cleaned], by order then name (types) or by name. */
    public static function all($db, $kind, $activeOnly = false)
    {
        $out = [];
        foreach ($db->query(self::KINDS[$kind]['collection'], [], [], 2000) as $r) {
            $x = self::clean($kind, $r['data']);
            if (!$activeOnly || $x['active']) {
                $out[$r['id']] = $x;
            }
        }
        uasort($out, function ($a, $b) use ($kind) {
            return $kind === 'types' ? [$a['order'], mb_strtolower($a['name'])] <=> [$b['order'], mb_strtolower($b['name'])]
                : [mb_strtolower($a['brandName'] ?? ''), mb_strtolower($a['name'])] <=> [mb_strtolower($b['brandName'] ?? ''), mb_strtolower($b['name'])];
        });
        return $out;
    }

    public static function newId($kind)
    {
        return self::KINDS[$kind]['prefix'] . (int)floor(microtime(true) * 1000) . '_' . strtolower(\Illuminate\Support\Str::random(6));
    }
}
