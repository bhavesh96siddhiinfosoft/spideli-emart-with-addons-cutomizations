{{-- F5: uploads a chosen image or PDF to Firebase Storage (as the other admin pages do) and puts its public link in
     the hidden field named by data-target. The form's buttons wait while a file is uploading. --}}
<script type="text/javascript">
    (function () {
        var pending = 0;
        var LIMITS = { image: 5 * 1024 * 1024, pdf: 10 * 1024 * 1024 };
        function busy(n) {
            pending += n;
            $('.event-save-btn').prop('disabled', pending > 0);
        }
        $(document).on('change', 'input[type=file].event-upload', function () {
            var input = this;
            var f = input.files && input.files[0];
            var kind = $(input).data('kind') === 'pdf' ? 'pdf' : 'image';
            var $target = $(input).closest('.event-upload-box').find('input.event-upload-url');
            var $status = $(input).closest('.event-upload-box').find('.event-upload-status');
            if (!f) {
                return;
            }
            var okType = kind === 'pdf' ? f.type === 'application/pdf' : /^image\/(jpeg|png|webp|gif)$/.test(f.type);
            if (!okType || f.size > LIMITS[kind]) {
                $status.text(kind === 'pdf' ? {!! json_encode(trans('lang.event_pdf_rule')) !!} : {!! json_encode(trans('lang.event_image_rule')) !!}).addClass('text-danger');
                input.value = '';
                return;
            }
            var ext = kind === 'pdf' ? 'pdf' : (f.name.split('.').pop() || 'jpg').toLowerCase().replace(/[^a-z0-9]/g, '');
            var name = 'images/' + (kind === 'pdf' ? 'event_doc_' : 'event_') + Date.now() + '_' + Math.random().toString(36).slice(2, 8) + '.' + ext;
            $status.removeClass('text-danger').text({!! json_encode(trans('lang.event_uploading')) !!});
            busy(1);
            firebase.storage().ref().child(name).put(f, { contentType: f.type }).then(function (snap) {
                return snap.ref.getDownloadURL();
            }).then(function (url) {
                $target.val(url).trigger('change');
                $status.text({!! json_encode(trans('lang.event_uploaded')) !!});
                busy(-1);
            }).catch(function (e) {
                console.error(e);
                $status.text({!! json_encode(trans('lang.event_upload_failed')) !!}).addClass('text-danger');
                busy(-1);
            });
        });
        $(document).on('change', 'input.event-upload-url', function () {
            var url = $(this).val();
            var $img = $(this).closest('.event-upload-box').find('img.event-upload-preview');
            if ($img.length) {
                $img.attr('src', url || '').toggle(!!url);
            }
            var $a = $(this).closest('.event-upload-box').find('a.event-upload-link');
            if ($a.length) {
                $a.attr('href', url || '#').toggle(!!url);
            }
        });
    })();
</script>
