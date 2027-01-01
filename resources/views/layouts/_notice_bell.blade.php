{{-- F83: the bell of the admin header (before the user menu): the latest notices of the menus this admin's role can
     open, the number of new ones since the bell was last opened (checked every minute), and a link to each page.
     Data: NoticeController (admin_notices, written by the every-minute job). --}}
@auth
<ul class="navbar-nav my-lg-0 spideli-bell">
    <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle text-light waves-effect waves-dark position-relative" href="javascript:void(0)" id="spBellBtn"
           data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="{{ trans('lang.nt_title') }}">
            <i class="fa fa-bell" style="font-size:19px"></i>
            <span class="spideli-bell-count d-none" id="spBellCount">0</span>
        </a>
        <div class="dropdown-menu dropdown-menu-right scale-up spideli-bell-menu">
            <div class="spideli-bell-head">{{ trans('lang.nt_title') }}</div>
            <div id="spBellList"><div class="spideli-bell-empty">{{ trans('lang.nt_empty') }}</div></div>
            <a class="spideli-bell-foot" href="{{ route('users.profile') }}#browser-notifications">{{ trans('lang.nt_settings') }}</a>
        </div>
    </li>
</ul>
<style>
    .spideli-bell .nav-link { padding: 0 10px; line-height: 50px; }
    .spideli-bell-count { position: absolute; top: 8px; right: 2px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px;
        background: #e53935; color: #fff; font-size: 11px; line-height: 18px; text-align: center; font-weight: 600; }
    .spideli-bell-menu { width: 340px; max-width: 92vw; padding: 0; overflow: hidden; }
    .spideli-bell-head { padding: 12px 16px; font-weight: 600; border-bottom: 1px solid #eee; color: #222; }
    #spBellList { max-height: 380px; overflow-y: auto; }
    .spideli-bell-item { display: block; padding: 10px 16px; border-bottom: 1px solid #f2f2f2; color: #333 !important; white-space: normal; }
    .spideli-bell-item:hover { background: #f7f7f7; text-decoration: none; }
    .spideli-bell-item.is-new { background: #fff8e6; }
    .spideli-bell-item strong { display: block; font-size: 13px; }
    .spideli-bell-item span { display: block; font-size: 13px; color: #555; }
    .spideli-bell-item small { color: #999; }
    .spideli-bell-empty { padding: 18px 16px; color: #888; font-size: 13px; }
    .spideli-bell-foot { display: block; padding: 10px 16px; text-align: center; font-size: 13px; border-top: 1px solid #eee; }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {   // after the layout's scripts (jQuery)
        if (typeof $ === 'undefined') { return; }
        var listUrl = @json(route('notices.index')), seenUrl = @json(route('notices.seen')), csrf = @json(csrf_token());
        var empty = @json(trans('lang.nt_empty'));
        function esc(v) { return $('<div>').text(v == null ? '' : String(v)).html(); }
        function draw(d) {
            var n = d && d.unseen ? d.unseen : 0;
            $('#spBellCount').text(n > 99 ? '99+' : n).toggleClass('d-none', n === 0);
            var items = (d && d.items) || [];
            if (!items.length) { $('#spBellList').html('<div class="spideli-bell-empty">' + esc(empty) + '</div>'); return; }
            $('#spBellList').html(items.map(function (i) {
                var href = /^https?:\/\//.test(i.url || '') ? i.url : 'javascript:void(0)';
                return '<a class="spideli-bell-item' + (i.new ? ' is-new' : '') + '" href="' + esc(href) + '"><strong>' + esc(i.title) +
                    '</strong><span>' + esc(i.body) + '</span><small>' + esc(i.ago) + '</small></a>';
            }).join(''));
        }
        function load() { $.getJSON(listUrl).done(draw); }
        $('#spBellBtn').on('click', function () {
            if (!$('#spBellCount').hasClass('d-none')) {
                $.post(seenUrl, { _token: csrf }).done(function () { $('#spBellCount').addClass('d-none').text('0'); });
            }
        });
        load();
        setInterval(function () { if (!document.hidden) { load(); } }, 60000);
    });
</script>
@endauth
