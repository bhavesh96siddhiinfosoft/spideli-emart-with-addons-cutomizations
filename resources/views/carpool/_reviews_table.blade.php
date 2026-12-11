{{-- Carpool: reviews (carpool_reviews, removed ones excluded by the controller), on a ride page and on the customer's
     carpool card, as Poolmate shows them (no reviews menu). Needs $reviews, $users, $showTo. --}}
@php
    use App\Helpers\Carpool;
    $cpPermsR = json_decode(session('user_permissions') ?? '[]', true) ?: [];
@endphp
<div class="table-responsive">
    <table class="display nowrap table table-hover table-striped table-bordered event-datatable cp-reviews" width="100%" data-empty="{{ trans('lang.cp_no_reviews') }}">
        <thead><tr><th>{{ trans('lang.cp_from') }}</th>@if ($showTo)<th>{{ trans('lang.cp_to') }}</th>@endif<th>{{ trans('lang.cp_rating') }}</th><th>{{ trans('lang.cp_comment') }}</th><th>{{ trans('lang.cp_date') }}</th><th class="no-sort"></th></tr></thead>
        <tbody>
        @foreach ($reviews as $r)
            <tr>
                <td>{{ Carpool::personName($users[$r['fromId'] ?? ''] ?? null) }}</td>
                @if ($showTo)<td>{{ Carpool::personName($users[$r['toId'] ?? ''] ?? null) }}</td>@endif
                <td>{{ is_numeric($r['rating'] ?? null) ? str_repeat('★', (int)round($r['rating'])) . ' ' . $r['rating'] : '' }}</td>
                <td style="white-space:normal;max-width:360px">{{ is_string($r['comment'] ?? null) ? $r['comment'] : '' }}</td>
                <td data-order="{{ ($r['createdAt'] ?? null) instanceof DateTimeInterface ? $r['createdAt']->getTimestamp() : 0 }}">{{ Carpool::display($r['createdAt'] ?? null) }}</td>
                <td>@if (!empty($r['rideId']) && !$showTo && in_array('cp.rides', $cpPermsR))<a href="{{ route('cp.rides.show', $r['rideId']) }}" title="{{ trans('lang.cp_ride') }}" class="mr-2"><i class="mdi mdi-routes"></i></a>@endif
                    @if (in_array('cp.rides.edit', $cpPermsR))
                    <form method="POST" action="{{ route('cp.reviews.delete', $r['id']) }}" class="d-inline cp-confirm-form" data-confirm="{{ trans('lang.cp_review_remove_confirm') }}">@csrf
                        <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="{{ trans('lang.cp_remove') }}"><i class="mdi mdi-delete"></i></button></form>
                    @endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
