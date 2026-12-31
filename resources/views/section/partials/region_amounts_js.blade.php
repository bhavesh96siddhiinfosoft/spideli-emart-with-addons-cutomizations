{{-- F113: the script of section/partials/region_amounts (included in the section pages' scripts). --}}
<script>
    var REGION_AMOUNT_KEYS = ['platformFee', 'referralAmount', 'adminCommission', 'productServiceCommission'];
    var regionAmountsState = {};      // regionId -> {key: the box's text}
    var regionAmountsInfo = {};       // regionId -> {name, currency}

    function regionAmountsLoad(section) {
        regionAmountsState = {};
        var saved = (section && section.regionAmounts) || {};
        Object.keys(saved).forEach(function (rid) {
            regionAmountsState[rid] = {};
            REGION_AMOUNT_KEYS.forEach(function (k) {
                var v = saved[rid] ? saved[rid][k] : null;
                if (v !== null && v !== undefined && v !== '') {
                    regionAmountsState[rid][k] = String(v);
                }
            });
        });
        return regionAmountsRender();
    }

    async function regionAmountsLoadInfo(ids) {
        var missing = ids.filter(function (rid) { return !regionAmountsInfo[rid]; });
        await Promise.all(missing.map(async function (rid) {
            var info = { name: rid, currency: '' };
            try {
                var r = await database.collection('regions').doc(rid).get();
                if (r.exists) {
                    info.name = r.data().name || rid;
                    var cid = r.data().currencyId;
                    if (cid) {
                        var c = await database.collection('currencies').doc(cid).get();
                        if (c.exists) {
                            info.currency = c.data().code || c.data().symbol || '';
                        }
                    }
                }
            } catch (e) {
            }
            regionAmountsInfo[rid] = info;
        }));
    }

    function regionAmountsEsc(v) {
        return $('<div>').text(v === undefined || v === null ? '' : String(v)).html();
    }

    async function regionAmountsRender() {
        var ids = getRegionAssignment();
        if (!ids.length) {
            $('#region_amounts_table').hide();
            $('#region_amounts_empty').show();
            return;
        }
        await regionAmountsLoadInfo(ids);
        var feeOn = $('#enable_platform_fee').is(':checked');
        var adminFixed = $('#enable_commission').is(':checked') && $('#commission_type').val() === 'fixed';
        var pscFixed = $('#psc_enable').is(':checked') && $('#psc_type').val() === 'fixed';
        var defaults = {
            platformFee: $('#platform_fee').val(),
            referralAmount: $('#referral_amount').val(),
            adminCommission: $('#commission_value').val(),
            productServiceCommission: $('#psc_value').val()
        };
        var usable = { platformFee: feeOn, referralAmount: true, adminCommission: adminFixed, productServiceCommission: pscFixed };
        var why = {
            platformFee: {!! json_encode(trans('lang.ra_off')) !!},
            adminCommission: $('#enable_commission').is(':checked') ? {!! json_encode(trans('lang.ra_not_fixed')) !!} : {!! json_encode(trans('lang.ra_off')) !!},
            productServiceCommission: $('#psc_enable').is(':checked') ? {!! json_encode(trans('lang.ra_not_fixed')) !!} : {!! json_encode(trans('lang.ra_off')) !!}
        };
        var html = '';
        ids.forEach(function (rid) {
            var info = regionAmountsInfo[rid] || { name: rid, currency: '' };
            var mine = regionAmountsState[rid] || {};
            html += '<tr data-region="' + regionAmountsEsc(rid) + '"><td>' + regionAmountsEsc(info.name) + '</td><td><strong>' + regionAmountsEsc(info.currency) + '</strong></td>';
            REGION_AMOUNT_KEYS.forEach(function (k) {
                if (!usable[k]) {
                    html += '<td class="small text-muted">' + regionAmountsEsc(why[k]) + '</td>';
                    return;
                }
                var ph = String(defaults[k] || '') !== '' ? {!! json_encode(trans('lang.ra_uses_default')) !!}.replace(':amount', defaults[k]) : '';
                html += '<td><input type="number" min="0" step="any" class="form-control form-control-sm region-amount-input" data-region="' + regionAmountsEsc(rid)
                    + '" data-key="' + k + '" value="' + regionAmountsEsc(mine[k] || '') + '" placeholder="' + regionAmountsEsc(ph) + '"></td>';
            });
            html += '</tr>';
        });
        $('#region_amounts_rows').html(html);
        $('#region_amounts_empty').hide();
        $('#region_amounts_table').show();
    }

    /* The amounts to save: {regionId: {key: number}} for the section's regions (empty boxes left out), or null when a box
     * holds something that is not a number of 0 or more. */
    function regionAmountsCollect() {
        var out = {};
        var bad = false;
        getRegionAssignment().forEach(function (rid) {
            var mine = regionAmountsState[rid] || {};
            var row = {};
            REGION_AMOUNT_KEYS.forEach(function (k) {
                var v = mine[k];
                if (v === undefined || v === null || String(v).trim() === '') {
                    return;
                }
                var n = Number(String(v).trim());
                if (!isFinite(n) || n < 0) {
                    bad = true;
                    return;
                }
                row[k] = n;
            });
            if (Object.keys(row).length) {
                out[rid] = row;
            }
        });
        return bad ? null : out;
    }

    $(document).on('input', '.region-amount-input', function () {
        var rid = String($(this).data('region'));
        regionAmountsState[rid] = regionAmountsState[rid] || {};
        regionAmountsState[rid][$(this).data('key')] = $(this).val();
    });
    $(document).on('change', '#region_assignment, #enable_platform_fee, #enable_commission, #commission_type, #psc_enable, #psc_type, #platform_fee, #referral_amount, #commission_value, #psc_value', function () {
        regionAmountsRender();
    });
</script>
