{{-- F113 (client point 113, 31 Dec): the section's money amounts per region, each in that region's currency. An empty box
     uses the section's amount set above (as before). The script is section/partials/region_amounts_js (jQuery loads after
     the content); the rule that reads them is spideliSectionForRegion() / App\Helpers\SectionRegion. --}}
<div class="row vendor_payout_create" id="region_amounts_box">
    <div class="vendor_payout_create-inner">
        <fieldset>
            <legend><i class="mr-3 mdi mdi-cash-multiple"></i>{{ trans('lang.ra_title') }}</legend>
            <p class="small text-muted">{{ trans('lang.ra_help') }}</p>
            <div id="region_amounts_empty" class="small text-muted">{{ trans('lang.ra_no_regions') }}</div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="region_amounts_table" style="display:none">
                    <thead>
                        <tr>
                            <th>{{ trans('lang.ra_region') }}</th>
                            <th>{{ trans('lang.ra_currency') }}</th>
                            <th>{{ trans('lang.ra_platform_fee') }}</th>
                            <th>{{ trans('lang.ra_referral') }}</th>
                            <th>{{ trans('lang.ra_admin_commission') }}</th>
                            <th>{{ trans('lang.ra_psc') }}</th>
                        </tr>
                    </thead>
                    <tbody id="region_amounts_rows"></tbody>
                </table>
            </div>
        </fieldset>
    </div>
</div>
