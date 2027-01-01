<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" <?php if (str_replace('_', '-', app()->getLocale()) == 'ar' || @$_COOKIE['is_rtl'] == 'true') { ?> dir="rtl" <?php } ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('layouts.network')
    <title>{{ config('app.name', 'Laravel') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('images/spideli-circle.png') }}">
    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css?family=Nunito" rel="stylesheet">
    <!-- Styles -->
    <link href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">

    <?php if (str_replace('_', '-', app()->getLocale()) == 'ar' || @$_COOKIE['is_rtl'] == 'true') { ?>
        <link href="{{asset('assets/plugins/bootstrap/css/bootstrap-rtl.min.css')}}" rel="stylesheet">
    <?php } ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-timepicker/0.5.2/css/bootstrap-timepicker.min.css">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
    
    <?php if (str_replace('_', '-', app()->getLocale()) == 'ar' || @$_COOKIE['is_rtl'] == 'true') { ?>
        <link href="{{asset('css/style_rtl.css')}}" rel="stylesheet">
    <?php } ?>
    
    <link href="{{ asset('css/icons/font-awesome/css/font-awesome.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/toast-master/css/jquery.toast.css')}}" rel="stylesheet">
    <link href="{{ asset('css/colors/blue.css') }}" rel="stylesheet">
    <link href="{{ asset('css/chosen.css') }}" rel="stylesheet">
    <link href="{{ asset('css/bootstrap-tagsinput.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/summernote/summernote-bs4.css') }}" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <!-- Datatable css -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.2.3/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">
    <link rel="stylesheet" href="{{ asset('assets/plugins/select2/dist/css/select2.min.css')}}">
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet-draw/dist/leaflet.draw.css" />
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link href="{{ asset('css/toastr.min.css')}}" rel="stylesheet">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">

    <script>
        function setCookie(cname, cvalue, exdays) {
            const d = new Date();
            d.setTime(d.getTime() + (exdays * 24 * 60 * 60 * 1000));
            let expires = "expires=" + d.toUTCString();
            document.cookie = cname + "=" + cvalue + ";" + expires + ";path=/";
        }

        function getCookie(cname) {
            let name = cname + "=";
            let ca = document.cookie.split(';');
            for (let i = 0; i < ca.length; i++) {
                let c = ca[i];
                while (c.charAt(0) == ' ') {
                    c = c.substring(1);
                }
                if (c.indexOf(name) == 0) {
                    return c.substring(name.length, c.length);
                }
            }
            return "";
        }
        let admin_panel_color = getCookie("admin_panel_color");
        if (admin_panel_color) {
            document.documentElement.style.setProperty('--admin-panel-color', admin_panel_color);
        }
    </script>

    <!-- @yield('style') -->
     
     <style>
        :root {
            --admin-panel-color: "#000000";
        }
    </style>

    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>

