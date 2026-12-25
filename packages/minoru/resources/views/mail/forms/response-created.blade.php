<x-mail::message>
# New response: {{ $title }}

@foreach ($rows as $row)
**{{ $row['label'] }}**

@if (! empty($row['url']))
[{{ $row['value'] }}]({{ $row['url'] }})
@else
{{ $row['value'] }}
@endif

@endforeach

Thanks,<br>
{{ config('minoru.branding.site_name', config('app.name')) }}
</x-mail::message>
