<x-app-layout :title="'Status Pengiriman - '.config('app.name')" active="status">
    <div id="courier-status-root" data-page="courier-status">
        @include('status.partials.content')
    </div>
</x-app-layout>
