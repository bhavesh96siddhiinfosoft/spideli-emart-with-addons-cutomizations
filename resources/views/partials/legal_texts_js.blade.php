{{-- F51: the script of partials/legal_texts. Params: $doc (settings document), $field (the Customers field), $route (reload). --}}
<script type="text/javascript">
    var database = firebase.firestore();
    var legalDoc = database.collection('settings').doc(@json($doc));
    var legalField = @json($field);
    var LEGAL_SUFFIXES = ['', '_driver', '_store', '_provider'];
    /* Summernote leaves "<p><br></p>" in an empty editor: a text is empty when it has no visible character and no image. */
    function legalIsEmpty(html) {
        var s = String(html || '');
        if (/<img\b/i.test(s)) { return false; }
        return s.replace(/<[^>]*>/g, '').replace(/&nbsp;|\u00a0/g, ' ').trim() === '';
    }
    function legalStates() {
        $('.legal-state').each(function () {
            var suffix = $(this).data('for') || '';
            var empty = legalIsEmpty($('.legal-text[data-for="' + suffix + '"]').summernote('code'));
            $(this).text(suffix === '' ? '' : (empty ? ' · {{ trans('lang.legal_state_uses_customers') }}' : ' · {{ trans('lang.legal_state_own') }}'));
        });
    }
    $(document).ready(function () {
        $('.legal-text').summernote({
            height: 400,
            toolbar: [
                ['style', ['bold', 'italic', 'underline', 'clear']],
                ['font', ['strikethrough', 'superscript', 'subscript']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['forecolor', ['forecolor']],
                ['backcolor', ['backcolor']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['height', ['height']],
                ['view', ['fullscreen', 'codeview', 'help']],
            ],
            callbacks: { onChange: legalStates }
        });
        jQuery("#data-table_processing").show();
        legalDoc.get().then(function (snapshot) {
            var data = snapshot.exists ? snapshot.data() : {};
            LEGAL_SUFFIXES.forEach(function (suffix) {
                var v = data[legalField + suffix];
                if (typeof v === 'string' && v !== '') {
                    $('.legal-text[data-for="' + suffix + '"]').summernote('code', v);
                }
            });
            legalStates();
            jQuery("#data-table_processing").hide();
        }).catch(function () { jQuery("#data-table_processing").hide(); });

        $(".edit-setting-btn").click(function () {
            var update = {};
            LEGAL_SUFFIXES.forEach(function (suffix) {
                var html = $('.legal-text[data-for="' + suffix + '"]').summernote('code');
                update[legalField + suffix] = legalIsEmpty(html) ? '' : html;
            });
            if (update[legalField] === '') {
                $(".error_top").show().html("<p>{{ trans('lang.legal_customers_required') }}</p>");
                $('#legal-tabs a[href="#legal-tab_customer"]').tab('show');
                window.scrollTo(0, 0);
                return;
            }
            jQuery("#data-table_processing").show();
            legalDoc.set(update, { merge: true }).then(function () {
                window.location.href = @json(route($route));
            }).catch(function (e) {
                jQuery("#data-table_processing").hide();
                $(".error_top").show().html("<p>" + $('<div>').text(e && e.message ? e.message : String(e)).html() + "</p>");
            });
        });
    });
</script>
