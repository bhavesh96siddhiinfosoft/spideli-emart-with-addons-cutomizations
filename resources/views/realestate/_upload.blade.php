{{-- Real Estate: uploads a chosen image or PDF to Firebase Storage (as the other admin pages do) and puts its public
     link in the hidden field of its box (.re-upload-box). The form's buttons wait while a file is uploading. --}}
<script type="text/javascript">
    (function () {
        var pending = 0;
        var LIMITS = { image: 5 * 1024 * 1024, file: 10 * 1024 * 1024 };
        function busy(n) {
            pending += n;
            $('.re-save-btn').prop('disabled', pending > 0);
        }
        $(document).on('change', 'input[type=file].re-upload', function () {
            var input = this;
            var f = input.files && input.files[0];
            var kind = $(input).data('kind') === 'file' ? 'file' : 'image';
            var $box = $(input).closest('.re-upload-box');
            var $target = $box.find('input.re-upload-url');
            var $status = $box.find('.re-upload-status');
            if (!f) {
                return;
            }
            var okType = kind === 'file' ? /^(application\/pdf|image\/(jpeg|png|webp))$/.test(f.type) : /^image\/(jpeg|png|webp|gif)$/.test(f.type);
            if (!okType || f.size > LIMITS[kind]) {
                $status.text(kind === 'file' ? {!! json_encode(trans('lang.re_file_rule')) !!} : {!! json_encode(trans('lang.re_image_rule')) !!}).addClass('text-danger');
                input.value = '';
                return;
            }
            var ext = (f.name.split('.').pop() || 'jpg').toLowerCase().replace(/[^a-z0-9]/g, '') || 'bin';
            var name = 'images/realestate_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8) + '.' + ext;
            $status.removeClass('text-danger').text({!! json_encode(trans('lang.re_uploading')) !!});
            busy(1);
            firebase.storage().ref().child(name).put(f, { contentType: f.type }).then(function (snap) {
                return snap.ref.getDownloadURL();
            }).then(function (url) {
                $target.val(url).trigger('change');
                $status.text({!! json_encode(trans('lang.re_uploaded')) !!});
                busy(-1);
            }).catch(function (e) {
                console.error(e);
                $status.text({!! json_encode(trans('lang.re_upload_failed')) !!}).addClass('text-danger');
                busy(-1);
            });
        });
        $(document).on('change', 'input.re-upload-url', function () {
            var url = $(this).val();
            var $box = $(this).closest('.re-upload-box');
            $box.find('img.re-upload-preview').attr('src', url || '').toggle(!!url);
            $box.find('.re-upload-submit').prop('disabled', !url);
        });
        // the refuse buttons ask for the reason first
        $(document).on('submit', 'form.re-refuse-form', function (e) {
            var reason = window.prompt({!! json_encode(trans('lang.re_reason_prompt')) !!}, '');
            if (reason === null || $.trim(reason) === '') {
                e.preventDefault();
                return false;
            }
            $(this).find('input[name=reason]').val(reason);
        });
        $(document).on('submit', 'form.re-confirm-form', function (e) {
            if (!window.confirm($(this).data('confirm'))) {
                e.preventDefault();
                return false;
            }
        });
    })();
</script>
