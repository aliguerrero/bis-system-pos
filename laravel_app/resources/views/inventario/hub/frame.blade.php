@extends(request()->boolean('embed') ? 'layouts.embed' : 'layouts.app')

@section('content_class', 'inventario-hub-embed-content')

@section('content')
<section class="inventario-hub-frame-shell">
    {!! $tabContent !!}
</section>
@endsection
