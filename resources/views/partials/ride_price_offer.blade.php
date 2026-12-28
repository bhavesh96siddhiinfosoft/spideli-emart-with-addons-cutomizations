{{-- F90 (client, 28 Dec): the price the customer proposed, the counter-offers and the agreed price (rides.priceOffer, written by the apps). --}}
<div class="form-group row widt-100 gendetail-col" id="div_ride_price_offer" style="display:none;">
    <label class="col-12 control-label"><strong>{{ __('Price offer') }}: </strong><span class="ride-offer-text"></span></label>
    <div class="col-12 small text-muted ride-offer-history"></div>
</div>
<script>
    /* priceOffer: {recommendedPrice, proposedPrice, agreedPrice, status, history: [{by, amount, at}]}; money: amount -> text. */
    function renderRidePriceOffer(selector, offer, money) {
        var $box = $(selector);
        if (!offer || typeof offer !== 'object' || !(parseFloat(offer.proposedPrice) > 0)) {
            $box.hide();
            return;
        }
        var t = {!! json_encode([
            'recommended' => __('recommended'), 'proposed' => __('proposed by the customer'), 'agreed' => __('agreed'),
            'customer' => __('Customer'), 'driver' => __('Driver'),
            'status' => ['proposed' => __('waiting for a driver'), 'countered' => __('counter-offer'), 'accepted' => __('accepted'), 'declined' => __('declined'), 'expired' => __('expired')],
        ]) !!};
        var esc = function (v) { return $('<div>').text(v == null ? '' : String(v)).html(); };
        var parts = [];
        if (parseFloat(offer.recommendedPrice) > 0) { parts.push(esc(money(parseFloat(offer.recommendedPrice))) + ' ' + esc(t.recommended)); }
        parts.push(esc(money(parseFloat(offer.proposedPrice))) + ' ' + esc(t.proposed));
        if (parseFloat(offer.agreedPrice) > 0) { parts.push('<strong>' + esc(money(parseFloat(offer.agreedPrice))) + ' ' + esc(t.agreed) + '</strong>'); }
        if (offer.status && t.status[offer.status]) { parts.push(esc(t.status[offer.status])); }
        $box.find('.ride-offer-text').html(parts.join(' · '));
        var rows = (Array.isArray(offer.history) ? offer.history : []).map(function (h) {
            var when = h && h.at && typeof h.at.toDate === 'function' ? h.at.toDate().toLocaleString() : '';
            return esc(when) + ' ' + esc(h && h.by === 'driver' ? t.driver : t.customer) + ': ' + esc(money(parseFloat(h && h.amount) || 0));
        });
        $box.find('.ride-offer-history').html(rows.join('<br>'));
        $box.show();
    }
</script>