<body>
    <div id="app" class="fix-header fix-sidebar card-no-border">
        <div id="main-wrapper">
            <div id="data-table_processing" class="page-overlay" style="display:none;">
                <div class="overlay-text">
                    <img src="{{asset('images/spinner.gif')}}">
                </div>
            </div>
            <header class="topbar non-printable">
                <nav class="navbar top-navbar navbar-expand-md navbar-light">
                    @include('layouts.header')
                </nav>
            </header>
            <aside class="left-sidebar non-printable">
                <div class="scroll-sidebar">
                    @include('layouts.menu')
                </div>
            </aside>
        </div>
        <main class="py-4">
            @yield('content')
        </main>
    </div>
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-draw/dist/leaflet.draw.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet-editable/0.7.3/leaflet.editable.min.js"></script>
    <script src="https://unpkg.com/leaflet-draw@0.4.14/dist/leaflet.draw-src.js"></script>
    <script src="https://unpkg.com/leaflet-geojson-layer/src/leaflet.geojson.js"></script>
    <script src="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="{{ asset('assets/plugins/bootstrap/js/popper.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/jquery.slimscroll.js') }}"></script>
    <script src="{{ asset('js/waves.js') }}"></script>
    <script src="{{ asset('js/sidebarmenu.js') }}"></script>
    <script src="{{ asset('assets/plugins/sticky-kit-master/dist/sticky-kit.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/sparkline/jquery.sparkline.min.js')}}"></script>
    <script src="{{ asset('js/custom.min.js') }}"></script>
    <script src="{{ asset('assets/plugins/summernote/summernote-bs4.js')}}"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
    {{-- F96: list queries kept 30 s in memory (page change, sort, search reuse them; any save clears them) --}}
    <script src="{{ asset('js/spideli-query-cache.js') }}?v={{ @filemtime(public_path('js/spideli-query-cache.js')) }}"></script>
    @auth
    {{-- F37: the system log records every change this page saves to Firestore --}}
    <script>window.SPIDELI_ACTIVITY = { url: {!! json_encode(route('system-log.record')) !!}, token: {!! json_encode(csrf_token()) !!} };</script>
    <script src="{{ asset('js/spideli-activity.js') }}?v={{ @filemtime(public_path('js/spideli-activity.js')) }}"></script>
    @endauth
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-storage-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-database-compat.js"></script>
    <script src="https://unpkg.com/geofirestore@5.2.0/dist/geofirestore.js"></script>
    <script src="https://cdn.firebase.com/libs/geofire/5.0.1/geofire.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/chosen.jquery.js') }}"></script>
    <script src="{{ asset('js/jquery.resizeImg.js') }}"></script>
    <script src="{{ asset('js/bootstrap-tagsinput.js') }}"></script>
    <script src="{{ asset('js/crypto-js.js') }}"></script>
    <script src="{{ asset('js/jquery.cookie.js') }}"></script>
    <script src="{{ asset('js/jquery.validate.js') }}"></script>
    <script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') }}"></script>
    <script src="{{ asset('js/jquery.masking.js') }}"></script>
    <script src="{{ asset('js/toastr.min.js') }}"></script>
    
    <!-- Datatable script -->
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script type="text/javascript" src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-timepicker/0.5.2/js/bootstrap-timepicker.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.3/js/dataTables.buttons.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.1/xlsx.full.min.js"></script>
    <script type="text/javascript"src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.24/jspdf.plugin.autotable.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.html5.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.print.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-timepicker/0.5.2/js/bootstrap-timepicker.min.js"></script>
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-timepicker/0.5.2/js/bootstrap-timepicker.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>

    <script type="text/javascript">
        jQuery(window).scroll(function () {
            var scroll = jQuery(window).scrollTop();
            if (scroll <= 60) {
                jQuery("body").removeClass("sticky");
            } else {
                jQuery("body").addClass("sticky");
            }
        });
        const datatableLang = {
            "decimal":        "",
            "emptyTable":     "{{ trans('lang.no_record_found') }}",
            "info":           "{{ trans('lang.datatable_info') }}", 
            "infoEmpty":      "{{ trans('lang.datatable_info_empty') }}", 
            "infoFiltered":   "{{ trans('lang.datatable_info_filtered') }}", 
            "lengthMenu":     "{{ trans('lang.datatable_length_menu') }}",
            "loadingRecords": "{{ trans('lang.loading') }}",
            "processing":     "{{ trans('lang.processing') }}",
            "search":         "{{ trans('lang.search') }}",
            "zeroRecords":    "{{ trans('lang.no_record_found') }}",
            "paginate": {
                "first":      "{{ trans('lang.first') }}",
                "last":       "{{ trans('lang.last') }}",
                "next":       "{{ trans('lang.next') }}",
                "previous":   "{{ trans('lang.previous') }}"
            },
            "aria": {
                "sortAscending":  ": {{ trans('lang.sort_asc') }}",
                "sortDescending": ": {{ trans('lang.sort_desc') }}"
            }
        };
    </script>
    <script type="text/javascript">

        var languages_list_main = [];
        var database = firebase.firestore();
        var geoFirestore = new GeoFirestore(database);
        var createdAtman = firebase.firestore.Timestamp.fromDate(new Date());
        var createdAt = { _nanoseconds: createdAtman.nanoseconds, _seconds: createdAtman.seconds };
        var mapType = 'ONLINE';

        /* ------------------------------------------------------------------
         * Multi-Region scope
         * ------------------------------------------------------------------
         * The admin picks a region with the header switcher, which stores it in
         * the `region_id` cookie, mirroring the existing `service_type` /
         * `section_id` section-switcher pattern.
         *
         * The cookie is never trusted on its own. AppServiceProvider resolves
         * it against the regions the admin is actually assigned to and hands
         * the result down as `admin_active_region`, so editing the cookie by
         * hand cannot widen an admin's access. `allowedRegionIds` is empty for
         * an unbound admin, who may work in every region.
         *
         * Usage in a list view:
         *     var ref = regionScoped(database.collection('vendors'));
         *
         * Usage before a write:
         *     database.collection('vendors').doc(id).set(withRegion(payload));
         * ------------------------------------------------------------------ */
        var REGION_COOKIE = 'region_id';
        var REGION_FIELD = 'regionId';
        var allowedRegionIds = {!! json_encode($admin_user_regions) !!};
        var activeRegionId = '{{ $admin_active_region }}';
        var activeRegionData = null;

        /* An admin assigned to one or more regions cannot step outside them.
         * Their "All Regions" view is all of their own regions (point 95). */
        function isRegionBound() {
            return allowedRegionIds.length > 0;
        }

        function isRegionAllowed(regionId) {
            if (!isRegionBound()) {
                return true;
            }
            return allowedRegionIds.indexOf(regionId) !== -1;
        }

        function getActiveRegionId() {
            return activeRegionId || '';
        }

        /* ---- "All Regions" for every admin (client point 95, 2 Nov 2026) ----
         * The regions in scope right now: the region picked in the header; or,
         * on "All Regions", none at all for an admin with no region limit
         * ([] = no filter), and all of their own regions for an admin bound to
         * some. Every region filter below goes through this, so a bound admin
         * on "All Regions" still never sees outside their regions. */
        function activeRegionIds() {
            var regionId = getActiveRegionId();
            if (regionId) {
                return [regionId];
            }
            return isRegionBound() ? allowedRegionIds.slice() : [];
        }

        function regionIdInScope(regionId) {
            var ids = activeRegionIds();
            return ids.length === 0 || ids.indexOf(regionId) !== -1;
        }

        function anyRegionInScope(list) {
            var ids = activeRegionIds();
            if (ids.length === 0) {
                return true;
            }
            return Array.isArray(list) && list.some(function (id) { return ids.indexOf(id) !== -1; });
        }

        function hasRegionScope() {
            return activeRegionIds().length > 0;
        }

        /* Apply the active region filter to a Firestore collection/query.
         * Returns the query untouched when no region is selected, so existing
         * behaviour is preserved for an "All Regions" admin. */
        /* ---- Which drivers a driver list shows (12 Oct 2026) -------------
         * The Drivers list showed 10 of 244 drivers. It asked Firestore for
         * isOwner == false AND sectionIds containing this section - and an
         * equality filter DROPS every document that lacks the field: 175
         * drivers have no isOwner and 148 have no section field at all (only
         * serviceType). Its filters then switched to a third field, sectionId.
         *
         * So the lists now read every driver of the region and decide here.
         * A driver is in a section when sectionIds contains it, OR sectionId is
         * it, OR - having neither - their serviceType / serviceTypes is the
         * section's service type. A driver with a section field elsewhere is
         * NOT pulled in by service type. A missing isOwner means "not an
         * owner"; only isOwner === true is an owner. */
        /* ---- The global Admin Commission switch (client, 14 Oct, option A) -----
         * Settings > Admin Commission > "Enable Admin Commission" is the MASTER of
         * ALL admin commission - a section's, and a store's or provider's own rate.
         * Off (or not saved yet): no commission is charged anywhere. On: as before.
         * Spec for the apps: admin docs/APP-SPEC-GLOBAL-COMMISSION-SWITCH.md. */
        var globalAdminCommissionPromise = null;

        function globalAdminCommissionOn() {
            if (!globalAdminCommissionPromise) {
                globalAdminCommissionPromise = firebase.firestore().collection('settings').doc('AdminCommission').get()
                    .then(function (snap) { return !!(snap.exists && snap.data().isEnabled === true); })
                    .catch(function (err) { console.error('global commission switch could not be read', err); return false; });
            }
            return globalAdminCommissionPromise;
        }

        /* ---- Admin Product & Service Commission (client point 87, 3 Nov 2026) --
         * A second commission, taken from the store's / provider's earnings;
         * the customer's price does not change, and adminCommission is not
         * touched. Stored as productServiceCommission { enable, type:
         * "percentage" | "fixed", commission } on sections, vendors and users
         * (providers). The box is partials/product_service_commission. */
        function pscToggle() {
            $('#psc_fields').toggle($('#psc_enable').is(':checked'));
        }

        function pscFill(value) {
            value = value || {};
            var on = value.enable === true;
            $('#psc_enable').prop('checked', on);
            $('#psc_type').val(value.type === 'fixed' ? 'fixed' : 'percentage');
            $('#psc_value').val(on ? value.commission : '');
            pscToggle();
        }

        /* The value to save, or null when it is invalid: switched on but not
         * above 0, or a percentage above 100. */
        function pscRead() {
            if (!$('#psc_enable').is(':checked')) {
                return { enable: false, type: null, commission: 0 };
            }
            var type = $('#psc_type').val() === 'fixed' ? 'fixed' : 'percentage';
            var value = parseFloat($('#psc_value').val());
            if (!(value > 0) || (type === 'percentage' && value > 100)) {
                return null;
            }
            return { enable: true, type: type, commission: value };
        }

        $(document).on('change', '#psc_enable', pscToggle);

        function driverInSection(driver, sectionId, sectionType) {
            if (!driver || driver.isOwner === true) {
                return false;
            }
            if (!sectionId) {
                return true;
            }
            var ids = Array.isArray(driver.sectionIds) ? driver.sectionIds : [];
            if (ids.indexOf(sectionId) !== -1 || driver.sectionId === sectionId) {
                return true;
            }
            if (ids.length || driver.sectionId) {
                return false;
            }
            var types = Array.isArray(driver.serviceTypes) ? driver.serviceTypes.slice() : [];
            if (driver.serviceType) {
                types.push(driver.serviceType);
            }
            return !!sectionType && types.indexOf(sectionType) !== -1;
        }

        /* The list's status and date filters, applied to the record rather
         * than to the query - a query filter on `active` or `createdAt` would
         * drop drivers missing those fields, and needs composite indexes. */
        function driverPassesListFilters(driver, status, from, to) {
            if (status === 'active' && driver.active !== true) {
                return false;
            }
            if (status && status !== 'active' && driver.active === true) {
                return false;
            }
            if (from || to) {
                var created = (driver.createdAt && typeof driver.createdAt.toDate === 'function') ? driver.createdAt.toDate() : null;
                if (!created) {
                    return false;
                }
                if (from && created < from) {
                    return false;
                }
                if (to && created > to) {
                    return false;
                }
            }
            return true;
        }

        /* Several regions use 'in' (Firestore: at most 30 combinations per
         * query with any other 'in', so up to 5 regions next to a 6-status
         * filter). 'in' uses the same indexes as '=='. */
        function regionScoped(query, field) {
            var ids = activeRegionIds();
            if (ids.length === 0) {
                return query;
            }
            if (ids.length === 1) {
                return query.where(field || REGION_FIELD, '==', ids[0]);
            }
            return query.where(field || REGION_FIELD, 'in', ids);
        }

        /* Stamp the active region onto a payload before writing it.
         * An explicit value already present on the payload always wins. */
        function withRegion(data, field) {
            data = data || {};
            var key = field || REGION_FIELD;
            /* On "All Regions", an admin bound to exactly one region still
             * stamps it; one bound to several picks it on the form. */
            var regionId = getActiveRegionId() || (allowedRegionIds.length === 1 ? allowedRegionIds[0] : '');
            if (regionId && (data[key] === undefined || data[key] === null || data[key] === '')) {
                data[key] = regionId;
            }
            return data;
        }

        /* ---- Multi-region records ------------------------------------------
         * Some records legitimately belong to several regions at once. A
         * customer who has ordered in Cameroon and in France must appear to the
         * admin of both, so they carry a `regionIds` array rather than a single
         * `regionId`, and are matched with array-contains.
         *
         *     var ref = regionScopedAny(database.collection('users')...);
         * ------------------------------------------------------------------ */
        var REGION_FIELD_MANY = 'regionIds';

        function regionScopedAny(query, field) {
            var ids = activeRegionIds();
            if (ids.length === 0) {
                return query;
            }
            if (ids.length === 1) {
                return query.where(field || REGION_FIELD_MANY, 'array-contains', ids[0]);
            }
            return query.where(field || REGION_FIELD_MANY, 'array-contains-any', ids);
        }

        /* Guard for a record fetched outside a scoped query, for the same
         * many-regions shape. */
        function isInAnyActiveRegion(data, field) {
            if (activeRegionIds().length === 0) {
                return true;
            }
            if (!data) {
                return false;
            }
            return anyRegionInScope(data[field || REGION_FIELD_MANY]);
        }

        /* Narrows an already-fetched snapshot to the active region and returns
         * the surviving docs.
         *
         * Dashboard statistics fetch whole result sets and count them in the
         * browser, so filtering here costs no extra reads — and unlike adding
         * regionId to each of those queries, it needs no composite indexes.
         * Firestore allows 200 per database and the statistics screens alone
         * would need over a hundred.
         *
         *     let orders = regionDocs(ordersSnapshot);
         *     let total  = orders.length;
         */
        function regionDocs(snapshot, field) {
            var docs = (snapshot && snapshot.docs) ? snapshot.docs : [];
            if (activeRegionIds().length === 0) {
                return docs;
            }
            return docs.filter(function (doc) {
                return isInActiveRegion(doc.data(), field);
            });
        }

        /* Client-side guard for documents fetched outside a scoped query
         * (e.g. a direct doc().get() on an edit screen). */
        function isInActiveRegion(data, field) {
            if (activeRegionIds().length === 0) {
                return true;
            }
            if (!data) {
                return false;
            }
            return regionIdInScope(data[field || REGION_FIELD]);
        }

        async function getActiveRegion() {
            var regionId = getActiveRegionId();
            if (!regionId) {
                return null;
            }
            if (activeRegionData && activeRegionData.id === regionId) {
                return activeRegionData;
            }
            var snapshot = await database.collection('regions').doc(regionId).get();
            activeRegionData = snapshot.exists ? snapshot.data() : null;
            return activeRegionData;
        }

        /* Resolves the currency to display amounts in.
         *
         * A region may name its own currency; otherwise the globally active
         * currency is used, which is the behaviour the panel had before regions
         * existed.
         *
         * Two ways in:
         *   regionCurrencyRef()        - the region the admin is working in.
         *                                Used by list and dashboard screens.
         *   recordCurrencyRef(regionId) - the region a record belongs to. Used
         *                                where one record's money is shown, so
         *                                a French order reads in euros even
         *                                while viewing All Regions. The stored
         *                                amount is only a number; the currency
         *                                comes from the record's region, and
         *                                showing the wrong symbol misstates
         *                                money rather than just looking odd. */
        var regionCurrencyCache = {};

        async function getCurrencyForRegion(regionId) {
            var key = regionId ? regionId : '__global__';
            if (regionCurrencyCache[key] !== undefined) {
                return regionCurrencyCache[key];
            }

            var currency = null;

            if (regionId) {
                var regionSnapshot = await database.collection('regions').doc(regionId).get();
                var region = regionSnapshot.exists ? regionSnapshot.data() : null;
                if (region && region.currencyId) {
                    var snapshot = await database.collection('currencies').doc(region.currencyId).get();
                    if (snapshot.exists) {
                        currency = snapshot.data();
                    }
                }
            }

            if (currency == null) {
                /* Queries Firestore directly on purpose: routing this through
                 * the refs below would call back into this function. */
                var fallback = await database.collection('currencies').where('isActive', '==', true).get();
                if (fallback.docs.length > 0) {
                    currency = fallback.docs[0].data();
                }
            }

            regionCurrencyCache[key] = currency;
            return currency;
        }

        async function getRegionCurrency() {
            return await getCurrencyForRegion(getActiveRegionId());
        }

        /* ---- Delivery management -------------------------------------------
         * Manual driver assignment, the record of who was assigned to what and
         * when, and re-sending a notification a driver never acted on.
         *
         * Every assignment action is written to `order_assignment_history` so
         * the trail survives later reassignment - the order document only ever
         * holds the driver currently on the job.
         * ------------------------------------------------------------------ */
        var DELIVERY_HISTORY_COLLECTION = 'order_assignment_history';

        /* Records one action against an order. Never throws into the caller:
         * failing to write the audit row must not lose the assignment itself. */
        async function logDeliveryAction(entry) {
            try {
                var id = database.collection('tmp').doc().id;
                await database.collection(DELIVERY_HISTORY_COLLECTION).doc(id).set({
                    'id': id,
                    'orderId': entry.orderId || '',
                    'orderType': entry.orderType || 'vendor_orders',
                    'driverId': entry.driverId || '',
                    'driverName': entry.driverName || '',
                    'action': entry.action || '',
                    'orderStatus': entry.orderStatus || '',
                    'note': entry.note || '',
                    'adminName': '{{ addslashes(Auth::user()->name ?? "") }}',
                    'regionId': entry.regionId || getActiveRegionId(),
                    'createdAt': firebase.firestore.FieldValue.serverTimestamp()
                });
                return true;
            } catch (e) {
                console.error('Could not record the delivery action', e);
                return false;
            }
        }

        /* Pushes a notification to one driver. Returns false when the driver has
         * no device token rather than pretending it was delivered. */
        function sendDriverNotification(fcmToken, title, message, payload) {
            if (!fcmToken) {
                return $.Deferred().resolve({success: false, message: 'no-token'}).promise();
            }
            return $.ajax({
                url: "{{ route('send-notification') }}",
                type: 'POST',
                data: {
                    '_token': '{{ csrf_token() }}',
                    'fcm': fcmToken,
                    'title': title,
                    'message': message,
                    'payload': JSON.stringify(payload || {})
                }
            });
        }

        /* ---- Region assignment control -------------------------------------
         * Used by settings screens where one record belongs to several regions
         * at once, such as a payment gateway offered in more than one country.
         * The regions live in a `regionIds` array on the record.
         *
         *     await loadRegionAssignment(settingsData);   // fill + preselect
         *     ...update({ 'regionIds': getRegionAssignment() });
         * ------------------------------------------------------------------ */
        /* The published regions this admin may use, sorted by name.
         *
         * Regions are a short list, so they are filtered and sorted here rather
         * than in the query. Combining where('publish') with orderBy('name')
         * would demand a composite index for a handful of documents. */
        /* ---- A number per region (client point 103, 5 Nov 2026) -----------
         * e.g. vehicle_type.pricePerMinute = { "<regionId>": 2 }. Renders one
         * box per region the admin may work in; reading back keeps the values
         * of regions the admin cannot see. A blank box removes that region
         * (= none, 0). regionNumbersRead returns null when a box is not a
         * number of 0 or more. */
        async function regionNumbersRender(containerId, values) {
            values = values && typeof values === 'object' ? values : {};
            var regions = await getPublishedRegions();
            var html = regions.map(function (region) {
                var value = values[region.id];
                return '<div class="form-group row width-50"><label class="col-4 control-label">' + $('<div>').text(region.name || region.id).html() + '</label>'
                    + '<div class="col-7"><input type="number" step="any" min="0" class="form-control region-number" data-region="' + region.id + '" value="'
                    + (value === null || value === undefined ? '' : value) + '"></div></div>';
            }).join('');
            $('#' + containerId).html(html);
        }

        function regionNumbersRead(containerId, previous) {
            var out = Object.assign({}, previous && typeof previous === 'object' ? previous : {});
            var bad = false;
            $('#' + containerId + ' .region-number').each(function () {
                var regionId = $(this).data('region');
                var raw = String($(this).val() || '').trim();
                if (raw === '') {
                    delete out[regionId];
                    return;
                }
                var n = Number(raw);
                if (!isFinite(n) || n < 0) {
                    bad = true;
                    return;
                }
                out[regionId] = n;
            });
            return bad ? null : out;
        }

        /* Point 103: one line explaining how traffic set an order's price,
         * from the order's own trafficPricing block (written by the website
         * and the apps, docs/APP-SPEC-TRAFFIC-PRICING.md section 5). The row
         * stays hidden for orders without it. Amounts use the page's
         * currentCurrency / currencyAtRight / decimal_degits; the page loads
         * them on its own, so this waits briefly for them. */
        function renderTrafficPricing(rowSelector, tp, attempt) {
            var $row = $(rowSelector);
            if (!tp || typeof tp !== 'object') {
                $row.hide();
                return;
            }
            attempt = attempt || 0;
            var symbol = (typeof currentCurrency !== 'undefined' && currentCurrency) ? currentCurrency : '';
            if (symbol === '' && attempt < 10) {
                setTimeout(function () { renderTrafficPricing(rowSelector, tp, attempt + 1); }, 300);
            }
            var digits = (typeof decimal_degits !== 'undefined' && decimal_degits) ? parseInt(decimal_degits, 10) : 0;
            var right = (typeof currencyAtRight !== 'undefined') && currencyAtRight;
            function num(v) {
                var n = parseFloat(v);
                return isNaN(n) ? null : n;
            }
            function short(v) {
                return String(Math.round(v * 100) / 100);
            }
            function money(v) {
                var text = v.toFixed(digits);
                return right ? text + symbol : symbol + text;
            }
            var parts = [];
            var km = num(tp.distanceKm), perKm = num(tp.perKm);
            if (km !== null) {
                parts.push("{{ trans('lang.traffic_detail_distance') }}".replace(':km', short(km)).replace(':rate', perKm !== null ? money(perKm) : '-'));
            }
            var perMinute = num(tp.perMinute), est = num(tp.estimatedMinutes), actual = num(tp.actualMinutes);
            if (perMinute !== null && perMinute > 0) {
                parts.push(est !== null
                    ? "{{ trans('lang.traffic_detail_time') }}".replace(':minutes', short(est)).replace(':rate', money(perMinute))
                    : "{{ trans('lang.traffic_detail_no_time') }}");
            }
            if (actual !== null) {
                parts.push("{{ trans('lang.traffic_detail_actual') }}".replace(':minutes', short(actual)));
            }
            var multiplier = num(tp.multiplier);
            if (multiplier !== null && multiplier > 1) {
                parts.push((tp.multiplierReason === 'busy_zone' ? "{{ trans('lang.traffic_detail_busy_zone') }}" : "{{ trans('lang.traffic_detail_busy_hour') }}")
                    .replace(':multiplier', short(multiplier)));
            }
            var cap = num(tp.capPercent);
            if (cap !== null) {
                parts.push("{{ trans('lang.traffic_detail_cap') }}".replace(':percent', short(cap)));
            }
            var estimate = num(tp.estimate), finalPrice = num(tp.final);
            if (estimate !== null) {
                parts.push("{{ trans('lang.traffic_detail_estimate') }}".replace(':amount', money(estimate)));
            }
            if (finalPrice !== null && finalPrice !== estimate) {
                parts.push("{{ trans('lang.traffic_detail_final') }}".replace(':amount', money(finalPrice)));
            }
            $row.find('.traffic-pricing-text').text(parts.join(' · '));
            $row.toggle(parts.length > 0);
        }

        async function getPublishedRegions(respectPermission) {
            var snapshots = await database.collection('regions').get();

            var regions = [];
            snapshots.docs.forEach(function (doc) {
                var region = doc.data();
                if (region.publish !== true) {
                    return;
                }
                if (respectPermission !== false && !isRegionAllowed(region.id)) {
                    return;
                }
                regions.push(region);
            });

            regions.sort(function (a, b) {
                return (a.name || '').localeCompare(b.name || '');
            });

            return regions;
        }

        async function loadRegionAssignment(data, selector) {
            var $select = $(selector || '#region_assignment');
            if (!$select.length) {
                return;
            }

            $select.empty();

            var regions = await getPublishedRegions();

            regions.forEach(function (region) {
                $select.append($('<option></option>').attr('value', region.id).text(region.name));
            });

            var assigned = (data && data.regionIds) ? data.regionIds : [];
            $select.val(assigned);

            /* Chosen hides the native select and draws its own box. Calling
             * .show() again on an already-initialised select would reveal the
             * original alongside it, which is what a second call used to do. */
            if ($select.data('chosen')) {
                $select.trigger('chosen:updated');
            } else {
                $select.show().chosen({
                    "placeholder_text": "{{ trans('lang.select_region') }}"
                });
                $select.trigger('chosen:updated');
            }
        }

        /* F113: a section's amounts per region (sections/{id}.regionAmounts {regionId: {platformFee, referralAmount,
         * adminCommission, productServiceCommission}}, each optional). Returns the section as it applies in that region
         * (a copy; the same keys): the region's platform fee and referral amount, and its admin / product commission when
         * the section's type is "fixed" (a percentage is the same in every currency). Missing = the section's own amount.
         * The same rule as App\Helpers\SectionRegion::forRegion() and the other panels / apps. */
        function spideliSectionForRegion(section, regionId) {
            var a = section && regionId && section.regionAmounts ? section.regionAmounts[regionId] : null;
            if (!a) {
                return section;
            }
            var amount = function (v) {
                if (v === null || v === undefined || v === '' || typeof v === 'boolean' || isNaN(parseFloat(v)) || !isFinite(v) || parseFloat(v) < 0) {
                    return null;
                }
                return parseFloat(v);
            };
            var like = function (old, v) { return typeof old === 'string' ? String(v) : v; };
            var out = Object.assign({}, section);
            var v;
            if ((v = amount(a.platformFee)) !== null && out.platformFee && typeof out.platformFee === 'object') {
                out.platformFee = Object.assign({}, out.platformFee, { fee: like(out.platformFee.fee, v) });
            }
            if ((v = amount(a.referralAmount)) !== null) {
                out.referralAmount = like(out.referralAmount === undefined ? '' : out.referralAmount, v);
            }
            if ((v = amount(a.adminCommission)) !== null && out.adminCommision && out.adminCommision.type === 'fixed') {
                out.adminCommision = Object.assign({}, out.adminCommision, { commission: like(out.adminCommision.commission, v) });
            }
            if ((v = amount(a.productServiceCommission)) !== null && out.productServiceCommission && out.productServiceCommission.type === 'fixed') {
                out.productServiceCommission = Object.assign({}, out.productServiceCommission, { commission: like(out.productServiceCommission.commission, v) });
            }
            return out;
        }

        function getRegionAssignment(selector) {
            var $select = $(selector || '#region_assignment');
            if (!$select.length) {
                return [];
            }
            return $select.val() || [];
        }

        /* A stand-in for
         *     regionCurrencyRef()
         * that resolves the region's currency instead of the globally active
         * one, falling back to the global currency when the region names none.
         *
         * It mimics the shape the screens already expect - .limit() chaining
         * and a .get() yielding { docs: [ { data() } ] } - so a display screen
         * only swaps the query expression and keeps its own logic untouched. */
        /* ---- Per-record currency -------------------------------------------
         * regionCurrencyRef() above answers "what currency is the admin
         * currently looking at", which is the top-bar region - and falls back to
         * the global currency under All Regions.
         *
         * A list that spans regions needs the currency of each *row's* owner
         * instead: a Cameroon store's prices read in FCFA whichever region the
         * admin has selected. These resolve that owner, and all of them go
         * through getCurrencyForRegion(), so the existing cache still applies.
         * ------------------------------------------------------------------ */
        var ownerRegionCache = {};

        /* A store names its region directly. */
        async function regionOfStore(vendorId) {
            if (!vendorId) {
                return null;
            }
            var key = 'store:' + vendorId;
            if (ownerRegionCache[key] !== undefined) {
                return ownerRegionCache[key];
            }

            var regionId = null;
            try {
                var snapshot = await database.collection('vendors').doc(vendorId).get();
                if (snapshot.exists) {
                    var vData = snapshot.data();
                    regionId = vData.regionId || null;
                    if (!regionId && vData.zoneId) {
                        var zoneSnap = await database.collection('zone').doc(vData.zoneId).get();
                        if (zoneSnap.exists) {
                            regionId = zoneSnap.data().regionId || null;
                        }
                    }
                }
            } catch (err) {
                console.error("Error resolving a store's region:", err);
            }

            ownerRegionCache[key] = regionId;
            return regionId;
        }

        /* Vendors, providers and drivers carry a single regionId. A customer can
         * have traded in several, so `regionIds` is an array - the first is used,
         * which is the one the backfill recorded first. */
        async function regionOfUser(userId) {
            if (!userId) {
                return null;
            }
            var key = 'user:' + userId;
            if (ownerRegionCache[key] !== undefined) {
                return ownerRegionCache[key];
            }

            var regionId = null;
            try {
                var snapshot = await database.collection('users').doc(userId).get();
                if (snapshot.exists) {
                    var data = snapshot.data();
                    regionId = data.regionId || null;
                    if (!regionId && Array.isArray(data.regionIds) && data.regionIds.length > 0) {
                        regionId = data.regionIds[0];
                    }
                }
            } catch (err) {
                console.error("Error resolving a user's region:", err);
            }

            ownerRegionCache[key] = regionId;
            return regionId;
        }

        /* The currency symbol and decimals for one store, ready to format with.
         * Falls back to the global currency, so a record with no region still
         * renders. */
        async function currencyOfStore(vendorId) {
            return await getCurrencyForRegion(await regionOfStore(vendorId));
        }

        async function currencyOfUser(userId) {
            return await getCurrencyForRegion(await regionOfUser(userId));
        }

        /* The currency an order should be read in.
         *
         * Its own regionId wins: an order is history, and it must keep reading
         * in the currency it was charged in even if its store later moves
         * region. This is what orders/edit and orders/print already do through
         * recordCurrencyRef(); the lists now agree with them.
         *
         * Orders written before regions existed carry no regionId, so those
         * fall back to the store's current region. */
        async function currencyOfOrder(order) {
            if (order && order.regionId) {
                return await getCurrencyForRegion(order.regionId);
            }

            return await currencyOfStore(order ? order.vendorID : null);
        }

        /* The currency a payment or transaction should be read in.
         *
         * Same rule as an order: money that has moved is history, so the
         * record's own regionId wins and the figure keeps reading in the
         * currency it was paid in. Records written before regions existed fall
         * back to the region of whoever they belong to - a store for a vendor
         * payout, a user for a driver payout or a wallet transaction. */
        async function currencyOfPayment(record, owner) {
            if (record && record.regionId) {
                return await getCurrencyForRegion(record.regionId);
            }

            if (owner && owner.vendorId) {
                return await currencyOfStore(owner.vendorId);
            }

            return await currencyOfUser(owner ? owner.userId : null);
        }

        /* Formats an amount in a given currency, honouring symbolAtRight and the
         * currency's own decimal places. */
        function formatInCurrency(amount, currency) {
            if (!currency) {
                return parseFloat(amount || 0).toFixed(2);
            }

            var decimals = (currency.decimal_degits !== undefined && currency.decimal_degits !== null)
                ? currency.decimal_degits : 2;
            var value = parseFloat(amount || 0).toFixed(decimals);

            return currency.symbolAtRight ? value + '' + currency.symbol : currency.symbol + '' + value;
        }

        function regionCurrencyRef() {
            return {
                limit: function () { return this; },
                orderBy: function () { return this; },
                get: async function () {
                    var currency = await getRegionCurrency();
                    if (!currency) {
                        return {docs: [], empty: true, size: 0};
                    }
                    return {
                        docs: [{
                            id: currency.id,
                            data: function () { return currency; }
                        }],
                        empty: false,
                        size: 1
                    };
                }
            };
        }

        /* Same query shape as regionCurrencyRef(), but pinned to the region a
         * record belongs to rather than the one the admin is viewing. */
        function recordCurrencyRef(regionId) {
            return {
                limit: function () { return this; },
                orderBy: function () { return this; },
                get: async function () {
                    var currency = await getCurrencyForRegion(regionId || getActiveRegionId());
                    if (!currency) {
                        return {docs: [], empty: true, size: 0};
                    }
                    return {
                        docs: [{
                            id: currency.id,
                            data: function () { return currency; }
                        }],
                        empty: false,
                        size: 1
                    };
                }
            };
        }

        function setActiveRegion(regionId) {
            regionId = regionId || '';
            if (regionId != '' && !isRegionAllowed(regionId)) {
                return false;
            }
            setCookie(REGION_COOKIE, regionId, 1);
            activeRegionId = regionId;
            activeRegionData = null;
            regionCurrencyCache = {};
            return true;
        }


        var sosInitialized = false; 
        database.collection('SOS').onSnapshot((snapshot) => {
            if (!sosInitialized) {               
                sosInitialized = true;
                return;
            }

            snapshot.docChanges().forEach((change) => {
                if (change.type === "added") {
                    var data = change.doc.data();
                    Swal.fire({
                        icon: 'warning',
                        title: 'SOS Alert!',
                        html: `New SOS initiated<br>`,
                        confirmButtonText: 'View Details',
                        confirmButtonColor: '#d33',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // F55: the admin lives under /admin: build the link from the route (it was '/sos/edit/' + id, a 404 on the website)
                            window.location.href = @json(route('sos.edit', ':id')).replace(':id', encodeURIComponent(change.doc.id));
                        }
                    });
                }
            });
        });
        
        var ref = database.collection('settings').doc("globalSettings");
        ref.get().then(async function (snapshots) {
            var globalSettings = snapshots.data();
            $("#app_name").html(globalSettings.applicationName);
            $("#logo_web").attr('src', globalSettings.appLogo);
            document.documentElement.style.setProperty('--admin-panel-color', globalSettings.admin_panel_color);
        });
        
        var placeholderImage = '';
        var placeholder = database.collection('settings').doc('placeHolderImage');
        placeholder.get().then(async function (snapshotsimage) {
            var placeholderImageData = snapshotsimage.data();
            placeholderImage = placeholderImageData.image;
        })
        
        /* Populate the header region switcher and react to changes. A bound
         * admin only ever sees the regions they are assigned to; their "All
         * Regions" entry is all of those together (point 95). */
        async function loadRegionSwitcher() {
            var $dropdown = $('#region_dropdown');
            if (!$dropdown.length) {
                return;
            }
            var regions = await getPublishedRegions();
            regions.forEach(function (region) {
                $dropdown.append($('<option></option>').attr('value', region.id).text(region.name));
            });
            $dropdown.val(getActiveRegionId());
        }

        $(document).on('change', '#region_dropdown', function () {
            if (setActiveRegion($(this).val())) {
                window.location.reload();
            } else {
                $(this).val(getActiveRegionId());
            }
        });

        $(document).ready(async function () {
            loadRegionSwitcher();
            getServiceSections();
            $(document).on('click', '.service-list-box', function() {
                let sectionUrl = $(this).data('section-url');
                let sectionId = $(this).data('section-id');
                let sectionType = $(this).data('section-type');
                if (sectionType === 'finance-service') {   // F88: Finance mode; the section chosen before stays for the other pages
                    setCookie('finance_mode', '1', 1);
                } else if(sectionId && sectionType){
                    setCookie('finance_mode', '', 1);
                    setCookie('section_id', sectionId, 1);
                    setCookie('service_type', sectionType, 1);
                }
                window.location.href = sectionUrl;
                /*window.location.reload();*/
            });
        });
        
        var langcount = 0;
        var languages_list = database.collection('settings').doc('languages');
        languages_list.get().then(async function (snapshotslang) {
            snapshotslang = snapshotslang.data();
            if (snapshotslang != undefined) {
                snapshotslang = snapshotslang.list;
                languages_list_main = snapshotslang;
                snapshotslang.forEach((data) => {
                    if (data.isActive == true) {
                        langcount++;
                        $('#language_dropdown').append($("<option></option>").attr("value", data.slug).text(data.title));
                    }
                });
                if (langcount > 1) {
                    $("#language_dropdown_box").css('visibility', 'visible');
                }
                <?php if (session()->get('locale')) { ?>
                    $("#language_dropdown").val("<?php    echo session()->get('locale'); ?>");
                <?php } ?>
            }
        });

        var url = "{{ route('changeLang') }}";
        $(".changeLang").change(function () {
            var slug = $(this).val();
            languages_list_main.forEach((data) => {
                if (slug == data.slug) {
                    if (data.is_rtl == undefined) {
                        setCookie('is_rtl', 'false', 365);
                    } else {
                        setCookie('is_rtl', data.is_rtl.toString(), 365);
                    }
                    window.location.href = url + "?lang=" + slug;
                }
            });
        });

        var version = database.collection('settings').doc("Version");
        version.get().then(async function (snapshots) {
            var version_data = snapshots.data();
            if (version_data == undefined) {
                database.collection('settings').doc('Version').set({});
            }
            try {
                $('.web_version').html("V:" + version_data.web_version);
            } catch (error) {
            }
        });
        
        function b64EncodeUnicode(str) {
            if (!str) return '';
            try {
                return btoa(encodeURIComponent(str).replace(/%([0-9A-F]{2})/g, function (match, p1) {
                    return String.fromCharCode('0x' + p1);
                }));
            } catch (e) {
                try {
                    return btoa(unescape(encodeURIComponent(str)));
                } catch (err) {
                    return btoa(str);
                }
            }
        }

        async function sendEmail(url, subject, message, recipients) {
            var checkFlag = false;
            try {
                await $.ajax({
                    type: 'POST',
                    data: {
                        subject: subject,
                        message: b64EncodeUnicode(message),
                        recipients: recipients
                    },
                    url: url,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (data) {
                        checkFlag = true;
                    },
                    error: function (xhr, status, error) {
                        checkFlag = true;
                    }
                });
            } catch (e) {
                console.error('Error in sendEmail:', e);
                checkFlag = true;
            }
            return checkFlag;
        }

        database.collection('settings').doc('DriverNearBy').get().then(async function (snapshots) {
            var data = snapshots.data();
            if (data && data.selectedMapType && data.selectedMapType == "osm") {
                mapType = "OFFLINE"
            }
        });
        
        /* F88: the Spideli Finance tile is shown to admins with a Finance permission. */
        var SPIDELI_FINANCE_TILE = {!! json_encode(Auth::check() && App\Models\Permission::where('role_id', Auth::user()->role_id)->where('permission', 'like', 'finance-%')->exists()) !!};
        async function getServiceSections() {
            let ref = database.collection('sections').where('isActive', '==', true).orderBy('order');
            const sectionsSnapshot = await ref.get();
            const sectionsContainer = document.getElementById('sections_header');
            sectionsContainer.innerHTML = await buildServiceSectionsHTML(sectionsSnapshot);
        }
        
        async function buildServiceSectionsHTML(snapshot) {
            let html = '';
            var addSectionRoute = "{{ route('section.create') }}";
            var idSecActive = getCookie('section_id') || '';
            var typeSecActive = getCookie('service_type') || '';
            var financeActive = getCookie('finance_mode') === '1';   // F88
            snapshot.docs.forEach(doc => {
                var data = doc.data();
                /* A service not offered in the region being worked in is not
                 * shown. An empty regionIds means offered everywhere, so
                 * sections created before regions existed still appear. */
                if (!isInAnyActiveRegion(data) && (data.regionIds || []).length > 0) {
                    return;
                }
                var sectionName = data.name || 'Unnamed Section';
                var sectionDescription = data.description || '';
                var sectionImage = data.sectionImage || placeholderImage;
                var sectionId = doc.id;
                var sectionRoute = `{{ route('dashboard') }}/${sectionId}/${data.serviceTypeFlag}`;
                var isSelected = !financeActive && (sectionId === idSecActive && (data.serviceTypeFlag || '') === typeSecActive);
                var selectedClass = isSelected ? 'selected-section' : '';
                if (isSelected) {
                    $('#activeSectionLogo').attr('src', sectionImage || placeholderImage);
                    $('#activeSectionName').text(sectionName);
                }
                html += `
                <div class="col-md-4">
                    <div class="service-list-box ${selectedClass}" data-section-url="${sectionRoute}" data-section-id="${data.id}" data-section-type="${data.serviceTypeFlag}">
                        <img src="${sectionImage}" onerror="this.onerror=null;this.src='${placeholderImage}'">
                        <h3>${sectionName}</h3>
                        <p>${sectionDescription}</p>
                    </div>
                </div>
                `;
            });
            /* F88: Spideli Finance, for the admins who have a Finance permission */
            if (SPIDELI_FINANCE_TILE) {
                if (financeActive) {
                    $('#activeSectionName').text({!! json_encode(__('Spideli Finance')) !!});
                }
                html += `
                <div class="col-md-4">
                    <div class="service-list-box ${financeActive ? 'selected-section' : ''}" id="finance-section-tile" data-section-url="{{ route('finance.dashboard') }}" data-section-id="finance" data-section-type="finance-service">
                        <div style="height:60px;display:flex;align-items:center;justify-content:center"><i class="mdi mdi-bank" style="font-size:44px;color:#3d5afe"></i></div>
                        <h3>{{ __('Spideli Finance') }}</h3>
                        <p>{{ __('Wallets, tontines, loans, savings, investments and insurance') }}</p>
                    </div>
                </div>
                `;
            }
            html += `
                <div class="col-md-12">
                    <div class="service-list-box" data-section-url="${addSectionRoute}" data-section-id="" data-section-type="">
                        <img src="{{ asset('images/add_more.png') }}">
                        <h3>{{trans('lang.add_more')}}</h3>
                        <p>{{trans('lang.expand_by_adding_new_modules_as_your_business_grows')}}</p>
                    </div>
                </div>
                `;
            html = `<div class="dropdown-service-list"><div class="row">${html}</div></div>`;
            return html;
        }

        async function loadGoogleMapsScript() {
            var googleMapKeySnapshotsHeader = await database.collection('settings').doc("googleMapKey").get();
            var placeholderImageHeaderData = googleMapKeySnapshotsHeader.data();
            googleMapKey = placeholderImageHeaderData.key;
            const script = document.createElement('script');
            if (mapType == "OFFLINE") {
                script.src = "https://unpkg.com/leaflet@1.7.1/dist/leaflet.js";
                script.src = "https://unpkg.com/leaflet-draw/dist/leaflet.draw.js";
                script.src = "https://cdnjs.cloudflare.com/ajax/libs/leaflet-editable/0.7.3/leaflet.editable.min.js";
                script.src = "https://unpkg.com/leaflet-draw@0.4.14/dist/leaflet.draw-src.js";
                script.src = "https://unpkg.com/leaflet-ajax/dist/leaflet.ajax.min.js";
                script.src = "https://unpkg.com/leaflet-geojson-layer/src/leaflet.geojson.js";
                script.src = "https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.js";
            } else {
                // script.src = "https://maps.googleapis.com/maps/api/js?key=" + googleMapKey + "&libraries=places,drawing";
                script.src = "https://maps.googleapis.com/maps/api/js?key=" + googleMapKey + "&libraries=places,drawing&v=quarterly";
                script.async = true;
                script.defer = true;
            }
            script.onload = function () {
                navigator.geolocation.getCurrentPosition(GeolocationSuccessCallback, GeolocationErrorCallback);
                if (typeof window['InitializeGodsEyeMap'] === 'function') {
                    InitializeGodsEyeMap();
                }

                if (typeof window['initMap'] === 'function') {
                    window['initMap']();
                }
            };
            document.head.appendChild(script);
        }

        const GeolocationSuccessCallback = (position) => {
            if (position.coords != undefined) {
                default_latitude = position.coords.latitude
                default_longitude = position.coords.longitude
                setCookie('default_latitude', default_latitude, 365);
                setCookie('default_longitude', default_longitude, 365);
            }
        };
        const GeolocationErrorCallback = (error) => {
            console.log('Error: You denied for your default Geolocation', error.message);
            setCookie('default_latitude', '23.022505', 365);
            setCookie('default_longitude', '72.571365', 365);
        };

        loadGoogleMapsScript();
        
        database.collection('settings').doc("notification_setting").get().then(async function (snapshots) {
            var data = snapshots.data();
            serviceJson = data.serviceJson;
            if (serviceJson != '' && serviceJson != null) {
                $.ajax({
                    type: 'POST',
                    data: {
                        serviceJson: btoa(serviceJson),
                    },
                    url: "{{ route('store-firebase-service') }}",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (data) {
                        checkFlag = true;
                    }
                });
            }
        });

        //On delete item delete image also from bucket general code
        /* F30: an account, a store or a section is deleted only when nothing is unfinished (App\Finance\AccountDeletion).
         * Rejects when it may not be deleted, so the screen's own deletion stops; the reasons are shown once. */
        var spideliDeleteChecks = {};
        function spideliDeleteCheck(collection, id) {
            var key = collection + '/' + id;
            if (!spideliDeleteChecks[key]) {
                spideliDeleteChecks[key] = new Promise(function (resolve, reject) {
                    var refuse = function (name, reasons) {
                        jQuery("#data-table_processing").hide();
                        setTimeout(function () { delete spideliDeleteChecks[key]; }, 1500);
                        alert({!! json_encode(__('This account cannot be deleted yet:')) !!} + ' ' + (name || id) + '\n\n- ' + reasons.join('\n- '));
                        reject(new Error('F30: not deleted'));
                    };
                    jQuery.ajax({
                        url: "{{ route('firebase-auth.check') }}",
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': "{{ csrf_token() }}" },
                        data: { collection: collection, id: id },
                        success: function (r) { if (r && r.ok === true) { resolve(true); } else { refuse(r && r.name, (r && r.blockers) || []); } },
                        error: function (xhr) {
                            var r = xhr.responseJSON || {};
                            refuse(r.name, r.blockers || [{!! json_encode(__('It could not be checked. Nothing was deleted. Please try again.')) !!}]);
                        }
                    });
                });
            }
            return spideliDeleteChecks[key];
        }
        //On delete item delete image also from bucket general code
        const deleteDocumentWithImage = async (collection, id, singleImageField, arrayImageField, profileImageField, carProofPictureURL, driverProofPictureURL) => {
            if (['users', 'providers_workers', 'vendors', 'sections'].indexOf(collection) >= 0) {
                await spideliDeleteCheck(collection, id);
            }
            // Reference to the Firestore document
            const docRef = database.collection(collection).doc(id);
            try {
                const doc = await docRef.get();
                if (!doc.exists) {
                    console.log("No document found for deletion");
                    return;
                }
                const data = doc.data();
                // Handle single image deletion
                // Deleting single image field
                if (singleImageField) {
                    if (Array.isArray(singleImageField)) {
                        for (const field of singleImageField) {
                            const imageUrl = data[field];
                            if (imageUrl) await deleteImageFromBucket(imageUrl);
                        }
                    } else {
                        const imageUrl = data[singleImageField];
                        if (imageUrl) await deleteImageFromBucket(imageUrl);
                    }
                }
                // Deleting array image field
                if (arrayImageField) {
                    if (Array.isArray(arrayImageField)) {
                        for (const field of arrayImageField) {
                            const arrayImages = data[field];
                            if (arrayImages && Array.isArray(arrayImages)) {
                                for (const imageUrl of arrayImages) {
                                    if (imageUrl) await deleteImageFromBucket(imageUrl);
                                }
                            }
                        }
                    } else {
                        const arrayImages = data[arrayImageField];
                        if (arrayImages && Array.isArray(arrayImages)) {
                            for (const imageUrl of arrayImages) {
                                if (imageUrl) await deleteImageFromBucket(imageUrl);
                            }
                        }
                    }
                }
                // Handle variant images deletion
                const item_attribute = data.item_attribute || {};  // Access item_attribute
                const variants = item_attribute.variants || [];    // Access variants array inside item_attribute
                if (variants.length > 0) {
                    for (let i = 0; i < variants.length; i++) {
                        const variantImageUrl = variants[i].variant_image;
                        if (variantImageUrl) {
                            await deleteImageFromBucket(variantImageUrl);
                        }
                    }
                }
                // Handle profile_file_name image deletion
                const profile_file_name = data[profileImageField] || '';  // profile image field
                if (profile_file_name) {
                    await deleteImageFromBucket(profile_file_name);
                }
                // Handle carproof_file_name image deletion
                const carproof_file_name = data[carProofPictureURL] || '';  // carproof image field
                if (carproof_file_name) {
                    await deleteImageFromBucket(carproof_file_name);
                }
                // Handle driverproof_file_name image deletion
                const driverproof_file_name = data[driverProofPictureURL] || '';  // driverproof image field
                if (driverproof_file_name) {
                    await deleteImageFromBucket(driverproof_file_name);
                }
                // Optionally delete the Firestore document after image deletion
                await docRef.delete();
                console.log("Document and images deleted successfully.");
            } catch (error) {
                console.error("Error deleting document and images:", error);
            }
        };

        const deleteImageFromBucket = async (imageUrl) => {
            try {
                const storageRef = firebase.storage().ref();
                // Check if the imageUrl is a full URL or just a child path
                let oldImageUrlRef;
                if (imageUrl.includes('https://')) {
                    // Full URL
                    oldImageUrlRef = storageRef.storage.refFromURL(imageUrl);
                } else {
                    // Child path, use ref instead of refFromURL
                    oldImageUrlRef = storageRef.storage.ref(imageUrl);
                }
                var envBucket = "<?php echo env('FIREBASE_STORAGE_BUCKET'); ?>";
                var imageBucket = oldImageUrlRef.bucket;
                // Check if the bucket name matches
                if (imageBucket === envBucket) {
                    // Delete the image
                    await oldImageUrlRef.delete();
                    console.log("Image deleted successfully.");
                }
            } catch (error) {
            }
        };

        function exportData(dt, format, config) {
            const {
                columns,
                fileName = 'Export',
            } = config;
            const filteredRecords = dt.ajax.json().filteredData;
            const fieldTypes = {};
            const dataMapper = (record) => {
                return columns.map((col) => {
                    const value = record[col.key];
                    if (!fieldTypes[col.key]) {
                        if (value === true || value === false) {
                            fieldTypes[col.key] = 'boolean';
                        } else if (value && typeof value === 'object' && value.seconds) {
                            fieldTypes[col.key] = 'date';
                        } else if (typeof value === 'number') {
                            fieldTypes[col.key] = 'number';
                        } else if (typeof value === 'string') {
                            fieldTypes[col.key] = 'string';
                        } else {
                            fieldTypes[col.key] = 'string';
                        }
                    }
                    switch (fieldTypes[col.key]) {
                        case 'boolean':
                            return value ? 'Yes' : 'No';
                       /*  case 'date':
                            return value ? new Date(value.seconds * 1000).toLocaleString() : '-'; */
                        case 'date':
                            return value?.toDate ? value.toDate().toLocaleString() :
                                (value.seconds ? new Date(value.seconds * 1000).toLocaleString() : '-');
                        case 'number':
                            return typeof value === 'number' ? value : 0;
                        case 'string':
                        default:
                            return value || '-';
                    }
                });
            };
            const tableData = filteredRecords.map(dataMapper);
            const data = [columns.map(col => col.header), ...tableData];
            const columnWidths = columns.map((_, colIndex) =>
                Math.max(...data.map(row => row[colIndex]?.toString().length || 0))
            );
            if (format === 'csv') {
                const csv = data.map(row => row.map(cell => {
                    if (typeof cell === 'string' && (cell.includes(',') || cell.includes('\n') || cell.includes('"'))) {
                        return `"${cell.replace(/"/g, '""')}"`;
                    }
                    return cell;
                }).join(',')).join('\n');
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                saveAs(blob, `${fileName}.csv`);
            } else if (format === 'excel') {
                const ws = XLSX.utils.aoa_to_sheet(data, { cellDates: true });
                ws['!cols'] = columnWidths.map(width => ({ wch: Math.min(width + 5, 30) }));
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Data');
                XLSX.writeFile(wb, `${fileName}.xlsx`);
            } else if (format === 'pdf') {
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF('l', 'mm', 'a4');
                doc.setFontSize(12);
                doc.text(fileName, 14, 16);
                doc.autoTable({
                    head: [columns.map(col => col.header)],
                    body: tableData,
                    startY: 20,
                    theme: 'striped',
                    styles: {
                        cellPadding: 1,
                        fontSize: 8,
                        overflow: 'linebreak',
                    },
                    columnStyles: {
                        0: { cellWidth: 'auto' },
                    },
                    margin: { top: 30, bottom: 30 },
                    pageBreak: 'auto',
                });
                doc.save(`${fileName}.pdf`);
            } else {
                console.error('Unsupported format');
            }
        }

        function showError(msg) {
            $(".error_top").show();
            $(".error_top").html("");
            $(".error_top").append(`<p>${msg}</p>`);
            window.scrollTo(0, 0);
            return false;
        }

        function encodeGeohash(latitude, longitude, precision = 10) {

            const BASE32 = "0123456789bcdefghjkmnpqrstuvwxyz";
            let idx = 0;
            let bit = 0;
            let even = true;
            let geohash = "";

            let latMin = -90, latMax = 90;
            let lonMin = -180, lonMax = 180;

            while (geohash.length < precision) {
                if (even) {
                    let mid = (lonMin + lonMax) / 2;
                    if (longitude > mid) {
                        idx = idx * 2 + 1;
                        lonMin = mid;
                    } else {
                        idx = idx * 2;
                        lonMax = mid;
                    }
                } else {
                    let mid = (latMin + latMax) / 2;
                    if (latitude > mid) {
                        idx = idx * 2 + 1;
                        latMin = mid;
                    } else {
                        idx = idx * 2;
                        latMax = mid;
                    }
                }
                even = !even;

                if (++bit == 5) {
                    geohash += BASE32.charAt(idx);
                    bit = 0;
                    idx = 0;
                }
            }

            return geohash;
        }

        function showProcessing() {
            Swal.fire({
                title: window.translations.showProcessingTitle,
                text: window.translations.showProcessingText,
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }

        function showSuccessMessage(message) {
            Swal.fire({
                icon: 'success',
                title: window.translations.successMessageTitle,
                text: message,
                showConfirmButton: false,
                timer: 2000,
            });
        }

        function showErrorMessage(message) {
            Swal.fire({
                icon: 'error',
                title: window.translations.errorMessageTitle,
                text: message,
                showConfirmButton: true
            });
        }

        window.translations = {
            showProcessingTitle:"{{trans('lang.please_wait')}}",
            showProcessingText:"{{trans('lang.processing_your_request')}}",
            errorMessageTitle:"{{trans('lang.error')}}",
            warningMessageTitle:"{{trans('lang.warning')}}",
            successMessageTitle:"{{trans('lang.success')}}",
        };

        async function getUserZoneId(address_lng,address_lat){
            var zone_id = null;
            var zone_list = [];
            var snapshots = await database.collection('zone').where("publish","==",true).get();
            if(snapshots.docs.length > 0){
                snapshots.docs.forEach((snapshot) => {
                    var zone_data = snapshot.data();
                    zone_list.push(zone_data);
                });   
            }
            if(zone_list.length > 0){
                for (i = 0; i < zone_list.length; i++) {
                    var zone = zone_list[i];
                    var vertices_x = [];
                    var vertices_y = [];
                    for (j = 0; j < zone.area.length; j++) {
                        var geopoint = zone.area[j];
                        vertices_x.push(geopoint.longitude);
                        vertices_y.push(geopoint.latitude);
                    }
                    var points_polygon = (vertices_x.length)-1; 
                    if(is_in_polygon(points_polygon, vertices_x, vertices_y, address_lng, address_lat)){
                        zone_id = zone.id;
                        break; 
                    }
                }
            }
            return zone_id;
        }

        function is_in_polygon($points_polygon, $vertices_x, $vertices_y, $longitude_x, $latitude_y){
            $i = $j = $c = $point = 0;
            for ($i = 0, $j = $points_polygon ; $i < $points_polygon; $j = $i++) {
                $point = $i;
                if( $point === $points_polygon )
                    $point = 0;
                if ( (($vertices_y[$point]  >  $latitude_y !== ($vertices_y[$j] > $latitude_y)) && ($longitude_x < ($vertices_x[$j] - $vertices_x[$point]) * ($latitude_y - $vertices_y[$point]) / ($vertices_y[$j] - $vertices_y[$point]) + $vertices_x[$point]) ) )
                    $c = !$c;
            }
            return $c;
        }

        const distanceRadius = (lat1, lon1, lat2, lon2) => {
            if ((lat1 === lat2) && (lon1 === lon2)) {
                return 0;
            }
            else {
                var radlat1 = Math.PI * lat1/180;
                var radlat2 = Math.PI * lat2/180;
                var theta = lon1-lon2;
                var radtheta = Math.PI * theta/180;
                var dist = Math.sin(radlat1) * Math.sin(radlat2) + Math.cos(radlat1) * Math.cos(radlat2) * Math.cos(radtheta);
                if (dist > 1) {
                    dist = 1;
                }
                dist = Math.acos(dist);
                dist = dist * 180/Math.PI;
                dist = dist * 60 * 1.1515;
                dist = dist * 1.60934; // Convert to kilometers
                
                return dist;
            }
        }

        function formatCurrency(amount, currency = {}) {
            const symbol = currency.symbol || '';
            const decimals = currency.decimal_degits ?? 2;
            const symbolAtRight = Boolean(currency.symbolAtRight);
            const formatted = parseFloat(amount).toFixed(decimals);
            return symbolAtRight
                ? formatted + ' ' + symbol
                : symbol + formatted;
        }
        
        async function getCountryFromLatLng(lat, lng) {
            const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`;
            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json'
                }
            });
            const data = await response.json();
            return data?.address?.country || '';
        }

        async function sendNotification(fcmToken = '', title, body, payload = null) {            
            var checkFlag = false;
            var sendNotificationUrl = "{{ route('send-notification') }}";
            if (fcmToken !== '') {
                await $.ajax({
                    type: 'POST',
                    url: sendNotificationUrl,
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        'fcm': fcmToken,
                        'title': title,
                        'message': body,
                        'payload': JSON.stringify(payload)
                    },
                    success: function (data) {
                        checkFlag = true;
                    },
                    error: function (error) {
                        checkFlag = true;
                    }
                });
            } else {
                checkFlag = true;
            }

            return checkFlag;
        }

        /* ---- The vendor balance ----
         *
         * A store earns and spends its own money, so the balance lives on the
         * `vendors` document. The account copy on `users` is kept moving with it
         * because the customer app still credits and reads that one, and the app
         * is outside both repos.
         *
         * Both sides move by the same delta. The account total is deliberately
         * NOT recomputed as the sum of its stores: store balances start at zero,
         * so a sum would wipe out everything a vendor earned before their stores
         * had balances of their own.
         *
         * This is the same helper as in the store panel's layout - keep the two
         * in step. */
        function toAmount(value) {
            const amount = parseFloat(value);

            return isNaN(amount) ? 0 : amount;
        }

        async function storeWalletAmount(storeId) {
            if (!storeId) {
                return 0;
            }

            const snapshot = await firebase.firestore().collection('vendors').doc(storeId).get();

            return snapshot.exists ? toAmount(snapshot.data().wallet_amount) : 0;
        }

        /* The groups a service can appear under on the customer home screen.
         * Managed in Settings > Service Groups, so the list is read from
         * Firestore rather than fixed in the form.
         *
         * A group's `id` is what a section stores. It never changes, so
         * renaming a group cannot detach the services in it. */
        async function loadServiceGroups(selected) {
            var $select = $('#service_group');

            if (!$select.length) {
                return;
            }

            var snapshots = await firebase.firestore().collection('service_groups').get();
            var groups = snapshots.docs.map(function (doc) {
                return doc.data();
            }).filter(function (group) {
                return group.publish !== false;
            });

            /* Sorted here rather than with orderBy: Firestore drops documents
             * that lack the field being ordered by. */
            groups.sort(function (a, b) {
                return (parseInt(a.order) || 0) - (parseInt(b.order) || 0);
            });

            groups.forEach(function (group) {
                $select.append($('<option></option>').attr('value', group.id).text(group.name));
            });

            /* A section may hold a group that was later unpublished or
             * deleted. Kept as an option so saving the section does not
             * silently clear it. */
            if (selected && !$select.find('option[value="' + selected + '"]').length) {
                $select.append($('<option></option>').attr('value', selected).text(selected));
            }

            $select.val(selected || '');
            $select.select2({
                width: '100%',
                placeholder: "{{ trans('lang.service_group_none') }}"
            });
        }

        /* Group id -> name, for screens that only display it. */
        async function serviceGroupNames() {
            var names = {};
            var snapshots = await firebase.firestore().collection('service_groups').get();

            snapshots.docs.forEach(function (doc) {
                var group = doc.data();
                names[group.id] = group.name;
            });

            return names;
        }

        /* A delivery zone may serve several regions at once - one "Worldwide"
         * zone can be offered by Cameroon and France together.
         *
         * `regionIds` is the truth. `regionId` is the old single-value field,
         * still written for anything not yet updated (the apps, the store
         * panel), and read here so zones saved before the change keep working
         * until they are next saved. */
        function zoneRegionIds(zone) {
            if (!zone) {
                return [];
            }
            if (Array.isArray(zone.regionIds)) {
                return zone.regionIds;
            }
            return zone.regionId ? [zone.regionId] : [];
        }

        /* Records carry ONE region, so a zone serving several cannot decide it
         * on its own. The region being worked in settles it when the zone
         * serves it; a zone serving exactly one region still decides by itself;
         * anything else is genuinely ambiguous and returns ''. */
        function regionForZone(zone) {
            var regionIds = zoneRegionIds(zone);
            var active = getActiveRegionId();

            if (active && regionIds.indexOf(active) !== -1) {
                return active;
            }
            if (regionIds.length === 1) {
                return regionIds[0];
            }
            return active || '';
        }

        /* A payout row names one party and carries no region of its own: a
         * vendor payout names a store, a provider payout names a provider, a
         * driver payout names a driver. The party already carries `regionId`,
         * so the region is resolved here rather than stamped onto every payout
         * - which would need a backfill AND a change in both panels that write
         * payouts.
         *
         * Both collections are keyed by document id, but their documents also
         * carry an `id` field, and the payout rows use that. Both are mapped so
         * either spelling resolves.
         *
         * Cached for the life of the page: these lists are fetched whole and
         * paged in the browser, so this runs once per screen. */
        var PARTY_REGIONS = null;

        async function partyRegionMap() {
            if (PARTY_REGIONS) {
                return PARTY_REGIONS;
            }

            var db = firebase.firestore();
            var map = {};

            function remember(doc) {
                var data = doc.data();

                if (!data.regionId) {
                    return;
                }

                map[doc.id] = data.regionId;

                if (data.id) {
                    map[data.id] = data.regionId;
                }
            }

            var stores = await db.collection('vendors').get();
            stores.docs.forEach(remember);

            var people = await db.collection('users').get();
            people.docs.forEach(remember);

            PARTY_REGIONS = map;

            return map;
        }

        /* True when a payout belongs in the region being worked in. `partyId`
         * is the row's vendorID or driverID.
         *
         * A payout whose party has no region yet is hidden while a region is
         * selected, exactly as an unplaced order is - not silently shown. */
        function payoutInActiveRegion(map, partyId) {
            var active = getActiveRegionId();

            if (!active) {
                return true;
            }

            return !!partyId && map[partyId] === active;
        }

        /* A store's owner is named on the store document, in `author`.
         *
         * Finding them with `users where vendorID == <storeId>` asks a different
         * question - "whose SELECTED store is this?" - which was right only while
         * a vendor could hold one store. On a vendor with several it returns
         * whoever happens to have that store open, or nobody at all.
         *
         * Returns the owner's user data, or null when the store or the owner
         * cannot be found. Callers must handle null: the old queries failed
         * silently, and this one must not. */
        async function storeOwnerData(storeId) {
            if (!storeId) {
                return null;
            }

            const db = firebase.firestore();
            const storeSnapshot = await db.collection('vendors').doc(storeId).get();
            const ownerId = storeSnapshot.exists ? (storeSnapshot.data().author || '') : '';

            if (!ownerId) {
                return null;
            }

            const ownerSnapshot = await db.collection('users').doc(ownerId).get();

            return ownerSnapshot.exists ? ownerSnapshot.data() : null;
        }

        /* ---- Putting an id into a route URL --------------------------------
         *
         * Every row link in this panel was built like this:
         *
         *     var url = "{{ route('parcel_orders.driver', 'id') }}";
         *     url = spideliRouteWithId(url, driverId);
         *
         * route() returns an ABSOLUTE url, and `.replace` changes the FIRST
         * match. On spideli.com the first "id" is inside the DOMAIN -
         * sp-id-eli.com - so the driver id was substituted into the host:
         *
         *     https://sp76bdmwmt2gugelpful5ybeblstj3eli.com/admin/parcel_orders/id
         *
         * which is the broken link the client reported on 1 October, and it
         * explains why nobody saw it in development: 192.168.1.9 and localhost
         * contain no "id".
         *
         * This replaces the id only where it is a WHOLE path segment or a
         * whole query value - after "/", "?", "=" or "&" and at the end of
         * that part - so the host can never match.
         *
         * Both shapes in this panel are covered:
         *     /admin/parcel_orders/id      ->  /admin/parcel_orders/<id>
         *     /orders?id                   ->  /orders?driverId=<id>
         *     /items?brandID=id            ->  /items?brandID=<id>
         *
         * (The last is safe for a second reason - "brandID" is uppercase - but
         * it was still broken by the host.)
         *
         * Replaces the first match only, exactly as before.
         * -------------------------------------------------------------------- */
        function spideliRouteWithId(template, value) {
            if (typeof template !== 'string') {
                return template;
            }

            /* A function replacement, so a value containing $ is inserted
             * literally rather than read as a backreference. */
            return template.replace(/([/?=&])id(?=$|[/?#&])/, function (match, delimiter) {
                return delimiter + value;
            });
        }


        /* ---- Add-ons at their own quantity (client point 68) -------------
         *
         * Every add-on on an order line has its own quantity, independent of
         * the product's: 2 Organic Eggs, 3 Cold Pack, 1 Insulated Bag.
         *   line total = unit x quantity + sum(addon.price x addon.quantity)
         * Contract: ADDON-QUANTITY-SPEC.md (30 Oct 2026), section 3. These
         * are byte-identical in the website footer and the admin and store
         * layouts, so a basket totals the same wherever it is opened.
         *
         * A line WITHOUT `addons` is a legacy line: its add-ons are the names
         * in `extras`, charged `extras_price` once per product unit. A line
         * WITH it still carries extras / extras_price (= add-ons total /
         * quantity) for readers that predate it - never compute from those.
         * ------------------------------------------------------------------ */
        function lineAddonsTotal(line) {
            if (line && Array.isArray(line.addons)) {
                return line.addons.reduce(function (sum, a) {
                    return sum + (parseFloat(a && a.price) || 0) * (parseInt(a && a.quantity, 10) || 0);
                }, 0);
            }
            return (parseFloat(line && line.extras_price) || 0) * (parseInt(line && line.quantity, 10) || 0); // legacy
        }

        /* The add-ons to list on a line. A legacy line charged each once per
         * product unit, so each shows at the product's quantity and only the
         * group total is priced. */
        function lineAddonRows(line) {
            if (line && Array.isArray(line.addons)) {
                return line.addons
                    .filter(function (a) { return a && String(a.name || '').trim() !== '' && (parseInt(a.quantity, 10) || 0) > 0; })
                    .map(function (a) { return { name: String(a.name).trim(), quantity: parseInt(a.quantity, 10), unit: parseFloat(a.price) || 0, priced: true }; });
            }
            var extras = line && line.extras;
            if (typeof extras === 'string') {
                extras = extras.split(',');
            }
            return (Array.isArray(extras) ? extras : [])
                .map(function (n) { return String(n).replace(/"/g, '').trim(); })
                .filter(function (n) { return n !== ''; })
                .map(function (n) { return { name: n, quantity: parseInt(line.quantity, 10) || 0, unit: null, priced: false }; });
        }

        function lineTotal(line) {
            var unit = (parseFloat(line.discountPrice) || 0) > 0 ? parseFloat(line.discountPrice) : (parseFloat(line.price) || 0);
            return unit * (parseInt(line.quantity, 10) || 0) + lineAddonsTotal(line);
        }

        /* For a screen that CREATES an order line (website checkout, POS). */
        function writeAddons(line, addons) {
            var kept = (addons || []).filter(function (a) { return a && String(a.name || '').trim() !== '' && (parseInt(a.quantity, 10) || 0) > 0; });
            var total = kept.reduce(function (s, a) { return s + (parseFloat(a.price) || 0) * parseInt(a.quantity, 10); }, 0);
            var quantity = parseInt(line.quantity, 10) || 0;
            line.addons = kept.map(function (a) { return { name: String(a.name).trim(), price: String(a.price), quantity: parseInt(a.quantity, 10) }; });
            line.extras = line.addons.map(function (a) { return a.name; });
            line.extras_price = quantity > 0 ? String(total / quantity) : "0";
            return line;
        }

        function lineAddonEscape(text) {
            return String(text).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }

        /* The add-on block under a product: each add-on with its own quantity
         * first (x3), its name, quantity x unit and subtotal, then the total.
         * `money` formats an amount in the order's currency. '' when none. */
        function lineAddonsHtml(line, money, title) {
            var rows = lineAddonRows(line);
            if (!rows.length) {
                return '';
            }
            var html = '<div class="line-addons">';
            html += '<div class="line-addons-head"><span>' + lineAddonEscape(title || 'Addons') + '</span><span>' + money(lineAddonsTotal(line)) + '</span></div>';
            rows.forEach(function (r) {
                html += '<div class="line-addon"><span class="line-addon-qty">&times;' + r.quantity + '</span>';
                html += '<span class="line-addon-name">' + lineAddonEscape(r.name);
                if (r.priced) {
                    html += '<small>' + r.quantity + ' &times; ' + money(r.unit) + '</small>';
                }
                html += '</span><span class="line-addon-sub">' + (r.priced ? money(r.unit * r.quantity) : '') + '</span></div>';
            });
            return html + '</div>';
        }

        /* "Cold Pack x 3; Insulated Bag x 1" - for exports and short lists. */
        function lineAddonsText(line) {
            return lineAddonRows(line).map(function (r) { return r.name + ' x ' + r.quantity; }).join('; ');
        }

        (function () {
            if (document.getElementById('line-addons-style')) {
                return;
            }
            var css = '.line-addons{margin:4px 0 2px;font-size:12px;line-height:1.35}'
                + '.line-addons-head{display:flex;justify-content:space-between;font-weight:700;text-transform:uppercase;letter-spacing:.04em;font-size:11px;opacity:.8}'
                + '.line-addon{display:flex;align-items:flex-start;gap:6px;padding:2px 0}'
                + '.line-addon-qty{flex:0 0 auto;font-weight:700;border:1px solid currentColor;border-radius:10px;padding:0 6px;font-size:11px}'
                + '.line-addon-name{flex:1 1 auto;min-width:0}'
                + '.line-addon-name small{display:block;opacity:.7}'
                + '.line-addon-sub{flex:0 0 auto;white-space:nowrap}';
            var style = document.createElement('style');
            style.id = 'line-addons-style';
            style.appendChild(document.createTextNode(css));
            (document.head || document.documentElement).appendChild(style);
        })();

        /* ---- Several extra charges per booking (client point 81) --------
         *
         * The worker or the provider adds as many charges as the job needs;
         * each is paid or pending on its own. Contract: EXTRA-CHARGES-SPEC.md
         * (30 Oct 2026). Byte-identical in the website footer and the admin
         * and provider layouts, so a booking reads the same everywhere.
         *
         *   provider_orders.extraChargesList  [{amount, description, addedAt, paid}]
         *
         * THE RULE: the list when there is one (even []), else the older single
         * charge (extraCharges + extraChargesDescription, paid when
         * extraPaymentStatus is true), else none. extraCharges is never cleared,
         * so it may still hold a value next to a list - never add it then.
         * ------------------------------------------------------------------ */
        /* As the apps read a stored amount: a number, or a numeric string. A
         * comma is a decimal point only in what someone types (the add form
         * replaces it before calling addExtraCharge), never when reading. */
        function extraChargeAmount(v) {
            var n = typeof v === 'number' ? v : Number(String(v == null ? '' : v).trim());
            return isFinite(n) ? n : 0;
        }

        function extraChargesOf(booking) {
            if (!booking) {
                return [];
            }
            if (Array.isArray(booking.extraChargesList)) {
                return booking.extraChargesList
                    .filter(function (c) { return c && typeof c === 'object'; })
                    .map(function (c) {
                        return {
                            amount: extraChargeAmount(c.amount),
                            description: String(c.description == null ? '' : c.description).trim(),
                            addedAt: c.addedAt == null ? null : c.addedAt,
                            paid: c.paid === true
                        };
                    })
                    .filter(function (c) { return c.amount > 0; });
            }
            var amount = extraChargeAmount(booking.extraCharges);
            if (amount <= 0) {
                return [];
            }
            return [{
                amount: amount,
                description: String(booking.extraChargesDescription == null ? '' : booking.extraChargesDescription).trim(),
                addedAt: null,
                paid: booking.extraPaymentStatus === true
            }];
        }

        function extraChargesTotal(booking) {
            return extraChargesOf(booking).reduce(function (t, c) { return t + c.amount; }, 0);
        }

        function unpaidExtraChargesTotal(booking) {
            return extraChargesOf(booking).filter(function (c) { return !c.paid; }).reduce(function (t, c) { return t + c.amount; }, 0);
        }

        /* A Firestore Timestamp, {seconds, nanoseconds}, or an ISO string (as the
         * website's server reads it) - in milliseconds, or null. */
        function extraChargeMillis(addedAt) {
            if (addedAt == null || addedAt === '') {
                return null;
            }
            if (typeof addedAt.toMillis === 'function') {
                return addedAt.toMillis();
            }
            if (addedAt.seconds !== undefined) {
                return addedAt.seconds * 1000 + Math.floor((addedAt.nanoseconds || 0) / 1e6);
            }
            var t = Date.parse(addedAt);
            return isNaN(t) ? null : t;
        }

        /* Which charge is which, to mark exactly the ones that were charged. */
        function extraChargeKey(c) {
            var ms = extraChargeMillis(c.addedAt);
            return (ms === null ? 'older' : ms) + '|' + extraChargeAmount(c.amount) + '|' + String(c.description == null ? '' : c.description).trim();
        }

        function extraChargeEscape(text) {
            return String(text).replace(/[&<>"']/g, function (ch) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
            });
        }

        /* One row per charge (oldest first), then the total and what is still to
         * pay. `money` formats an amount in the booking's currency; `labels`
         * carries the translated words. '' when there is no charge. */
        function extraChargesHtml(booking, money, labels) {
            var charges = extraChargesOf(booking);
            if (!charges.length) {
                return '';
            }
            labels = labels || {};
            var html = '<div class="extra-charges-list">';
            charges.forEach(function (c) {
                var when = '';
                var ms = extraChargeMillis(c.addedAt);
                if (labels.showTime && ms !== null) {
                    when = '<small class="d-block text-muted">' + extraChargeEscape(new Date(ms).toLocaleString()) + '</small>';
                }
                html += '<div class="extra-charge-row d-flex align-items-start mb-1">'
                    + '<span class="mr-2">' + extraChargeEscape(c.description || labels.charge || 'Extra charge') + when + '</span>'
                    + '<span class="ml-auto text-nowrap">' + money(c.amount)
                    + ' <span class="badge ' + (c.paid ? 'badge-success' : 'badge-warning') + '">'
                    + extraChargeEscape(c.paid ? (labels.paid || 'Paid') : (labels.pending || 'Pending')) + '</span></span></div>';
            });
            html += '<div class="extra-charge-row d-flex font-weight-bold border-top pt-1"><span>' + extraChargeEscape(labels.total || 'Total extra charges')
                + '</span><span class="ml-auto">' + money(extraChargesTotal(booking)) + '</span></div>';
            var unpaid = unpaidExtraChargesTotal(booking);
            if (unpaid > 0) {
                html += '<div class="extra-charge-row d-flex"><span>' + extraChargeEscape(labels.toPay || 'Still to pay')
                    + '</span><span class="ml-auto">' + money(unpaid) + '</span></div>';
            }
            return html + '</div>';
        }

        /* "Second bathroom: 2,000 (Pending); Extra cleaning products: 1,500 (Paid)" */
        function extraChargesText(booking, money, labels) {
            labels = labels || {};
            return extraChargesOf(booking).map(function (c) {
                return (c.description || labels.charge || 'Extra charge') + ': ' + money(c.amount)
                    + ' (' + (c.paid ? (labels.paid || 'Paid') : (labels.pending || 'Pending')) + ')';
            }).join('; ');
        }

        /* Adds a charge (spec section 4): only while the booking is Order
         * Ongoing (else an Error with code 'not-ongoing'); in one transaction, an
         * older booking's single charge becomes the list's first entry, the new
         * one is appended unpaid, and nothing but extraChargesList /
         * extraPaymentStatus is written. A Timestamp, not serverTimestamp(),
         * because it is in an array. */
        function addExtraCharge(bookingId, amount, description) {
            var ref = database.collection('provider_orders').doc(bookingId);
            return database.runTransaction(function (tx) {
                return tx.get(ref).then(function (snap) {
                    if (!snap.exists) {
                        throw new Error('booking not found');
                    }
                    if (snap.data().status !== 'Order Ongoing') {
                        var notOngoing = new Error('booking is not ongoing');
                        notOngoing.code = 'not-ongoing';
                        throw notOngoing;
                    }
                    var charges = extraChargesOf(snap.data());
                    charges.push({
                        amount: extraChargeAmount(amount),
                        description: String(description == null ? '' : description).trim(),
                        addedAt: firebase.firestore.Timestamp.now(),
                        paid: false
                    });
                    tx.update(ref, { extraChargesList: charges, extraPaymentStatus: false });
                    return charges;
                });
            });
        }

        /* Marks paid ONLY the charges that were in the amount charged (`charged`,
         * as read when the payment started), in one transaction, so a charge
         * added meanwhile stays pending. `opts.read(tx)` may read more (the
         * customer, for a wallet payment) and `opts.write(tx, read, amount)`
         * write more in the same transaction - all reads happen before any
         * write. Resolves to the amount marked paid. */
        function markExtraChargesPaid(bookingId, charged, opts) {
            opts = opts || {};
            var ref = database.collection('provider_orders').doc(bookingId);
            var paidNow = {};
            (charged || []).forEach(function (c) {
                if (c && c.paid !== true) {
                    paidNow[extraChargeKey(c)] = true;
                }
            });
            return database.runTransaction(function (tx) {
                return tx.get(ref).then(function (snap) {
                    if (!snap.exists) {
                        throw new Error('booking not found');
                    }
                    return Promise.resolve(opts.read ? opts.read(tx) : null).then(function (extra) {
                        var amount = 0;
                        var charges = extraChargesOf(snap.data()).map(function (c) {
                            if (!c.paid && paidNow[extraChargeKey(c)]) {
                                amount += c.amount;
                                return Object.assign({}, c, { paid: true });
                            }
                            return c;
                        });
                        if (opts.write) {
                            opts.write(tx, extra, amount);
                        }
                        tx.update(ref, {
                            extraChargesList: charges,
                            extraPaymentStatus: charges.every(function (c) { return c.paid; })
                        });
                        return amount;
                    });
                });
            });
        }

        /* ---- Admin Product & Service Commission, taken (client point 87) ------
         *
         * A second commission, paid by the store or provider out of their
         * earnings; the customer's price does not change. Byte-identical in the
         * website footer and the admin, store and provider layouts. Spec:
         * APP-SPEC-ADMIN-PRODUCT-SERVICE-COMMISSION.md.
         *
         * Placing an order records the RULE that applies (master switch, then
         * the store's / provider's own setting, then the section's):
         *   productServiceCommissionType   "percentage" | "fixed" | null
         *   productServiceCommissionValue  the rate, or the fixed value
         * The screen that credits the earnings works out the AMOUNT on the base
         * it credits - the store's / provider's own price after discounts, no
         * tax, delivery, packaging or customer-paid commission - and takes it:
         *   productServiceCommission       the amount, on the order
         *   a wallet row "Admin Product & Service Commission Deducted"
         * ------------------------------------------------------------------ */
        function productServiceCommissionAmount(order, base, quantity) {
            var value = parseFloat(order && order.productServiceCommissionValue) || 0;
            base = Math.max(0, parseFloat(base) || 0);
            if (!order || !order.productServiceCommissionType || !(value > 0) || !(base > 0)) {
                return 0;
            }
            if (quantity == null) {
                quantity = Array.isArray(order.products)
                    ? order.products.reduce(function (t, p) { return t + (parseFloat(p && p.quantity) || 0); }, 0)
                    : (parseFloat(order.quantity) || 1);
            }
            var amount = order.productServiceCommissionType === 'fixed' ? value * quantity : base * value / 100;
            return Math.min(Math.round(amount * 100) / 100, base);
        }

        /* Takes it once, in a transaction: re-reads the order (never charges an
         * order already charged), writes the amount and the wallet row, and
         * lowers each `wallets` document's wallet_amount by it. Resolves to the
         * amount taken (0 when none applies); never rejects, so it cannot
         * block the status change it follows.
         *   opts: { collection, orderId, base, quantity?, userId,
         *           transactionUser: "vendor" | "provider", serviceType?, wallets? } */
        function takeProductServiceCommission(opts) {
            var db = firebase.firestore();
            var orderRef = db.collection(opts.collection).doc(opts.orderId);
            var walletRefs = (opts.wallets || []).map(function (path) { return db.doc(path); });
            return db.runTransaction(function (tx) {
                return Promise.all([tx.get(orderRef)].concat(walletRefs.map(function (r) { return tx.get(r); }))).then(function (snaps) {
                    var order = snaps[0].exists ? snaps[0].data() : null;
                    if (!order || (parseFloat(order.productServiceCommission) || 0) > 0) {
                        return 0;
                    }
                    var amount = productServiceCommissionAmount(order, opts.base, opts.quantity);
                    if (!(amount > 0)) {
                        return 0;
                    }
                    var wId = db.collection('temp').doc().id;
                    var row = {
                        'amount': amount,
                        'date': firebase.firestore.FieldValue.serverTimestamp(),
                        'id': wId,
                        'isTopUp': false,
                        'note': 'Admin Product & Service Commission Deducted',
                        'order_id': opts.orderId,
                        'payment_method': 'Wallet',
                        'payment_status': 'success',
                        'transactionUser': opts.transactionUser,
                        'user_id': opts.userId
                    };
                    if (opts.serviceType) {
                        row.serviceType = opts.serviceType;
                    }
                    tx.set(db.collection('wallet').doc(wId), row);
                    tx.update(orderRef, { 'productServiceCommission': amount });
                    walletRefs.forEach(function (ref, i) {
                        var snap = snaps[i + 1];
                        if (snap.exists) {
                            var balance = parseFloat(snap.data().wallet_amount) || 0;
                            tx.update(ref, { 'wallet_amount': Number((balance - amount).toFixed(2)) });
                        }
                    });
                    return amount;
                });
            }).catch(function (err) {
                console.error('Admin Product & Service Commission not taken', err);
                return 0;
            });
        }

        /* A row for an order's totals: the rule, and the amount once taken. */
        function productServiceCommissionRow(order, label, money) {
            var value = parseFloat(order && order.productServiceCommissionValue) || 0;
            if (!order || !order.productServiceCommissionType || !(value > 0)) {
                return '';
            }
            var rate = order.productServiceCommissionType === 'fixed' ? money(value) + ' x' : value + '%';
            var taken = parseFloat(order.productServiceCommission) || 0;
            return '<tr><td class="label"><small>' + label + ' (' + rate + ')</small></td>'
                + '<td style="color:red"><small>' + (taken > 0 ? '( ' + money(taken) + ' )' : '-') + '</small></td></tr>';
        }

        /* ---- Addresses: never print the word "null" ----------------------
         *
         * Bug report 02 point 18: *"123 Yaounde St, null, Tsinga"*.
         *
         * There are TWO sources of that word and this handles both.
         *
         * 1. THE PANELS PRODUCE IT. Every address join here is guarded with
         *    `hasOwnProperty('address')`, which is TRUE when the field exists
         *    and holds null - so `'' + order.address.address` appends the
         *    string "null". Live on 2 Oct: `address` is null on 56 of 123
         *    orders and `landmark` on 66, so this is the common case by far.
         *
         * 2. IT IS BAKED INTO THE STORED TEXT. `locality` arrives from the
         *    phone already joined, with "null" where the geocoder had no
         *    component: "18, null, Yaounde, Region du Centre, null, Cameroun".
         *    27 orders carry that exact string. NO GUARD CAN FIX THOSE - the
         *    word is inside the value - so the segments are dropped here
         *    instead, which repairs the history on screen without a migration.
         *
         * Keeping both in one place matters: there are 25 of these joins
         * across the three panels, and they had all drifted apart.
         * ------------------------------------------------------------------ */

        /* One address component, cleaned. Splits on commas because the value
         * is often itself a joined string (see 2 above). */
        function spideliCleanAddressPart(value) {
            if (value === null || value === undefined) {
                return '';
            }

            var text = String(value).trim();

            if (text === '') {
                return '';
            }

            var parts = text.split(',').map(function (part) {
                return part.trim();
            }).filter(function (part) {
                var lower = part.toLowerCase();
                return part !== '' && lower !== 'null' && lower !== 'undefined' && lower !== 'nil';
            });

            return parts.join(', ');
        }

        /* The whole address as one line. `keys` picks which parts and in what
         * order; the default is how an address reads aloud.
         *
         * Returns '' when there is nothing to show, so the caller can hide the
         * row rather than print an empty label. */
        function spideliFormatAddress(address, keys) {
            if (!address || typeof address !== 'object') {
                return '';
            }

            var order = keys || ['address', 'locality', 'landmark'];
            var seen = {};
            var out = [];

            order.forEach(function (key) {
                var cleaned = spideliCleanAddressPart(address[key]);

                if (cleaned === '') {
                    return;
                }

                /* The same text is often held in two of these fields. Print it
                 * once: "Tsinga, Tsinga" reads like a different kind of bug. */
                var fingerprint = cleaned.toLowerCase();

                if (seen[fingerprint]) {
                    return;
                }

                seen[fingerprint] = true;
                out.push(cleaned);
            });

            return out.join(', ');
        }

        /* ---- Point 83: giving a prepaid order back to the customer's wallet ----
         *
         * Client point 83: the wallet was not refunded when a shop rejected an
         * order. The store panel's reject refund used `orderPaytableAmount`, which
         * was declared 0 and never set, so it refunded 0 - and only if the push
         * notification request succeeded. The cancel refunds guessed the amount
         * from the store's credit, or left the coupon out. One rule now, in the
         * admin and store panels alike (byte-identical copies):
         *
         *   - cash on delivery: nothing was paid, nothing is refunded;
         *   - the amount is what the customer paid: the order's own wallet debit
         *     ("Order Amount debited") when there is one, otherwise the order's
         *     total worked out from the order itself (spideliOrderPaidTotal);
         *   - ONCE: not when the apps or a panel already refunded this order, and
         *     the row's fixed id `refund_{orderId}` stops a second click;
         *   - the balance is read and written in one transaction - a few
         *     customers hold `wallet_amount` as text, which an increment would
         *     overwrite.
         *
         * Returns the amount refunded, 0 when nothing was due. */
        function spideliOrderPaidTotal(order) {
            function num(v) {
                var n = parseFloat(v);
                return isNaN(n) ? 0 : n;
            }
            function taxesOn(list, base, fixedTimes) {
                var total = 0;
                (Array.isArray(list) ? list : []).forEach(function (tax) {
                    if (tax && (tax.enable === true || tax.enable === 'true')) {
                        total += tax.type === 'percentage' ? num(tax.tax) / 100 * base : num(tax.tax) * (fixedTimes || 1);
                    }
                });
                return total;
            }
            function itemGross(product) {
                var price = num(product.discountPrice) > 0 ? num(product.discountPrice) : num(product.price);
                return (price + num(product.extras_price)) * num(product.quantity);
            }

            var products = Array.isArray(order.products) ? order.products : [];
            var subtotal = 0;
            products.forEach(function (product) { subtotal += itemGross(product); });

            var discount = num(order.discount) + num(order.specialDiscount && order.specialDiscount.special_discount);
            var tax = 0;
            if (order.taxScope === 'product') {
                products.forEach(function (product) {
                    var gross = itemGross(product);
                    var share = subtotal > 0 ? gross / subtotal * discount : 0;
                    tax += taxesOn(product.taxSetting, Math.max(0, gross - share), num(product.quantity));
                });
            } else {
                /* 'order', and older orders saved before taxScope existed */
                tax += taxesOn(order.taxSetting, Math.max(0, subtotal - discount));
            }

            var packaging = (order.packagingChargeEnable === true || order.packagingChargeEnable === 'true')
                ? num(order.vendor && order.vendor.packagingCharge) : 0;
            var delivery = num(order.deliveryCharge);
            var platform = num(order.platformFee);
            tax += taxesOn(order.driverDeliveryTax, delivery) + taxesOn(order.platformTax, platform)
                + (packaging ? taxesOn(order.packagingTax, packaging) : 0);

            return Math.round((subtotal - discount + delivery + num(order.tip_amount) + packaging + platform + tax) * 100) / 100;
        }

        async function spideliRefundOrderToWallet(order) {
            if (!order || !order.id) {
                return 0;
            }
            var method = String(order.payment_method || '').toLowerCase();
            if (method === '' || method === 'cod') {
                return 0;
            }
            var customerId = order.authorID || (order.author && order.author.id) || '';
            if (!customerId) {
                return 0;
            }

            var rows = await database.collection('wallet').where('order_id', '==', order.id).get();
            var paidFromWallet = 0;
            var alreadyRefunded = false;
            rows.forEach(function (doc) {
                var row = doc.data() || {};
                if (row.user_id !== customerId) {
                    return;
                }
                var note = String(row.note || '');
                /* A refund row of 0 (the old reject bug) is not a refund. */
                if (row.isTopUp === true && (parseFloat(row.amount) || 0) > 0 && /refund|cancelled order payment/i.test(note)) {
                    alreadyRefunded = true;
                }
                if (note === 'Order Amount debited') {
                    paidFromWallet += parseFloat(row.amount) || 0;
                }
            });
            if (alreadyRefunded) {
                return 0;
            }

            var amount = Math.round((paidFromWallet > 0 ? paidFromWallet : spideliOrderPaidTotal(order)) * 100) / 100;
            if (!(amount > 0)) {
                return 0;
            }

            var refundRef = database.collection('wallet').doc('refund_' + order.id);
            var userRef = database.collection('users').doc(customerId);
            return database.runTransaction(async function (transaction) {
                var existing = await transaction.get(refundRef);
                if (existing.exists) {
                    return 0;
                }
                var user = await transaction.get(userRef);
                if (!user.exists) {
                    return 0;
                }
                var balance = parseFloat((user.data() || {}).wallet_amount);
                balance = isNaN(balance) ? 0 : balance;
                transaction.set(refundRef, {
                    'amount': amount,
                    'date': firebase.firestore.FieldValue.serverTimestamp(),
                    'id': refundRef.id,
                    'isTopUp': true,
                    'order_id': order.id,
                    'payment_method': 'Wallet',
                    'payment_status': 'success',
                    'transactionUser': 'customer',
                    'user_id': customerId,
                    'note': 'Order amount refunded'
                });
                transaction.update(userRef, { 'wallet_amount': Math.round((balance + amount) * 100) / 100 });
                return amount;
            });
        }


        /* ---- Showing a store's location, instead of three unrelated boxes ----
         *
         * Bug report 02 point 2: *"when creating a store, display the selected
         * store location clearly."*
         *
         * NOTHING IS SELECTED TODAY. The form has a free-text address box and
         * two number boxes for latitude and longitude, with a link out to
         * latlong.net. The three are typed by hand and NOTHING CHECKS THEY
         * AGREE - you can save "Yaounde" at coordinates in Gujarat and the
         * panel will not notice.
         *
         * Live on 2 Oct: 23 of 26 stores have coordinates, 3 have an EMPTY
         * STRING for both. Those three cannot be found on a map at all.
         *
         * So this does two things: it lets a place be PICKED (filling all
         * three at once from the same source), and it SHOWS the result on a
         * map so a human can see whether it landed where they meant.
         *
         * EVERYTHING DEGRADES. If Google Maps is unavailable - no key, a key
         * restricted to another domain, the network - the three boxes still
         * work exactly as they do today and the store still saves. A store
         * form that cannot be submitted because a map failed would be far
         * worse than the bug being fixed.
         * ------------------------------------------------------------------ */

        /* A latitude/longitude pair, or why it is not one.
         *
         * Blank is NOT an error here - a half-filled form is normal while
         * someone is typing. The existing save validation still rejects it. */
        function spideliParseLatLng(latValue, lngValue) {
            var rawLat = (latValue === null || latValue === undefined) ? '' : String(latValue).trim();
            var rawLng = (lngValue === null || lngValue === undefined) ? '' : String(lngValue).trim();

            if (rawLat === '' || rawLng === '') {
                return { ok: false, reason: 'empty' };
            }

            var lat = Number(rawLat);
            var lng = Number(rawLng);

            if (!isFinite(lat) || !isFinite(lng)) {
                return { ok: false, reason: 'not_a_number' };
            }

            if (lat < -90 || lat > 90) {
                return { ok: false, reason: 'latitude_out_of_range' };
            }

            if (lng < -180 || lng > 180) {
                return { ok: false, reason: 'longitude_out_of_range' };
            }

            /* Exactly 0,0 is in the Atlantic off Ghana. It is never a real
             * store and always means "nothing was entered". */
            if (lat === 0 && lng === 0) {
                return { ok: false, reason: 'null_island' };
            }

            return { ok: true, lat: lat, lng: lng };
        }

        /* What a Google place gives us, with nothing assumed to be present.
         *
         * An existing screen in this panel does
         *     place.address_components.filter(...)[0].long_name
         * which throws the moment a component is missing - and for a plus-code
         * or a rural address, one usually is. Not copied. */
        function spideliPlaceToLocation(place) {
            if (!place || typeof place !== 'object') {
                return { ok: false };
            }

            var geometry = place.geometry;
            var location = geometry && geometry.location;

            if (!location || typeof location.lat !== 'function' || typeof location.lng !== 'function') {
                /* A place chosen by typing rather than from the list has no
                 * geometry. The address is still worth keeping. */
                return { ok: false, address: place.formatted_address || place.name || '' };
            }

            return {
                ok: true,
                address: place.formatted_address || place.name || '',
                lat: location.lat(),
                lng: location.lng()
            };
        }

        /* Six decimal places is about 10cm. More is noise and makes the box
         * look broken. */
        function spideliRoundCoordinate(value) {
            return Math.round(Number(value) * 1000000) / 1000000;
        }

        /* A link anyone can open, used when there is no map to draw. */
        function spideliMapLink(lat, lng) {
            return 'https://www.google.com/maps/search/?api=1&query=' +
                encodeURIComponent(lat + ',' + lng);
        }

        /* The preview itself. Call it once the form is on screen; it is safe
         * to call when there is no #store_location_preview, which is how every
         * other screen in the panel is left alone. */
        var spideliStoreMap = null;
        var spideliStoreMarker = null;

        function spideliStoreLocationInputs() {
            return {
                address: $('.vendor_address, #vendor_address, [name="address"]').first(),
                lat: $('.vendor_latitude, #vendor_latitude, [name="latitude"]').first(),
                lng: $('.vendor_longitude, #vendor_longitude, [name="longitude"]').first()
            };
        }

        /* Redraws the words under the boxes, and the map when there is one.
         * This is the whole point of 02#2: say plainly what is currently
         * chosen, including when the answer is "nothing usable". */
        function spideliRenderStoreLocation() {
            var panel = $('#store_location_preview');

            if (!panel.length) {
                return;
            }

            var inputs = spideliStoreLocationInputs();
            var parsed = spideliParseLatLng(inputs.lat.val(), inputs.lng.val());
            var address = $.trim(inputs.address.val() || '');

            $('#store_location_address').text(
                address === '' ? "{{ trans('lang.store_location_no_address') }}" : address);

            if (!parsed.ok) {
                $('#store_location_coords').text("{{ trans('lang.store_location_none') }}");
                $('#store_location_link').hide();
                $('#store_location_map').hide();
                $('#store_location_warning')
                    .text("{{ trans('lang.store_location_not_set') }}")
                    .show();
                return;
            }

            $('#store_location_coords').text(parsed.lat + ', ' + parsed.lng);
            $('#store_location_link').attr('href', spideliMapLink(parsed.lat, parsed.lng)).show();
            $('#store_location_warning').hide();

            /* No Google Maps on this page - the link above is the whole
             * preview, and that is a complete answer rather than a broken
             * one. */
            if (typeof google === 'undefined' || !google.maps) {
                $('#store_location_map').hide();
                return;
            }

            $('#store_location_map').show();

            var position = { lat: parsed.lat, lng: parsed.lng };

            try {
                var mapEl = document.getElementById('store_location_map');
                if (!mapEl) {
                    return;
                }

                if (!spideliStoreMap) {
                    spideliStoreMap = new google.maps.Map(mapEl, {
                        center: position,
                        zoom: 16,
                        mapTypeControl: false,
                        streetViewControl: false
                    });

                    spideliStoreMarker = new google.maps.Marker({
                        map: spideliStoreMap,
                        position: position,
                        draggable: true
                    });

                    /* Dragging the pin is the quickest correction there is, so it
                     * writes straight back into the boxes the form saves from. */
                    spideliStoreMarker.addListener('dragend', function (event) {
                        inputs.lat.val(spideliRoundCoordinate(event.latLng.lat()));
                        inputs.lng.val(spideliRoundCoordinate(event.latLng.lng()));
                        spideliRenderStoreLocation();
                    });
                } else {
                    spideliStoreMap.setCenter(position);
                    if (spideliStoreMarker) {
                        spideliStoreMarker.setPosition(position);
                    }
                    if (typeof google !== 'undefined' && google.maps && google.maps.event) {
                        google.maps.event.trigger(spideliStoreMap, 'resize');
                    }
                }
            } catch (err) {
                console.warn('Google Maps rendering failed:', err);
                $('#store_location_map').hide();
            }
        }

        /* Picking a place fills the address AND both coordinates from the same
         * source, which is the only way they can be trusted to agree. */
        function spideliAttachStoreAutocomplete() {
            var input = $('.vendor_address, #vendor_address').get(0);

            if (!input || typeof google === 'undefined' || !google.maps || !google.maps.places) {
                return;
            }

            if ($(input).data('spideli-autocomplete')) {
                return;
            }

            $(input).data('spideli-autocomplete', true);

            try {
                var autocomplete = new google.maps.places.Autocomplete(input);

                autocomplete.addListener('place_changed', function () {
                    var picked = spideliPlaceToLocation(autocomplete.getPlace());

                    if (picked.address) {
                        $('.vendor_address').val(picked.address);
                    }

                    if (picked.ok) {
                        $('.vendor_latitude').val(spideliRoundCoordinate(picked.lat));
                        $('.vendor_longitude').val(spideliRoundCoordinate(picked.lng));
                    }

                    spideliRenderStoreLocation();
                });
            } catch (err) {
                console.warn('Google Places Autocomplete failed:', err);
            }

            /* The browser's own suggestions sit on top of Google's. */
            $(input).attr('autocomplete', 'off');
        }

        function spideliInitStoreLocation() {
            if (!$('#store_location_preview').length) {
                return;
            }

            /* Draw what we have straight away - the address, the coordinates
             * and the link need no map at all. */
            spideliRenderStoreLocation();

            /* Typed coordinates must move the pin too - plenty of stores were
             * set up from latlong.net and that has to keep working. */
            $(document).on('change keyup input paste', '.vendor_latitude, .vendor_longitude, .vendor_address, #vendor_latitude, #vendor_longitude, #vendor_address',
                function () {
                    setTimeout(function () {
                        spideliRenderStoreLocation();
                    }, 20);
                });

            /* GOOGLE MAPS IS NOT READY YET AND USUALLY WILL NOT BE.
             *
             * The admin layout reads the key out of Firestore and only then
             * appends the script, with async and defer - so on a normal load
             * `google` is still undefined when the page is ready. Attaching
             * the autocomplete here and walking away would mean it never
             * attached at all.
             *
             * So wait for it, briefly, and give up quietly. Giving up is a
             * supported outcome: the panel above already shows the address,
             * the coordinates and a link out. */
            var waited = 0;
            var waitForMaps = setInterval(function () {
                var ready = typeof google !== 'undefined' && google.maps && google.maps.places;

                if (ready) {
                    clearInterval(waitForMaps);
                    spideliAttachStoreAutocomplete();
                    spideliRenderStoreLocation();
                    return;
                }

                waited += 250;

                if (waited >= 15000) {
                    clearInterval(waitForMaps);
                    console.warn('Google Maps did not load; the store location is shown without a map');
                }
            }, 250);
        }


        /* ---- Reading a Google place without throwing ------------------------
         *
         * Related to bug report 02 point 27. The client reports the WORKER
         * CREATION SCREEN CRASHING on location input. Their wording - "closes
         * automatically" - describes the phone, so the reported fault is the
         * app's. THIS PANEL HAS THE SAME FAULT ANYWAY, and it was found while
         * checking.
         *
         * What was here:
         *
         *     place.address_components
         *         .filter(f => JSON.stringify(f.types) === JSON.stringify(['locality','political']))
         *         [0].long_name
         *
         * That demands the `types` list match EXACTLY - same members, same
         * order, nothing extra. Google varies all three routinely. When nothing
         * matches, filter() returns [] and [0].long_name THROWS.
         *
         * Measured against address shapes Google really returns:
         *
         *     a tidy city address .................. survives
         *     a Yaounde plus-code .................. survives
         *     no locality (rural or regional) ...... THROWS
         *     locality with one extra type ......... THROWS
         *     types in a different order ........... THROWS
         *     a city-state (no state level) ........ THROWS
         *     a business picked by name ............ THROWS
         *
         * The tidy case working is exactly why this was never noticed.
         *
         * WHY IT LOOKS LIKE A CRASH RATHER THAN A WARNING: the listener dies
         * before the line that writes lat and lng onto the input. The address
         * box fills in, the coordinates never do, and the save then reads
         * parseFloat(attr('lng')) as NaN and rejects the address. The user
         * picks a real address and is told it is invalid.
         * ------------------------------------------------------------------ */

        /* One component, by type. Matches on MEMBERSHIP of the types list, not
         * on the whole list, and never throws. */
        function spideliPlaceComponent(place, type) {
            if (!place || !place.address_components || !place.address_components.length) {
                return '';
            }

            for (var i = 0; i < place.address_components.length; i++) {
                var component = place.address_components[i];

                if (!component || !component.types || !component.types.length) {
                    continue;
                }

                for (var j = 0; j < component.types.length; j++) {
                    if (component.types[j] === type) {
                        return component.long_name || component.short_name || '';
                    }
                }
            }

            return '';
        }

        /* ---- Report 03 point 47: one driver list, not two ------------------
         *
         * *"When we want to assign an order to a driver, the list of drivers
         * displayed on these two screens is different."*
         *
         * It was. The orders list built its own list with rules of its own;
         * the order screen's Delivery Management modal built a different one.
         * The client has told us the Delivery Management list is the right
         * one, so this is it - and BOTH screens now call this, so they cannot
         * drift apart again.
         *
         * The rule: every ACTIVE driver in the region being worked in, shown
         * whatever their state, with the state written beside the name. An
         * admin decides; the list does not decide for them.
         * ------------------------------------------------------------------ */
        async function spideliAssignableDrivers(options) {
            var opts = options || {};
            var orderId = opts.orderId || '';
            var currentDriverId = opts.currentDriverId || '';

            var snapshot = await regionScoped(
                database.collection('users').where('role', '==', 'driver').where('isActive', '==', true)
            ).get();

            var out = [];

            snapshot.docs.forEach(function (doc) {
                var driver = doc.data() || {};
                /* Some driver records carry no `id` field of their own. */
                var id = driver.id || doc.id;

                var label = ((driver.firstName || '') + ' ' + (driver.lastName || '')).trim();

                if (label === '') {
                    label = id;
                }

                /* Already carrying another order - shown but flagged, so the
                 * admin makes the call rather than the list hiding options. */
                if (driver.inProgressOrderID && driver.inProgressOrderID.length > 0
                    && driver.inProgressOrderID.indexOf(orderId) === -1) {
                    label += " ({{ trans('lang.occupied') }})";
                }

                if (currentDriverId && currentDriverId === id) {
                    label += " ({{ trans('lang.currently_assigned') }})";
                }

                out.push({ id: id, label: label, driver: driver });
            });

            return out;
        }

        /* Fills a <select> from that list. Kept here too so the two screens
         * cannot describe the same thing differently. */
        function spideliFillDriverSelect(selector, drivers, placeholder) {
            var $list = $(selector);

            if (!$list.length) {
                return;
            }

            if ($list.hasClass('select2-hidden-accessible')) {
                $list.select2('destroy');
            }

            $list.empty().append($('<option></option>').attr('value', '').text(placeholder || ''));

            drivers.forEach(function (row) {
                $list.append($('<option></option>').attr('value', row.id).text(row.label));
            });
        }

        /* The town, under whichever name this country uses for it. Plenty of
         * addresses have no `locality` at all. */
        function spideliPlaceCity(place) {
            return spideliPlaceComponent(place, 'locality')
                || spideliPlaceComponent(place, 'postal_town')
                || spideliPlaceComponent(place, 'administrative_area_level_2')
                || spideliPlaceComponent(place, 'sublocality_level_1')
                || spideliPlaceComponent(place, 'sublocality');
        }

        /* Writes a chosen place onto the address input the old code wrote to -
         * same attributes, same names, so nothing downstream changes.
         *
         * Returns whether COORDINATES were set. A place typed but never chosen
         * from the list has no geometry, and the caller needs to know that
         * rather than save a worker with no position. */
        function spideliApplyPlaceToAddressInput(input, place) {
            var field = $(input);

            if (!field.length || !place) {
                return false;
            }

            var address = place.formatted_address || place.name || '';

            if (address !== '') {
                field.val(address);
            }

            field.attr('city', spideliPlaceCity(place));
            field.attr('state', spideliPlaceComponent(place, 'administrative_area_level_1'));
            field.attr('country', spideliPlaceComponent(place, 'country'));

            var geometry = place.geometry;
            var location = geometry && geometry.location;

            if (!location || typeof location.lat !== 'function' || typeof location.lng !== 'function') {
                /* Left as they were rather than cleared: on an edit screen the
                 * record already has a position, and wiping it because someone
                 * clicked the box would be worse than leaving it alone. */
                return false;
            }

            field.attr('lat', location.lat());
            field.attr('lng', location.lng());

            return true;
        }

        /* Attaches the autocomplete ONCE.
         *
         * The old code called initialize() from a click handler on the input,
         * so every click built another Autocomplete with another listener on
         * the same box - they stacked up for as long as the page was open. */
        function spideliAttachPlaceAutocomplete(id, onPicked) {
            var input = document.getElementById(id);

            if (!input || typeof google === 'undefined' || !google.maps || !google.maps.places) {
                return;
            }

            if ($(input).data('spideli-places')) {
                return;
            }

            $(input).data('spideli-places', true);

            var autocomplete = new google.maps.places.Autocomplete(input);

            autocomplete.addListener('place_changed', function () {
                var place = autocomplete.getPlace();
                var hasCoordinates = spideliApplyPlaceToAddressInput(input, place);

                if (!hasCoordinates) {
                    console.warn('that place has no coordinates; pick one from the list rather than typing it');
                }

                if (typeof onPicked === 'function') {
                    onPicked(place, hasCoordinates);
                }
            });
        }

        /* F33: the same helper returns a grey badge for an account that is not verified.
         * Point #111: green "Verified" badge helpers.
         * - Customer: verified when Finance KYC is approved (kycStatus === 'approved' or non-empty kycLevel !== 'none').
         * - Driver / Provider / Store / Worker: isDocumentVerify === true. */
        function spideliCustomerKycVerified(user) {
            if (!user) {
                return false;
            }
            if (user.kycStatus === 'approved') {
                return true;
            }
            var lvl = user.kycLevel != null ? String(user.kycLevel).trim().toLowerCase() : '';
            return lvl !== '' && lvl !== 'none';
        }

        function spideliVerifiedBadge(isVerified, title) {
            var label = isVerified ? (title || "{{ trans('lang.verified') }}") : "{{ trans('lang.not_verified') }}";
            var safe = String(label).replace(/"/g, '&quot;');
            return ' <i class="mdi mdi-verified ' + (isVerified ? 'spideli-verified-badge' : 'spideli-unverified-badge') + '" data-toggle="tooltip" title="' + safe + '" data-bs-original-title="' + safe + '"></i>';
        }

        async function spideliSyncVendorStoresVerified(ownerId, verified) {
            if (!ownerId) {
                return;
            }
            try {
                var snap = await firebase.firestore().collection('vendors').where('author', '==', ownerId).get();
                await Promise.all(snap.docs.map(function (d) {
                    return d.ref.update({ isDocumentVerify: !!verified });
                }));
            } catch (e) {
                console.error('Could not sync store verification flag:', e);
            }
        }

        /* `delta` is signed: positive credits, negative debits. The owner is
         * looked up from the store when it is not already known. */
        async function applyVendorWalletDelta(storeId, ownerUserId, delta) {
            const db = firebase.firestore();
            const amount = toAmount(delta);

            if (amount === 0) {
                return;
            }

            if (storeId) {
                try {
                    const storeRef = db.collection('vendors').doc(storeId);
                    const snapshot = await storeRef.get();

                    if (snapshot.exists) {
                        /* The store names its owner, so a caller that knows
                         * only the store still moves both balances. */
                        if (!ownerUserId) {
                            ownerUserId = snapshot.data().author || '';
                        }

                        await storeRef.update({
                            'wallet_amount': Number((toAmount(snapshot.data().wallet_amount) + amount).toFixed(2))
                        });
                    }
                } catch (err) {
                    console.error("Could not update the store balance:", err);
                }
            }

            if (ownerUserId) {
                try {
                    const userRef = db.collection('users').doc(ownerUserId);
                    const snapshot = await userRef.get();

                    if (snapshot.exists) {
                        await userRef.update({
                            'wallet_amount': Number((toAmount(snapshot.data().wallet_amount) + amount).toFixed(2))
                        });
                    }
                } catch (err) {
                    console.error("Could not update the account balance:", err);
                }
            }
        }

    </script>

    <script>
        /* F33: the pages of the accounts, for the badge of a deleted account. */
        window.SPIDELI_ACCOUNTS = {
            pages: {!! json_encode(array_map(function ($p) { return [route($p[0], ':id'), $p[1]]; }, [
                ['users.view', 'users'], ['users.edit', 'users'], ['drivers.view', 'users'], ['drivers.edit', 'users'], ['fleet.drivers.view', 'users'], ['fleet.drivers.edit', 'users'],
                ['owners.view', 'users'], ['owners.edit', 'users'], ['vendors.edit', 'users'], ['providers.view', 'users'], ['providers.edit', 'users'], ['deliveryman.edit', 'users'],
                ['ondemand.workers.edit', 'providers_workers'], ['stores.view', 'vendors'], ['stores.edit', 'vendors'],
            ])) !!},
            deleted: {!! json_encode(trans('lang.deleted_account')) !!}
        };
    </script>
    <script src="{{ asset('js/spideli-accounts.js') }}?v={{ @filemtime(public_path('js/spideli-accounts.js')) }}"></script>

    @include('layouts._web_push')   {{-- F83: browser notifications --}}
    @yield('scripts')

</body>
</html>