{{-- Carpool OF3 c (user, 9 Dec; D18): routes between delivery companies in this region. Saved as
     regions/{id}.companyRoutes {enabled, commissionType percentage | fixed (per handover), commission}. The company carrying a
     parcel sets its own price per kg; Spideli takes this commission when it pays that company. Script: company_routes_scripts. --}}
<fieldset id="region_company_routes">
    <legend><i class="mr-3 mdi mdi-truck-delivery"></i>{{ trans('lang.cr_region_title') }}</legend>
    <div class="form-group row width-100">
        <div class="col-12"><div class="form-text text-muted">{{ trans('lang.cr_region_help') }}</div></div>
    </div>
    <div class="form-check width-100 mb-2">
        <input type="checkbox" id="cr_enabled">
        <label class="col-5 control-label" for="cr_enabled">{{ trans('lang.cr_region_enabled') }}</label>
    </div>
    <div class="form-group row width-50">
        <label class="col-3 control-label" for="cr_commission">{{ trans('lang.cr_commission') }} <span class="region-parcel-currency text-muted"></span></label>
        <div class="col-7 d-flex" style="gap:8px">
            <select class="form-control" id="cr_commission_type" style="max-width:170px"><option value="percentage">{{ trans('lang.cr_comm_percentage') }}</option><option value="fixed">{{ trans('lang.cr_comm_fixed') }}</option></select>
            <input type="number" class="form-control" id="cr_commission" min="0" step="0.01">
        </div>
        <div class="col-7 offset-3"><div id="error_cr_commission" class="err"></div></div>
    </div>
</fieldset>
