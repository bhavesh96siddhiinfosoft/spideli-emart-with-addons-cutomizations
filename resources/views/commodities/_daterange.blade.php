{{-- Commodities: the panel's date range picker (as the Drivers list: #daterange in the list frame's .select-box, the
     daterangepicker + moment the layout loads), for a GET filter form. On Apply it fills the form's hidden "from" / "to"
     (YYYY-MM-DD) and sends it; Clear (when $clearable) empties them. Needs $form (the form's id), $from, $to ('' or Y-m-d),
     $clearable (bool). The hidden inputs are in this partial: include it inside the form. --}}
<div class="select-box pl-3">
    <div id="daterange" role="button" tabindex="0" aria-label="{{ trans('lang.com_date_range') }}" style="cursor:pointer;white-space:nowrap">
        <i class="fa fa-calendar"></i>&nbsp;<span id="com_range_label">{{ $from !== '' && $to !== '' ? '' : trim(trans('lang.select_range')) }}</span>&nbsp;<i class="fa fa-caret-down"></i>
    </div>
    <input type="hidden" name="from" id="com_from" value="{{ $from }}">
    <input type="hidden" name="to" id="com_to" value="{{ $to }}">
</div>
@push('com_scripts')
<script>
(function () {
    var form = document.getElementById({!! json_encode($form) !!}), from = $('#com_from'), to = $('#com_to'), label = $('#com_range_label');
    var T = {!! json_encode(['apply' => trans('lang.com_apply'), 'clear' => trans('lang.com_clear'), 'custom' => trans('lang.com_custom_range'), 'cancel' => trans('lang.cancel'),
        'today' => trans('lang.today'), 'week' => trans('lang.com_last_7_days'), 'month' => trans('lang.com_this_month'), 'last' => trans('lang.com_last_month'), 'year' => trans('lang.com_this_year')]) !!};
    var clearable = {{ $clearable ? 'true' : 'false' }};
    if (!form || !$.fn.daterangepicker || typeof moment === 'undefined') { return; }
    function show(a, b) { label.text(a.format('MMMM D, YYYY') + ' - ' + b.format('MMMM D, YYYY')); }
    var ranges = {};
    ranges[T.today] = [moment(), moment()];
    ranges[T.week] = [moment().subtract(6, 'days'), moment()];
    ranges[T.month] = [moment().startOf('month'), moment().endOf('month')];
    ranges[T.last] = [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')];
    ranges[T.year] = [moment().startOf('year'), moment()];
    var opts = { autoUpdateInput: false, ranges: ranges, locale: { format: 'YYYY-MM-DD', applyLabel: T.apply, cancelLabel: clearable ? T.clear : T.cancel, customRangeLabel: T.custom } };
    if (from.val() && to.val()) { opts.startDate = moment(from.val(), 'YYYY-MM-DD'); opts.endDate = moment(to.val(), 'YYYY-MM-DD'); show(opts.startDate, opts.endDate); }
    $('#daterange').daterangepicker(opts);
    $('#daterange').on('apply.daterangepicker', function (ev, picker) {
        from.val(picker.startDate.format('YYYY-MM-DD')); to.val(picker.endDate.format('YYYY-MM-DD')); show(picker.startDate, picker.endDate); form.submit();
    });
    $('#daterange').on('cancel.daterangepicker', function () {
        if (!clearable) { return; }
        from.val(''); to.val(''); form.submit();
    });
})();
</script>
@endpush
