@php
$user = Auth::user();
$role_has_permission = App\Models\Permission::where('role_id', $user->role_id)->pluck('permission')->toArray();
$service_type = @$_COOKIE['service_type'];
/* F88 (client, 28 Dec): Spideli Finance has its own place in the section picker. In Finance mode (the picker's tile, or any
 * Finance page) the sidebar shows the general items and Spideli Finance; in every other section the Finance block is hidden. */
$financeMode = (@$_COOKIE['finance_mode'] === '1') || request()->routeIs('finance.*');
if ($financeMode) {
    $service_type = 'finance-service';
}
@endphp

<div class="sidebar-search">
    <input type="text" id="sideBarSearchInput" placeholder="{{trans('lang.search_menu')}}" autocomplete="one-time-code" onkeyup="filterMenu()">
</div>

<nav class="sidebar-nav">

    <ul id="sidebarnav">

        <li>
            <a class="waves-effect waves-dark" href="{{ route('dashboard') }}" aria-expanded="false">
                <i class="ri-home-4-fill"></i><span class="hide-menu">{{ trans('lang.dashboard') }}</span>
            </a>
        </li>

        @if($service_type == "delivery-service" || $service_type == "ecommerce-service")
        @if(in_array('pos', $role_has_permission))
            <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.point_of_sale') }}</span></li>
        @endif
        @if(in_array('pos', $role_has_permission))
            <li>
                <a class="waves-effect waves-dark" href="{!! route('pos') !!}" aria-expanded="false">
                    <i class="mdi mdi-calculator"></i>
                    <span class="hide-menu">{{ trans('lang.point_of_sale') }}</span>
                </a>
            </li>
        @endif
        @if (in_array('pos', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('pos.order') !!}" aria-expanded="false">
                    <i class="mdi mdi-receipt"></i>
                    <span class="hide-menu">{{trans('lang.pos_orders')}}</span>
                </a>
            </li>
        @endif
        @endif

        @if($service_type == "delivery-service")
        @if (
        in_array('god-eye', $role_has_permission)
        )
            <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.live_monitoring') }}</span></li>
            <li><a class="waves-effect waves-dark" href="{!! route('map.multivendor') !!}" aria-expanded="false">
                    <i class="ri-home-wifi-fill"></i><span class="hide-menu">{{ trans('lang.live_tracking') }}</span>
                </a>
            </li>
        @endif
        @endif
        
        @if (
            in_array('roles', $role_has_permission) || 
            in_array('admins', $role_has_permission) ||
            in_array('system-log', $role_has_permission)
            )
            <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.access_management') }}</span></li>

            @if (in_array('roles', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('role.index') !!}" aria-expanded="false">
                    <i class="ri-map-pin-user-fill"></i>
                    <span class="hide-menu">{{ trans('lang.role_plural') }}</span>
                </a>
            </li>
            @endif

            @if (in_array('admins', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('admin.users') !!}" aria-expanded="false">
                    <i class="ri-user-2-fill"></i>
                    <span class="hide-menu">{{ trans('lang.admin_plural') }}</span>
                </a>
            </li>
            @endif

            @if (in_array('system-log', $role_has_permission))
            {{-- F37 --}}
            <li><a class="waves-effect waves-dark" href="{!! route('system-log') !!}" aria-expanded="false">
                    <i class="ri-file-list-3-fill"></i>
                    <span class="hide-menu">{{ __('System log') }}</span>
                </a>
            </li>
            @endif

        @endif

        @if (
            in_array('vendors', $role_has_permission) || 
            in_array('approve_vendors', $role_has_permission) || 
            in_array('pending_vendors', $role_has_permission)
            )
            
            @if($service_type == "delivery-service" || $service_type == "ecommerce-service")
            <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.vendor_management') }}</span></li>

            @if (in_array('vendors', $role_has_permission) || in_array('approve_vendors', $role_has_permission) || in_array('pending_vendors', $role_has_permission))

                @if (in_array('vendors', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('vendors') !!}" aria-expanded="false">
                        <i class="ri-user-community-fill"></i>
                        <span class="hide-menu">{{ trans('lang.all_vendors') }}</span>
                    </a>
                </li>
                @endif

                @if (in_array('approve_vendors', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('vendors.approved') !!}" aria-expanded="false">
                        <i class="ri-user-star-fill"></i>
                        <span class="hide-menu">{{ trans('lang.approved_vendors') }}</span>
                    </a>
                </li>
                @endif

                @if (in_array('pending_vendors', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('vendors.pending') !!}" aria-expanded="false">
                        <i class="ri-user-forbid-fill"></i>
                        <span class="hide-menu">{{ trans('lang.approval_pending_vendors') }}</span>
                    </a>
                </li>
                @endif
                
            @endif
            @endif
        @endif

        @if (
            in_array('stores', $role_has_permission) ||
            in_array('drivers', $role_has_permission) || 
            in_array('approve_drivers', $role_has_permission) || 
            in_array('pending_drivers', $role_has_permission)
            )
            @if($service_type != "ondemand-service" && $service_type != "event-service" && $service_type != "real-estate-service" && $service_type != "carpool-service" && $service_type != "commodities-service" && $service_type != "travel-service" && $service_type != "finance-service")
            <li class="nav-subtitle"><span class="nav-subtitle-span">
                @if($service_type == "delivery-service")
                    {{ trans('lang.store_and_driver_management') }}
                @elseif($service_type == "ecommerce-service")
                    {{ trans('lang.store_management') }}
                @elseif($service_type == "cab-service" || $service_type == "parcel_delivery" || $service_type == "rental-service")
                    {{ trans('lang.driver_management') }}
                @endif
            </span></li>
            @endif
        
            @if($service_type == "delivery-service" || $service_type == "ecommerce-service")
            @if (in_array('stores', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('stores') !!}" aria-expanded="false">
                        <i class="ri-shopping-bag-2-fill"></i>
                        <span class="hide-menu">{{ trans('lang.store_plural') }}</span>
                    </a>
                </li>
            @endif
            @if (in_array('employee', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('employee') !!}" aria-expanded="false">
                        <i class="mdi mdi-account"></i>
                        <span class="hide-menu">{{ trans('lang.employee_plural') }}</span>
                    </a>
                </li>
            @endif
            @endif
                
            @if($service_type != "ecommerce-service" && $service_type != "ondemand-service" && $service_type != "event-service" && $service_type != "real-estate-service" && $service_type != "carpool-service" && $service_type != "commodities-service" && $service_type != "travel-service" && $service_type != "finance-service")
            @if (in_array('drivers', $role_has_permission) || in_array('approve_drivers', $role_has_permission) || in_array('pending_drivers', $role_has_permission))

                @if (in_array('drivers', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('drivers') !!}" aria-expanded="false">
                        <i class="ri-group-3-fill"></i>
                        <span class="hide-menu">{{ trans('lang.all_drivers') }}</span>
                    </a>
                </li>
                @endif

                @if (in_array('approve_drivers', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('drivers.approved') !!}" aria-expanded="false">
                        <i class="ri-user-follow-fill"></i>
                        <span class="hide-menu">{{ trans('lang.approved_drivers') }}</span>
                    </a>
                </li>
                @endif

                @if (in_array('pending_drivers', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('drivers.pending') !!}" aria-expanded="false">
                        <i class="ri-user-unfollow-fill"></i>
                        <span class="hide-menu">{{ trans('lang.approval_pending_drivers') }}</span>
                    </a>
                </li>
                @endif

                {{-- Point 104 - driver bonuses and levels. --}}
                @if (in_array('driver-bonus', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('driver-bonuses') !!}" aria-expanded="false">
                        <i class="mdi mdi-trophy"></i>
                        <span class="hide-menu">{{ trans('lang.driver_bonus_plural') }}</span>
                    </a>
                </li>
                @endif

            @endif
            @endif
        @endif

        {{-- COMPANY OWNERS - the company module.

             NO $service_type GATE, deliberately, exactly like Access Management
             further up. A company is a business that owns drivers; it is not a
             property of one service type, and gating it to Rental Service is
             why this module could not be found from anywhere else.

             Permission still decides who sees it. All three routes are
             registered unconditionally in routes/web.php, so route() cannot
             throw here - an unregistered route name brings down the whole
             sidebar, and with it every screen in the panel.

             Real Estate (user, 8 Dec): a Real Estate section shows these same menus
             too; its owners are these owners with a Real Estate section in their
             Section / Service details, and the lists follow the chosen section. --}}
        {{-- Carpool (user, 11 Dec, D31): no owners lists in the Carpool section; its Company routes / Handovers (OF3 c) are under
             CARPOOL MANAGEMENT there, and no longer in this block elsewhere. --}}
        @if ($service_type != "carpool-service" && $service_type != "commodities-service" && $service_type != "travel-service" && $service_type != "finance-service" && (
            in_array('owners', $role_has_permission) ||
            in_array('approve_owners', $role_has_permission) ||
            in_array('pending_owners', $role_has_permission)
            ))
            <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.company_owners_management') }}</span></li>

            @if (in_array('owners', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('owners') !!}" aria-expanded="false">
                    <i class="ri-account-box-2-fill"></i>
                    <span class="hide-menu">{{ trans('lang.all_owners') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('approve_owners', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('owners.approved') !!}" aria-expanded="false">
                    <i class="ri-account-pin-box-fill"></i>
                    <span class="hide-menu">{{ trans('lang.approved_owners') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('pending_owners', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('owners.pending') !!}" aria-expanded="false">
                    <i class="ri-account-box-fill"></i>
                    <span class="hide-menu">{{ trans('lang.approval_pending_owners') }}</span>
                </a>
            </li>
            @endif

        @endif

        {{-- Carpool (second client document OF3 a, from Poolmate): shown only while a Carpool section is chosen in the header,
             right after Company Owners (user, 8 Dec). Only Poolmate's own carpool menus (user, 8 Dec): Rides (with their
             passengers), Vehicle Type, Make, Model, SOS, Complaints. Poolmate's Users = the existing Customers list
             (filter Carpool), its Documents = Document Management, its ride settings = the Carpool section's form. --}}
        @if($service_type == "carpool-service")
        @if (
            in_array('carpool-rides', $role_has_permission) ||
            in_array('company-routes', $role_has_permission) ||
            in_array('sos-rides', $role_has_permission) ||
            in_array('complaints', $role_has_permission)
        )
        <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.cp_management_menu') }}</span></li>
        @if (in_array('carpool-rides', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('cp.rides') !!}" aria-expanded="false">
                <i class="ri-ticket-2-fill"></i>
                <span class="hide-menu">{{ trans('lang.cp_ride_plural') }}</span>
            </a>
        </li>
        {{-- OF3 b second pass (user, 10 Dec, from Quishiba): what senders need to send, and the travellers' offers --}}
        <li><a class="waves-effect waves-dark" href="{!! route('cp.requests') !!}" aria-expanded="false">
                <i class="ri-inbox-archive-fill"></i>
                <span class="hide-menu">{{ trans('lang.cp_parcel_requests') }}</span>
            </a>
        </li>
        {{-- the item types travellers carry, with icon, unit and price limits per region (user, 10 Dec; moved from the section form) --}}
        <li><a class="waves-effect waves-dark" href="{!! route('cp.items') !!}" aria-expanded="false">
                <i class="ri-archive-2-fill"></i>
                <span class="hide-menu">{{ trans('lang.cp_item_types') }}</span>
            </a>
        </li>
        @endif
        {{-- Carpool's own vehicle catalogue (user, 11 Dec, D30: as Poolmate), not the other sections' Vehicle Type / Make / Model --}}
        @if (in_array('carpool-rides', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('cp.vtypes') !!}" aria-expanded="false">
                <i class="ri-caravan-fill"></i>
                <span class="hide-menu">{{ trans('lang.cp_vtypes') }}</span>
            </a>
        </li>
        <li><a class="waves-effect waves-dark" href="{!! route('cp.brands') !!}" aria-expanded="false">
                <i class="ri-car-fill"></i>
                <span class="hide-menu">{{ trans('lang.cp_brands') }}</span>
            </a>
        </li>
        <li><a class="waves-effect waves-dark" href="{!! route('cp.models') !!}" aria-expanded="false">
                <i class="ri-roadster-fill"></i>
                <span class="hide-menu">{{ trans('lang.cp_models') }}</span>
            </a>
        </li>
        @endif
        {{-- Carpool OF3 c (user, 9 Dec; moved here 11 Dec, D31): routes between delivery companies, and the orders handed over --}}
        @if (in_array('company-routes', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('company.routes') !!}" aria-expanded="false">
                <i class="ri-route-fill"></i>
                <span class="hide-menu">{{ trans('lang.cr_routes') }}</span>
            </a>
        </li>
        <li><a class="waves-effect waves-dark" href="{!! route('company.handovers') !!}" aria-expanded="false">
                <i class="ri-exchange-box-fill"></i>
                <span class="hide-menu">{{ trans('lang.cr_handovers') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('sos-rides', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('sos') !!}" aria-expanded="false">
                <i class="ri-alarm-warning-fill"></i>
                <span class="hide-menu">{{ trans('lang.sos') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('complaints', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('complaints') !!}" aria-expanded="false">
                <i class="ri-sticky-note-add-fill"></i>
                <span class="hide-menu">{{ trans('lang.complaints') }}</span>
            </a>
        </li>
        @endif
        @endif
        @endif

        {{-- Commodities (second client document, Part 2; client's answers 16 Dec): shown only while a Commodities section is
             chosen in the header. Items = the operator's screen (offers and needs, interests, deals); Products = the admin's list
             of raw materials with their units; Settings = the fee and validity per region; the report (C13) is under REPORT AND
             ANALYTICS (user, 16 Dec). The customers'
             documents are Document Management (type Commodities). --}}
        @if($service_type == "commodities-service")
        @if (in_array('commodities-items', $role_has_permission) || in_array('commodities-products', $role_has_permission) ||
            in_array('commodities-settings', $role_has_permission) || in_array('commodities-reports', $role_has_permission))
        <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.com_management_menu') }}</span></li>
        @endif
        @if (in_array('commodities-items', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('com.items') !!}" aria-expanded="false">
                <i class="ri-store-3-fill"></i>
                <span class="hide-menu">{{ trans('lang.com_items') }}</span>
            </a>
        </li>
        {{-- the customers' Commodities documents to verify (user, 16 Dec) --}}
        <li><a class="waves-effect waves-dark" href="{!! route('com.verification') !!}" aria-expanded="false">
                <i class="ri-shield-user-fill"></i>
                <span class="hide-menu">{{ trans('lang.com_doc_verification') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('commodities-products', $role_has_permission))
        {{-- Categories and Products on their own pages (user, 16 Dec) --}}
        <li><a class="waves-effect waves-dark" href="{!! route('com.categories') !!}" aria-expanded="false">
                <i class="ri-price-tag-3-fill"></i>
                <span class="hide-menu">{{ trans('lang.com_categories') }}</span>
            </a>
        </li>
        <li><a class="waves-effect waves-dark" href="{!! route('com.products') !!}" aria-expanded="false">
                <i class="ri-plant-fill"></i>
                <span class="hide-menu">{{ trans('lang.com_products') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('commodities-settings', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('com.settings') !!}" aria-expanded="false">
                <i class="ri-settings-4-fill"></i>
                <span class="hide-menu">{{ trans('lang.com_settings') }}</span>
            </a>
        </li>
        @endif
        @endif

        {{-- Travel (second client document, Part 3; client's answers 22 Dec): shown only while a Travel section is chosen in the
             header. Transport companies (approve, suspend, commission), Routes and Departures (read only), Bookings (read only),
             Withdrawals (the companies' payouts), Settings (commission, documents, validity, days ahead); the report is under
             REPORT AND ANALYTICS. The companies work in the Store panel. --}}
        @if($service_type == "travel-service")
        @if (in_array('travel-companies', $role_has_permission) || in_array('travel-bookings', $role_has_permission) ||
            in_array('travel-withdrawals', $role_has_permission) || in_array('travel-settings', $role_has_permission))
        <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.tr_management_menu') }}</span></li>
        @endif
        @if (in_array('travel-companies', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('tr.companies') !!}" aria-expanded="false">
                <i class="ri-bus-2-fill"></i>
                <span class="hide-menu">{{ trans('lang.tr_company_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('travel-bookings', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('tr.routes') !!}" aria-expanded="false">
                <i class="ri-route-fill"></i>
                <span class="hide-menu">{{ trans('lang.tr_route_plural') }}</span>
            </a>
        </li>
        <li><a class="waves-effect waves-dark" href="{!! route('tr.departures') !!}" aria-expanded="false">
                <i class="ri-calendar-schedule-fill"></i>
                <span class="hide-menu">{{ trans('lang.tr_departure_plural') }}</span>
            </a>
        </li>
        <li><a class="waves-effect waves-dark" href="{!! route('tr.bookings') !!}" aria-expanded="false">
                <i class="ri-ticket-2-fill"></i>
                <span class="hide-menu">{{ trans('lang.tr_booking_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('travel-withdrawals', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('tr.withdrawals') !!}" aria-expanded="false">
                <i class="ri-bank-card-fill"></i>
                <span class="hide-menu">{{ trans('lang.tr_withdrawal_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('travel-settings', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('tr.settings') !!}" aria-expanded="false">
                <i class="ri-settings-4-fill"></i>
                <span class="hide-menu">{{ trans('lang.tr_settings') }}</span>
            </a>
        </li>
        @endif
        @endif

        {{-- FLEET DRIVERS - its own section with its own heading now, since the
             owners above no longer share one with it. Also ungated, so the
             heading does not appear in some sections and not others; hidden only
             in a Real Estate section, as the company owners above. --}}
        @if ($service_type != "real-estate-service" && $service_type != "carpool-service" && $service_type != "commodities-service" && $service_type != "travel-service" && $service_type != "finance-service" && in_array('fleet-drivers', $role_has_permission))
            <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.fleet_driver_management') }}</span></li>
            <li>
                <a class="waves-effect waves-dark" href="{!! route('fleet.drivers') !!}" aria-expanded="false">
                    <i class="ri-car-fill"></i>
                    <span class="hide-menu">{{ trans('lang.fleet_drivers') }}</span>
                </a>
            </li>
        @endif

        @if($service_type == "delivery-service" || $service_type == "ecommerce-service")
        @if (
            in_array('categories', $role_has_permission) || 
            in_array('items', $role_has_permission) || 
            in_array('item-attributes', $role_has_permission) || 
            in_array('review-attributes', $role_has_permission)
            )
            <li class="nav-subtitle">
                <span class="nav-subtitle-span">{{ trans('lang.category_and_items_management') }}</span>
            </li>
            @if (in_array('categories', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('categories') !!}" aria-expanded="false">
                    <i class="ri-article-fill"></i>
                    <span class="hide-menu">{{ trans('lang.category_plural') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('items', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('items') !!}" aria-expanded="false">
                        <i class="ri-shopping-basket-fill"></i>
                        <span class="hide-menu">{{ trans('lang.item_plural') }}</span>
                    </a>
                </li>
            @endif
            @if (in_array('item-attributes', $role_has_permission) || in_array('review-attributes', $role_has_permission))
                @if (in_array('item-attributes', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('attributes') !!}" aria-expanded="false">
                        <i class="ri-archive-stack-fill"></i>
                        <span class="hide-menu">{{ trans('lang.item_attribute_plural') }}</span>
                    </a>
                </li>
                @endif
                @if (in_array('review-attributes', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('reviewattributes') !!}" aria-expanded="false">
                        <i class="ri-shield-star-fill"></i>
                        <span class="hide-menu">{{ trans('lang.review_attribute_plural') }}</span>
                    </a>
                </li>
                @endif
                @if (in_array('bulk_import_products', $role_has_permission))
                    <li><a class="waves-effect waves-dark" href="{!! route('bulk_import_products') !!}" aria-expanded="false">
                            <i class="mdi mdi-import"></i>
                            <span class="hide-menu">{{ trans('lang.bulk_import_products_plural') }}</span>
                        </a>
                    </li>
                @endif
            @endif
        @endif
        @endif

        @if($service_type == "ecommerce-service" || $service_type == "cab-service")
        @if (
        in_array('brands', $role_has_permission) ||
        in_array('destinations', $role_has_permission)
        )
            <li class="nav-subtitle"><span class="nav-subtitle-span">
                @if($service_type == "ecommerce-service")
                    {{ trans('lang.brand_management') }}
                @elseif($service_type == "cab-service")
                    {{ trans('lang.destination_management') }}
                @endif
            </span></li>
            
            @if($service_type == "ecommerce-service")
            @if (in_array('brands', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('brands') !!}" aria-expanded="false">
                    <i class="ri-registered-fill"></i>
                    <span class="hide-menu">{{ trans('lang.brand') }}</span>
                </a>
            </li>
            @endif
            @endif

            @if($service_type == "cab-service")
            @if (in_array('destinations', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('destinations') !!}" aria-expanded="false">
                    <i class="ri-map-pin-fill"></i>
                    <span class="hide-menu">{{ trans('lang.destination') }}</span>
                </a>
            </li>
            @endif
            @endif
        @endif
        @endif
        
        {{-- Reports (user, 8 Dec): their own heading; without one they showed under whatever heading came before them
             (Company Owners in a Real Estate section, Fleet Drivers or Brands elsewhere). --}}
        @if (in_array('report', $role_has_permission) || in_array('commodities-reports', $role_has_permission) || in_array('travel-reports', $role_has_permission))
        <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.report_and_analytics') }}</span></li>
        @endif
        @if (in_array('report', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! url('/report/sales') !!}" aria-expanded="false">
                <i class="mdi mdi-calendar-check"></i>
                <span class="hide-menu">{{ trans('lang.reports_sale') }}</span>
            </a>
        </li>
        <li><a class="waves-effect waves-dark" href="{!! url('/report/tax') !!}" aria-expanded="false">
                <i class="mdi mdi-calendar-clock"></i>
                <span class="hide-menu">{{ trans('lang.reports_tax') }}</span>
            </a>
        </li>
        @endif
        {{-- Commodities (user, 16 Dec): generate and download the Commodities report from REPORT AND ANALYTICS --}}
        @if (in_array('commodities-reports', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('com.reports') !!}" aria-expanded="false">
                <i class="ri-file-chart-fill"></i>
                <span class="hide-menu">{{ trans('lang.com_report_menu') }}</span>
            </a>
        </li>
        @endif
        {{-- Travel (client 22 Dec): the Travel Report, as the Commodities Report --}}
        @if (in_array('travel-reports', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('tr.reports') !!}" aria-expanded="false">
                <i class="ri-file-chart-2-fill"></i>
                <span class="hide-menu">{{ trans('lang.tr_report_menu') }}</span>
            </a>
        </li>
        @endif

        @php
        $blockedServices = ['cab-service', 'parcel_delivery', 'rental-service', 'event-service', 'real-estate-service', 'carpool-service', 'commodities-service', 'travel-service', 'finance-service'];   // F88
        @endphp
        @if(!in_array($service_type, $blockedServices))
        @if (in_array('subscription-plans', $role_has_permission) || in_array('subscription-history', $role_has_permission))
        <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.business_setup') }}</span></li>

        <li><a class="waves-effect waves-dark" href="{!! route('subscription-plans.index') !!}" aria-expanded="false">
                <i class="ri-calendar-todo-fill"></i>
                <span class="hide-menu">{{ trans('lang.subscription_plans') }}</span>
            </a>
        </li>
        <li><a class="waves-effect waves-dark" href="{!! route('subscription.subscriptionPlanHistory') !!}" aria-expanded="false">
                <i class="ri-chat-history-fill"></i>
                <span class="hide-menu">{{ trans('lang.subscription_history') }}</span>
            </a>
        </li>
        @endif

        {{-- Subscriptions a store sells to its own customers. A separate system
             from the platform's own plans above, so it gets its own entry and
             its own permission. --}}
        @if (in_array('vendor-subscriptions', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('vendor-subscriptions.plans') !!}" aria-expanded="false">
                <i class="mdi mdi-ticket-account"></i>
                <span class="hide-menu">{{ trans('lang.vendor_subscription_plural') }}</span>
            </a>
        </li>
        @endif
        @endif

        @if (
        in_array('orders', $role_has_permission) ||
        in_array('deliveryman', $role_has_permission) ||
        in_array('gift-cards', $role_has_permission) ||
        in_array('coupons', $role_has_permission) ||
        in_array('advertisements', $role_has_permission) || 
        in_array('documents', $role_has_permission)
        )
            {{-- Report 03, raised 5 Oct: DOCUMENT MANAGEMENT was hidden in the
                 On Demand section, heading and link both. That is the one
                 section where service providers and workers live, so it was
                 the one place the client most needed to configure their
                 document types - and the only place they could not reach it.

                 Second time a built, permitted module has been hidden by a
                 service-type condition; the Owners module was the first, on
                 2 October. Shown everywhere now. --}}
            <li class="nav-subtitle">
                <span class="nav-subtitle-span">
                    @if($service_type == "delivery-service" || $service_type == "ecommerce-service")
                        {{ trans('lang.order_and_promotions_management') }}
                    @else
                        {{ trans('lang.document_management') }}
                    @endif
                </span>
            </li>
        
            @if($service_type == "delivery-service" || $service_type == "ecommerce-service")
            @if (in_array('orders', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('orders') !!}" aria-expanded="false">
                    <i class="ri-shopping-bag-fill"></i>
                    <span class="hide-menu">{{ trans('lang.order_plural') }}</span>
                </a>
            </li>
            @endif
            @endif

            @if($service_type == "delivery-service")
            @if (in_array('deliveryman', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('deliveryman') !!}" aria-expanded="false">
                    <i class="ri-riding-fill"></i>
                    <span class="hide-menu">{{ trans('lang.deliveryman') }}</span>
                </a>
            </li>
            @endif
            @endif

            @if($service_type == "delivery-service" || $service_type == "ecommerce-service")
            @if (in_array('gift-cards', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('gift-card.index') !!}" aria-expanded="false">
                    <i class="ri-gift-fill"></i>
                    <span class="hide-menu">{{ trans('lang.gift_card_plural') }}</span>
                </a>
            </li>
            @endif
            @endif

            @if($service_type == "delivery-service" || $service_type == "ecommerce-service")
            @if (in_array('coupons', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('coupons') !!}" aria-expanded="false">
                    <i class="ri-coupon-fill"></i>
                    <span class="hide-menu">{{ trans('lang.coupon_plural') }}</span>
                </a>
            </li>
            @endif
            @endif

            @if($service_type == "delivery-service" || $service_type == "ecommerce-service")
            @if (in_array('advertisements', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('advertisements') !!}" aria-expanded="false">
                    <i class="ri-file-list-3-fill"></i>
                    <span class="hide-menu">{{ trans('lang.add_list') }}</span>
                </a>
            </li>
            <li><a class="waves-effect waves-dark" href="{!! route('advertisements.request') !!}" aria-expanded="false">
                    <i class="ri-file-ai-2-fill"></i>
                    <span class="hide-menu">{{ trans('lang.add_requests') }}</span>
                </a>
            </li>
            {{-- #113: advert price per day per zone --}}
            @if (in_array('advertisements.edit', json_decode(@session('user_permissions'), true) ?: []))
            <li><a class="waves-effect waves-dark" href="{!! route('advertisement-prices') !!}" aria-expanded="false">
                    <i class="ri-price-tag-3-fill"></i>
                    <span class="hide-menu">{{ trans('lang.adv_prices') }}</span>
                </a>
            </li>
            @endif
            @endif
            @endif
            
            {{-- See the note on the heading above. --}}
            @if (in_array('documents', $role_has_permission))
                <li><a class="waves-effect waves-dark" href="{!! route('documents') !!}" aria-expanded="false">
                        <i class="ri-file-pdf-fill"></i>
                        <span class="hide-menu">{{ trans('lang.document_plural') }}</span>
                    </a>
                </li>
            @endif
        @endif

        @if (in_array('general-notifications', $role_has_permission) || in_array('dynamic-notifications', $role_has_permission))
        <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.notification_management') }}</span></li>
        @if (in_array('general-notifications', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('notification') !!}" aria-expanded="false">
                <i class="ri-notification-fill"></i>
                <span class="hide-menu">{{ trans('lang.send_notification') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('dynamic-notifications', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('dynamic-notification.index') !!}" aria-expanded="false">
                <i class="ri-notification-snooze-fill"></i>
                <span class="hide-menu">{{ trans('lang.dynamic_notification') }}</span>
            </a>
        </li>
        @endif
        @endif
        @if (in_array('supportHistory', $role_has_permission) )
            <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.help_support') }}</span></li>
            <li>
                <a class="waves-effect waves-dark" href="{{ route('users.support') }}" aria-expanded="false">
                    <i class="mdi mdi-message-alert"></i>
                    <span class="hide-menu">{{ trans('lang.help_support') }}</span>
                </a>
            </li>
            
        @endif
        
        @if (
            (
            in_array('providers', $role_has_permission) ||
            in_array('ondemand-categories', $role_has_permission) ||
            in_array('ondemand-coupons', $role_has_permission) ||
            in_array('ondemand-services', $role_has_permission) ||
            in_array('ondemand-workers', $role_has_permission) ||
            in_array('ondemand-bookings', $role_has_permission) ||
            in_array('parcel-service-god-eye', $role_has_permission) ||
            in_array('parcel-categories', $role_has_permission) ||
            in_array('parcel-weight', $role_has_permission) ||
            in_array('parcel-coupons', $role_has_permission) ||
            in_array('parcel-orders', $role_has_permission) ||
            in_array('cab-service-god-eye', $role_has_permission) ||
            in_array('rides', $role_has_permission) ||
            in_array('sos-rides', $role_has_permission) ||
            in_array('cab-promo', $role_has_permission) ||
            in_array('complaints', $role_has_permission) ||
            in_array('cab-vehicle-type', $role_has_permission) ||
            in_array('make', $role_has_permission) ||
            in_array('model', $role_has_permission) ||
            in_array('rental-plural-god-eye', $role_has_permission) ||
            in_array('rental-vehicle-type', $role_has_permission) ||
            in_array('rental-discount', $role_has_permission) ||
            in_array('rental-orders', $role_has_permission) ||
            in_array('rental-vehicle', $role_has_permission) ||
            in_array('rental-package', $role_has_permission) ||
            in_array('rental-listings', $role_has_permission) || in_array('rental-companies', $role_has_permission) ||
            in_array('rental-bookings', $role_has_permission) || in_array('rental-features', $role_has_permission) ||
            in_array('rental-withdrawals', $role_has_permission) || in_array('rental-settings', $role_has_permission)
            ) 
            && 
            $service_type != "delivery-service" && $service_type != "ecommerce-service" && $service_type != "event-service" && $service_type != "real-estate-service" && $service_type != "carpool-service" && $service_type != "commodities-service" && $service_type != "travel-service" && $service_type != "finance-service"
        )
        <li class="nav-subtitle">
            <span class="nav-subtitle-span">
                @if($service_type == "ondemand-service")
                    {{ trans('lang.ondemand_services_management') }}
                @elseif($service_type == "cab-service")
                    {{ trans('lang.cab_services_management') }}
                @elseif($service_type == "parcel_delivery")
                    {{ trans('lang.parcel_services_management') }}
                @elseif($service_type == "rental-service")
                    {{ trans('lang.rental_services_management') }}
                @endif
            </span>
        </li>
        @endif

        @if($service_type == "ondemand-service")
        @if (in_array('providers', $role_has_permission) || 
            in_array('ondemand-categories', $role_has_permission) || 
            in_array('ondemand-coupons', $role_has_permission) || 
            in_array('ondemand-services', $role_has_permission) || 
            in_array('ondemand-workers', $role_has_permission) || 
            in_array('ondemand-bookings', $role_has_permission)
        )

        @if (in_array('providers', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('providers') !!}" aria-expanded="false">
                <i class="ri-info-card-fill"></i>
                <span class="hide-menu">{{ trans('lang.provider_plural') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('ondemand-categories', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! url('/ondemand-categories') !!}" aria-expanded="false">
                <i class="ri-todo-fill"></i>
                <span class="hide-menu">{{ trans('lang.category') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('ondemand-coupons', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! url('ondemand-coupons') !!}" aria-expanded="false">
                <i class="ri-coupon-4-fill"></i>
                <span class="hide-menu">{{ trans('lang.coupon_plural') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('ondemand-services', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! url('ondemand-services') !!}" aria-expanded="false">
                <i class="ri-barcode-box-fill"></i>
                <span class="hide-menu">{{ trans('lang.service_plural') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('ondemand-workers', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! url('ondemand-workers') !!}" aria-expanded="false">
                <i class="ri-id-card-fill"></i>
                <span class="hide-menu">{{ trans('lang.worker_plural') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('ondemand-bookings', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! url('ondemand-bookings') !!}" aria-expanded="false">
                <i class="ri-bookmark-3-fill"></i>
                <span class="hide-menu">{{ trans('lang.booking_plural') }}</span>
            </a>
        </li>
        @endif

        {{-- #114: subscriptions providers sell to their clients --}}
        @if (in_array('provider-subscriptions', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('provider-subscriptions.plans') !!}" aria-expanded="false">
                <i class="mdi mdi-ticket-account"></i>
                <span class="hide-menu">{{ trans('lang.provider_subscription_plural') }}</span>
            </a>
        </li>
        @endif
       
        @endif
        @endif

        {{-- F5: Event Management (event tickets), shown only while an Event section is chosen in the header, like the
             restaurant menus for a delivery section. --}}
        @if($service_type == "event-service")
        @if (
            in_array('events', $role_has_permission) ||
            in_array('event-categories', $role_has_permission) ||
            in_array('event-organizers', $role_has_permission) ||
            in_array('event-sales', $role_has_permission) ||
            in_array('event-checkin', $role_has_permission)
        )
        <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.event_management_menu') }}</span></li>
        @if (in_array('events', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('events') !!}" aria-expanded="false">
                <i class="ri-calendar-event-fill"></i>
                <span class="hide-menu">{{ trans('lang.event_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('event-categories', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('event-categories') !!}" aria-expanded="false">
                <i class="ri-todo-fill"></i>
                <span class="hide-menu">{{ trans('lang.event_category_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('event-organizers', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('event-organizers') !!}" aria-expanded="false">
                <i class="ri-team-fill"></i>
                <span class="hide-menu">{{ trans('lang.event_organizer_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('event-sales', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('event-sales') !!}" aria-expanded="false">
                <i class="mdi mdi-ticket-confirmation"></i>
                <span class="hide-menu">{{ trans('lang.event_sales') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('event-checkin', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('event-checkin') !!}" aria-expanded="false">
                <i class="mdi mdi-qrcode-scan"></i>
                <span class="hide-menu">{{ trans('lang.event_checkin') }}</span>
            </a>
        </li>
        @endif
        @endif
        @endif

        {{-- Real Estate (second client document, RE1-RE9): shown only while a Real Estate section is chosen in the header,
             like Event Management. --}}
        @if($service_type == "real-estate-service")
        @if (
            in_array('realestate-agencies', $role_has_permission) ||
            in_array('realestate-properties', $role_has_permission) ||
            in_array('realestate-requests', $role_has_permission) ||
            in_array('realestate-withdrawals', $role_has_permission) ||
            in_array('realestate-types', $role_has_permission) ||
            in_array('realestate-settings', $role_has_permission)
        )
        <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.re_management_menu') }}</span></li>
        @if (in_array('realestate-properties', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('re.properties') !!}" aria-expanded="false">
                <i class="ri-building-2-fill"></i>
                <span class="hide-menu">{{ trans('lang.re_property_plural') }}</span>
            </a>
        </li>
        {{-- RE4 (client, 10 Dec): owners hand properties to agencies --}}
        <li><a class="waves-effect waves-dark" href="{!! route('re.mandates') !!}" aria-expanded="false">
                <i class="ri-shake-hands-fill"></i>
                <span class="hide-menu">{{ trans('lang.re_mandate_plural') }}</span>
            </a>
        </li>
        {{-- RE5 (client, 10 Dec): leases and monthly rents --}}
        <li><a class="waves-effect waves-dark" href="{!! route('re.leases') !!}" aria-expanded="false">
                <i class="ri-key-2-fill"></i>
                <span class="hide-menu">{{ trans('lang.re_lease_plural') }}</span>
            </a>
        </li>
        {{-- RE5 repairs (R11): tenants' reports and repairs --}}
        <li><a class="waves-effect waves-dark" href="{!! route('re.repairs') !!}" aria-expanded="false">
                <i class="ri-tools-fill"></i>
                <span class="hide-menu">{{ trans('lang.re_repair_menu') }}</span>
            </a>
        </li>
        {{-- RE6 (client, 10 Dec): construction projects and pre-sales --}}
        <li><a class="waves-effect waves-dark" href="{!! route('re.projects') !!}" aria-expanded="false">
                <i class="ri-building-2-fill"></i>
                <span class="hide-menu">{{ trans('lang.re_prj_plural') }}</span>
            </a>
        </li>
        {{-- RE9 (client, 10 Dec): reports and monthly summaries --}}
        <li><a class="waves-effect waves-dark" href="{!! route('re.reports') !!}" aria-expanded="false">
                <i class="ri-bar-chart-box-fill"></i>
                <span class="hide-menu">{{ trans('lang.re_rep_menu') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('realestate-requests', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('re.requests') !!}" aria-expanded="false">
                <i class="ri-question-answer-fill"></i>
                <span class="hide-menu">{{ trans('lang.re_request_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('realestate-withdrawals', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('re.withdrawals') !!}" aria-expanded="false">
                <i class="ri-wallet-3-fill"></i>
                <span class="hide-menu">{{ trans('lang.re_withdrawal_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('realestate-agencies', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('re.agencies') !!}" aria-expanded="false">
                <i class="ri-briefcase-4-fill"></i>
                <span class="hide-menu">{{ trans('lang.re_agency_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('realestate-types', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('re.types') !!}" aria-expanded="false">
                <i class="ri-home-gear-fill"></i>
                <span class="hide-menu">{{ trans('lang.re_type_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('realestate-settings', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('re.settings') !!}" aria-expanded="false">
                <i class="ri-settings-4-fill"></i>
                <span class="hide-menu">{{ trans('lang.re_settings') }}</span>
            </a>
        </li>
        @endif
        @endif
        @endif

        @if($service_type == "parcel_delivery")
        @if (
            in_array('parcel-service-god-eye', $role_has_permission) || 
            in_array('parcel-categories', $role_has_permission) || 
            in_array('parcel-weight', $role_has_permission) || 
            in_array('parcel-coupons', $role_has_permission) || 
            in_array('parcel-orders', $role_has_permission)
        )

        @if (in_array('parcel-service-god-eye', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('map.parcel') !!}" aria-expanded="false">
                <i class="ri-taxi-wifi-fill"></i>
                <span class="hide-menu">{{ trans('lang.live_tracking') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('parcel-categories', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('parcelCategory') !!}" aria-expanded="false">
                <i class="ri-box-3-fill"></i>
                <span class="hide-menu">{{ trans('lang.parcel_category') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('parcel-weight', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('parcel_weight') !!}" aria-expanded="false">
                <i class="ri-weight-fill"></i>
                <span class="hide-menu">{{ trans('lang.parcel_weight') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('parcel-coupons', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('parcel_coupons') !!}" aria-expanded="false">
                <i class="ri-ticket-2-fill"></i>
                <span class="hide-menu">{{ trans('lang.parcel_coupons') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('parcel-orders', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('parcel_orders') !!}" aria-expanded="false">
                <i class="ri-shopping-cart-fill"></i>
                <span class="hide-menu">{{ trans('lang.parcel_orders') }}</span>
            </a>
        </li>
        @endif

        @endif
        @endif

        @if($service_type == "cab-service")
        @if (
        in_array('cab-service-god-eye', $role_has_permission) || 
        in_array('rides', $role_has_permission) || 
        in_array('sos-rides', $role_has_permission) || 
        in_array('cab-promo', $role_has_permission) || 
        in_array('complaints', $role_has_permission) || 
        in_array('cab-vehicle-type', $role_has_permission) ||
        in_array('make', $role_has_permission) ||
        in_array('model', $role_has_permission)
        )

        @if (in_array('cab-service-god-eye', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('map.cab') !!}" aria-expanded="false">
                <i class="ri-train-wifi-fill"></i>
                <span class="hide-menu">{{ trans('lang.live_tracking') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('rides', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rides') !!}" aria-expanded="false">
                <i class="ri-police-car-fill"></i>
                <span class="hide-menu">{{ trans('lang.rides') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('sos-rides', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('sos') !!}" aria-expanded="false">
                <i class="ri-car-washing-fill"></i>
                <span class="hide-menu">{{ trans('lang.sos_ride') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('cab-promo', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('settings.promos') !!}" aria-expanded="false">
                <i class="ri-discount-percent-fill"></i>
                <span class="hide-menu">{{ trans('lang.promo_pural') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('complaints', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('complaints') !!}" aria-expanded="false">
                <i class="ri-sticky-note-add-fill"></i>
                <span class="hide-menu">{{ trans('lang.complaints') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('cab-vehicle-type', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('vehicleType') !!}" aria-expanded="false">
                <i class="ri-caravan-fill"></i>
                <span class="hide-menu">{{ trans('lang.vehicle_type') }}</span>
            </a>
        </li>
        @endif

        @endif
        @endif

        @if($service_type == "cab-service" || $service_type == "rental-service")
        @if (in_array('make', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('carMake') !!}" aria-expanded="false">
                <i class="ri-car-fill"></i>
                <span class="hide-menu">{{ trans('lang.make') }}</span>
            </a>
        </li>
        @endif

        @if (in_array('model', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('carModel') !!}" aria-expanded="false">
                <i class="ri-roadster-fill"></i>
                <span class="hide-menu">{{ trans('lang.model') }}</span>
            </a>
        </li>
        @endif
        @endif

        @if($service_type == "rental-service")
        {{-- Car Rental marketplace (client's point 79, 28 Dec): it replaces the old way (type + package); the old screens stay
             below under "Old rentals", to read the old data --}}
        @if (in_array('rental-listings', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rm.listings') !!}" aria-expanded="false">
                <i class="ri-car-fill"></i>
                <span class="hide-menu">{{ trans('lang.rm_listing_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('rental-companies', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rm.companies') !!}" aria-expanded="false">
                <i class="ri-building-2-fill"></i>
                <span class="hide-menu">{{ trans('lang.rm_company_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('rental-bookings', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rm.bookings') !!}" aria-expanded="false">
                <i class="ri-calendar-check-fill"></i>
                <span class="hide-menu">{{ trans('lang.rm_booking_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('rental-features', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rm.features') !!}" aria-expanded="false">
                <i class="ri-list-check-3"></i>
                <span class="hide-menu">{{ trans('lang.rm_feature_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('rental-withdrawals', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rm.withdrawals') !!}" aria-expanded="false">
                <i class="ri-bank-card-fill"></i>
                <span class="hide-menu">{{ trans('lang.rm_withdrawal_plural') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('rental-settings', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rm.settings') !!}" aria-expanded="false">
                <i class="ri-settings-4-fill"></i>
                <span class="hide-menu">{{ trans('lang.rm_settings') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('rental-vehicle-type', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rentalvehicleType') !!}" aria-expanded="false">
                <i class="ri-police-car-fill"></i>
                <span class="hide-menu">{{ trans('lang.rental_vehicle_type') }}</span>
            </a>
        </li>
        @endif
        @if (
            in_array('rental-plural-god-eye', $role_has_permission) || 
            in_array('rental-discount', $role_has_permission) || 
            in_array('rental-orders', $role_has_permission) || 
            in_array('rental-vehicle', $role_has_permission) || 
            in_array('rental-package', $role_has_permission)
        )
        <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.rm_old_rentals') }}</span></li>

        @if (in_array('rental-plural-god-eye', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('map.rental') !!}" aria-expanded="false">
                <i class="ri-router-fill"></i>
                <span class="hide-menu">{{ trans('lang.live_tracking') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('rental-discount', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rentaldiscount') !!}" aria-expanded="false">
                <i class="ri-discount-percent-fill"></i>
                <span class="hide-menu">{{ trans('lang.rental_discount') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('rental-orders', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rental_orders') !!}" aria-expanded="false">
                <i class="ri-shopping-cart-2-fill"></i>
                <span class="hide-menu">{{ trans('lang.rental_orders') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('rental-vehicle', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rentalvehicle') !!}" aria-expanded="false">
                <i class="ri-police-car-fill"></i>
                <span class="hide-menu">{{ trans('lang.rental_vehicle') }}</span>
            </a>
        </li>
        @endif
        @if (in_array('rental-package', $role_has_permission))
        <li><a class="waves-effect waves-dark" href="{!! route('rental-package') !!}" aria-expanded="false">
                <i class="ri-police-car-fill"></i>
                <span class="hide-menu">{{ trans('lang.rental_packages') }}</span>
            </a>
        </li>
        @endif
        
        @endif
        @endif

        @if ($service_type != "real-estate-service" && $service_type != "carpool-service" && $service_type != "commodities-service" && $service_type != "travel-service" && $service_type != "finance-service" && (
        in_array('payout-request-vendor', $role_has_permission) ||
        in_array('drivers-payout', $role_has_permission) ||
        in_array('payout-request-provider', $role_has_permission) ||
        ($service_type == "event-service" && in_array('event-payouts', $role_has_permission))
        ))
            <li class="nav-subtitle"><span class="nav-subtitle-span">{{ trans('lang.disbursement_management') }}</span></li>

            @if($service_type == "delivery-service" || $service_type == "ecommerce-service")
            @if (in_array('payout-request-vendor', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('payoutRequests.vendor.disbursement') !!}" aria-expanded="false">
                    <i class="ri-store-fill"></i>
                    <span class="hide-menu">{{ trans('lang.store_disburesement') }}</span>
                </a>
            </li>
            @endif
            @endif

            @if($service_type == "cab-service" || $service_type == "parcel_delivery" || $service_type == "rental-service")
            @if (in_array('payout-request-vendor', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('payoutRequests.owner.disbursement') !!}" aria-expanded="false">
                    <i class="ri-store-fill"></i>
                    <span class="hide-menu">{{ trans('lang.owner_disburesement') }}</span>
                </a>
            </li>
            @endif
            @endif

            @if($service_type != "ecommerce-service" && $service_type != "ondemand-service" && $service_type != "event-service" && $service_type != "real-estate-service" && $service_type != "carpool-service" && $service_type != "commodities-service" && $service_type != "travel-service" && $service_type != "finance-service")
            @if (in_array('drivers-payout', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('payoutRequests.driver.disbursement') !!}" aria-expanded="false">
                    <i class="ri-store-2-fill"></i>
                    <span class="hide-menu">{{ trans('lang.driver_disburesement') }}</span>
                </a>
            </li>
            @endif
            @endif

            @if($service_type == "ondemand-service")
            @if (in_array('payout-request-provider', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('payoutRequests.providers.disbursement') !!}" aria-expanded="false">
                    <i class="ri-store-3-fill"></i>
                    <span class="hide-menu">{{ trans('lang.provider_disburesement') }}</span>
                </a>
            </li>
            @endif
            @endif

            {{-- F5: what each event organizer is owed, paid by hand and recorded here --}}
            @if($service_type == "event-service")
            @if (in_array('event-payouts', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('event-payouts') !!}" aria-expanded="false">
                    <i class="mdi mdi-cash-multiple"></i>
                    <span class="hide-menu">{{ trans('lang.event_payouts') }}</span>
                </a>
            </li>
            @endif
            @endif
            
        @endif

        {{-- Spideli Finance (admin Phase A). F88 (client, 28 Dec): only in Finance mode (the picker's Spideli Finance tile, or a Finance page). --}}
        @if ($financeMode && (in_array('finance-settings', $role_has_permission) || in_array('finance-ledger', $role_has_permission) || in_array('finance-audit', $role_has_permission)
            || in_array('finance-customers', $role_has_permission) || in_array('finance-kyc', $role_has_permission) || in_array('finance-payments', $role_has_permission)
            || in_array('finance-groups', $role_has_permission) || in_array('finance-investments', $role_has_permission)
            || in_array('finance-insurance', $role_has_permission)
            || in_array('finance-financing', $role_has_permission)
            || in_array('finance-content', $role_has_permission)
            || in_array('finance-tickets', $role_has_permission) || in_array('finance-reports', $role_has_permission)))
            <li class="nav-subtitle"><span class="nav-subtitle-span">{{ __('Spideli Finance') }}</span></li>
            <li><a class="waves-effect waves-dark" href="{!! route('finance.dashboard') !!}" aria-expanded="false">
                    <i class="ri-dashboard-3-fill"></i>
                    <span class="hide-menu">{{ __('Finance dashboard') }}</span>
                </a>
            </li>
            @if (in_array('finance-settings', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.settings') !!}" aria-expanded="false">
                    <i class="ri-settings-4-fill"></i>
                    <span class="hide-menu">{{ __('Finance settings') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-customers', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.customers') !!}" aria-expanded="false">
                    <i class="ri-user-star-fill"></i>
                    <span class="hide-menu">{{ __('Finance customers') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-kyc', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.kyc') !!}" aria-expanded="false">
                    <i class="ri-id-card-fill"></i>
                    <span class="hide-menu">{{ __('KYC review') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-payments', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.payments') !!}" aria-expanded="false">
                    <i class="ri-exchange-dollar-fill"></i>
                    <span class="hide-menu">{{ __('Payouts and receipts') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-groups', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.savings') !!}" aria-expanded="false">
                    <i class="ri-safe-2-fill"></i>
                    <span class="hide-menu">{{ __('Collective savings') }}</span>
                </a>
            </li>
            <li><a class="waves-effect waves-dark" href="{!! route('finance.tontines') !!}" aria-expanded="false">
                    <i class="ri-group-fill"></i>
                    <span class="hide-menu">{{ __('Tontines') }}</span>
                </a>
            </li>
            <li><a class="waves-effect waves-dark" href="{!! route('finance.loans') !!}" aria-expanded="false">
                    <i class="ri-hand-coin-fill"></i>
                    <span class="hide-menu">{{ __('Member loans') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-investments', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.investments') !!}" aria-expanded="false">
                    <i class="ri-line-chart-fill"></i>
                    <span class="hide-menu">{{ __('Investments') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-insurance', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.insurance') !!}" aria-expanded="false">
                    <i class="ri-shield-cross-fill"></i>
                    <span class="hide-menu">{{ __('Insurance') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-financing', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.financing') !!}" aria-expanded="false">
                    <i class="ri-briefcase-4-fill"></i>
                    <span class="hide-menu">{{ __('Project financing') }}</span>
                </a>
            </li>
            <li><a class="waves-effect waves-dark" href="{!! route('finance.financing.opportunities') !!}" aria-expanded="false">
                    <i class="ri-lightbulb-flash-fill"></i>
                    <span class="hide-menu">{{ __('Investment opportunities') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-content', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.content') !!}" aria-expanded="false">
                    <i class="ri-stock-fill"></i>
                    <span class="hide-menu">{{ __('Markets and content') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-tickets', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.tickets') !!}" aria-expanded="false">
                    <i class="ri-customer-service-2-fill"></i>
                    <span class="hide-menu">{{ __('Support tickets') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-reports', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.reports') !!}" aria-expanded="false">
                    <i class="ri-bar-chart-box-fill"></i>
                    <span class="hide-menu">{{ __('Finance reports') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-ledger', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.ledger') !!}" aria-expanded="false">
                    <i class="ri-book-2-fill"></i>
                    <span class="hide-menu">{{ __('Ledger') }}</span>
                </a>
            </li>
            {{-- F22: older months of history paid for by customers --}}
            <li><a class="waves-effect waves-dark" href="{!! route('finance.statements') !!}" aria-expanded="false">
                    <i class="ri-file-list-3-line"></i>
                    <span class="hide-menu">{{ __('Statement payments') }}</span>
                </a>
            </li>
            <li><a class="waves-effect waves-dark" href="{!! route('finance.approvals') !!}" aria-expanded="false">
                    <i class="ri-shield-check-fill"></i>
                    <span class="hide-menu">{{ __('Approvals') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance.reconcile', json_decode(session('user_permissions') ?? '[]', true) ?: []))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.reconciliation') !!}" aria-expanded="false">
                    <i class="ri-scales-3-fill"></i>
                    <span class="hide-menu">{{ __('Bank reconciliation') }}</span>
                </a>
            </li>
            @endif
            @if (in_array('finance-audit', $role_has_permission))
            <li><a class="waves-effect waves-dark" href="{!! route('finance.audit') !!}" aria-expanded="false">
                    <i class="ri-file-list-3-fill"></i>
                    <span class="hide-menu">{{ __('Audit log') }}</span>
                </a>
            </li>
            @endif
        @endif

    </ul>

    <p class="web_version"></p>

</nav>
<script>
    function filterMenu() {
        const searchInput = document.getElementById('sideBarSearchInput').value.toLowerCase();
        const menuItems = document.getElementById('sidebarnav').getElementsByTagName('li');
        for (let i = 0; i < menuItems.length; i++) {
            const item = menuItems[i];
            const itemText = item.textContent.toLowerCase();
            if (itemText.indexOf(searchInput) === -1) {
                item.style.display = 'none';
            } else {
                item.style.display = '';
            }
        }
    }
</script>