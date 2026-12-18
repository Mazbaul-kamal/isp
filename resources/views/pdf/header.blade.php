{{-- Client letterhead for every PDF: logo, company name, contacts, document header line. --}}
@php
    $logo = setting('general.logo_light');
    $logoPath = $logo ? Storage::disk('public')->path($logo) : null;
@endphp
<table width="100%" style="border-bottom: 2px solid #0B7A5A; padding-bottom: 6px; margin-bottom: 12px;">
    <tr>
        <td width="60%" style="vertical-align: middle;">
            @if ($logoPath && is_file($logoPath))
                <img src="{{ $logoPath }}" height="40">
            @endif
            <div style="font-size: 15pt; font-weight: bold; color: #0f172a;">{{ setting('general.company_name') }}</div>
            @if (setting('general.company_name_bn'))
                <div style="font-size: 11pt;">{{ setting('general.company_name_bn') }}</div>
            @endif
        </td>
        <td width="40%" style="text-align: right; font-size: 8.5pt; color: #475569; vertical-align: middle;">
            @if (setting('general.address')) {{ setting('general.address') }}<br>@endif
            @if (setting('general.phone')) {{ setting('general.phone') }}@endif
            @if (setting('general.email')) · {{ setting('general.email') }}@endif
            @if (setting('general.document_header'))<br>{{ setting('general.document_header') }}@endif
            @if (setting('general.btrc_license_number'))<br>BTRC: {{ setting('general.btrc_license_type') }} {{ setting('general.btrc_license_number') }}@endif
        </td>
    </tr>
</table>
