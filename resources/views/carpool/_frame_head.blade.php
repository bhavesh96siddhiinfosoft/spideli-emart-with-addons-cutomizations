{{-- Carpool lists in the panel's list frame (user, 11 Dec, D29: as the Vehicle Make page): the icon, the title and the count badge
     above the card. Needs $title, $count; optional $img (an images/ file) or $ri (a Remix icon), $countId. --}}
<div class="admin-top-section">
    <div class="row">
        <div class="col-12">
            <div class="d-flex top-title-section pb-4 justify-content-between">
                <div class="d-flex top-title-left align-self-center">
                    <span class="icon mr-3">@if (!empty($ri))<i class="{{ $ri }}" style="font-size:26px;color:var(--admin-panel-color, #ff683a)"></i>@else<img src="{{ asset($img ?? 'images/car.png') }}" alt="">@endif</span>
                    <h3 class="mb-0">{{ $title }}</h3>
                    <span class="counter ml-3 total_count" id="{{ $countId ?? 'cp_count' }}">{{ $count }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
