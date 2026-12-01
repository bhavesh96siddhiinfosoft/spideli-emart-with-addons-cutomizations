{{-- F5: the switches and the "delete selected" of the Event Management lists, as on the other lists (Categories,
     Stores): a switch saves at once and says so; ticking rows and "All" deletes them after a confirmation. --}}
<script type="text/javascript">
    $(function () {
        var token = $('meta[name="csrf-token"]').attr('content') || $('input[name=_token]').first().val();
        function say(ok, message) {
            if (typeof toastr !== 'undefined') {
                toastr[ok ? 'success' : 'error'](message);
            } else {
                alert(message);
            }
        }
        $(document).on('change', 'input.event-switch', function () {
            var $s = $(this), on = $s.is(':checked');
            $s.prop('disabled', true);
            $.ajax({ url: $s.data('url'), type: 'POST', dataType: 'json', headers: { 'X-CSRF-TOKEN': token },
                data: { field: $s.data('field'), value: on ? 1 : 0 } })
                .done(function (r) { say(true, r.message); })
                .fail(function (x) {
                    $s.prop('checked', !on);
                    say(false, (x.responseJSON && x.responseJSON.message) || {!! json_encode(trans('lang.event_switch_failed')) !!});
                })
                .always(function () { $s.prop('disabled', false); });
        });
        $(document).on('click', '#is_active', function () {
            $('.is_open').prop('checked', $(this).prop('checked'));
        });
        $(document).on('click', '#deleteAll', function (e) {
            e.preventDefault();
            var ids = $('.is_open:checked').map(function () { return $(this).attr('dataId'); }).get();
            if (!ids.length) {
                alert({!! json_encode(trans('lang.select_delete_alert')) !!});
                return;
            }
            if (!confirm({!! json_encode(trans('lang.selected_delete_alert')) !!})) {
                return;
            }
            jQuery('#data-table_processing').show();
            $.ajax({ url: $(this).data('url'), type: 'POST', dataType: 'json', headers: { 'X-CSRF-TOKEN': token }, data: { ids: ids } })
                .done(function (r) { say(r.deleted > 0, r.message); setTimeout(function () { window.location.reload(); }, 1500); })
                .fail(function () { jQuery('#data-table_processing').hide(); say(false, {!! json_encode(trans('lang.event_switch_failed')) !!}); });
        });
    });
</script>
