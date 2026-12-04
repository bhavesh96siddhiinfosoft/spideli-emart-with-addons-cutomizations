                <ul class="nav nav-tabs mb-3">
                    <li class="nav-item"><a class="nav-link {{ ($tab ?? '') === 'app' ? '' : 'active' }}" href="{{ route('system-log') }}">{{ __('Admin panel') }}</a></li>
                    <li class="nav-item"><a class="nav-link {{ ($tab ?? '') === 'app' ? 'active' : '' }}" href="{{ route('system-log', ['tab' => 'app']) }}">{{ __('Users (apps and panels)') }}</a></li>
                </ul>
