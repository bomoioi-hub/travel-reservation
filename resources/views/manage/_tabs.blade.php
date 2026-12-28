<ul class="nav nav-tabs mb-4">
    @foreach (['flights' => 'Penerbangan', 'hotels' => 'Hotel', 'tours' => 'Tur'] as $product => $label)
        @can("{$product}.manage")
            <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs("manage.{$product}.*")]) href="{{ route("manage.{$product}.index") }}">{{ $label }}</a></li>
        @endcan
    @endforeach
</ul>
