{{-- F5: the Event Management tables get the search, sorting and paging of the other lists (DataTables, already loaded
     by the layout, with its shared datatableLang). The rows are rendered by the server, in the order given. --}}
<script type="text/javascript">
    $(function () {
        $('table.event-datatable').each(function () {
            var $t = $(this);
            var lang = $.extend(true, {}, typeof datatableLang !== 'undefined' ? datatableLang : {});
            if ($t.data('empty')) {
                lang.emptyTable = $t.data('empty');
            }
            $t.DataTable({
                order: [],
                pageLength: 10,
                responsive: true,
                language: lang,
                columnDefs: [{ orderable: false, targets: 'no-sort' }]
            });
        });
        $('[data-toggle="tooltip"]').tooltip();
    });
</script>
