{{-- F5: the top of an Event Management list, as the Stores list: icon, title and counter, then the summary cards.
     Needs $icon (an image in public/images), $title, $count; optional $stats = [[value, label, image, bg class], ...]. --}}
<div class="admin-top-section">
    <div class="row">
        <div class="col-12">
            <div class="d-flex top-title-section pb-4 justify-content-between">
                <div class="d-flex top-title-left align-self-center">
                    <span class="icon mr-3"><img src="{{ asset('images/' . $icon) }}" alt=""></span>
                    <h3 class="mb-0">{{ $title }}</h3>
                    <span class="counter ml-3 total_count">{{ $count }}</span>
                </div>
            </div>
        </div>
    </div>
    @if (!empty($stats))
        <div class="row">
            <div class="col-12">
                <div class="card border">
                    <div class="card-body">
                        <div class="row">
                            @foreach ($stats as [$value, $label, $img, $bg])
                                <div class="col-md-{{ count($stats) >= 4 ? 3 : 12 / count($stats) }}">
                                    <div class="card card-box-with-icon {{ $bg }}">
                                        <div class="card-body d-flex justify-content-between align-items-center">
                                            <div class="card-box-with-content">
                                                <h4 class="text-dark-2 mb-1 h4">{!! $value !!}</h4>
                                                <p class="mb-0 small text-dark-2">{{ $label }}</p>
                                            </div>
                                            <span class="box-icon ab"><img src="{{ asset('images/' . $img) }}" alt=""></span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
