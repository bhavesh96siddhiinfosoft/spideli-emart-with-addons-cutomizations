{{-- Carpool: the reason prompt of the refuse / cancel forms, and the confirmations (as realestate._upload). --}}
<script type="text/javascript">
    $(document).on('submit', 'form.cp-reason-form', function (e) {
        var reason = window.prompt($(this).data('prompt') || {!! json_encode(trans('lang.cp_reason_prompt')) !!}, '');
        if (reason === null || $.trim(reason) === '') {
            e.preventDefault();
            return false;
        }
        $(this).find('input[name=reason]').val(reason);
    });
    $(document).on('submit', 'form.cp-confirm-form', function (e) {
        if (!window.confirm($(this).data('confirm'))) {
            e.preventDefault();
            return false;
        }
    });
</script>
