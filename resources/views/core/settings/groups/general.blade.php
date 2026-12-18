<x-card :title="__('Company')" :subtitle="__('Shown to your staff and customers, and on invoices and receipts.')" class="mb-4">
    <div class="row">
        <x-form.input name="company_name" :label="__('Company name (English)')" :value="$s['general.company_name']" required class="col-md-6 mb-3" />
        <x-form.input name="company_name_bn" :label="__('Company name (Bangla)')" :value="$s['general.company_name_bn']" class="col-md-6 mb-3" />
        <x-form.input name="tagline" :label="__('Tagline')" :value="$s['general.tagline']" class="col-12 mb-3" />
        <x-form.input name="phone" :label="__('Hotline / mobile')" :value="$s['general.phone']" placeholder="01XXXXXXXXX" class="col-md-4 mb-3" />
        <x-form.input name="email" type="email" :label="__('Email')" :value="$s['general.email']" class="col-md-4 mb-3" />
        <x-form.input name="website" type="url" :label="__('Website')" :value="$s['general.website']" placeholder="https://" class="col-md-4 mb-3" />
        <x-form.textarea name="address" :label="__('Office address')" :value="$s['general.address']" rows="2" class="col-12 mb-3" />
        <x-form.textarea name="document_header" :label="__('Document header')" :value="$s['general.document_header']" rows="2" class="col-12 mb-0"
            :help="__('Extra line printed under the company name on invoices and receipts (e.g. licence, VAT number).')" />
    </div>
</x-card>

<x-card :title="__('Logo')" :subtitle="__('PNG, JPG, WebP or SVG, up to 1 MB. Use a transparent background.')" class="mb-4">
    <div class="row g-4">
        @foreach (['logo_light' => __('Logo for light background'), 'logo_dark' => __('Logo for dark background')] as $key => $label)
            <div class="col-md-6">
                <div class="logo-preview mb-2 {{ $key === 'logo_dark' ? 'on-dark' : '' }}">
                    <img src="{{ $s['general.'.$key] ? Storage::disk('public')->url($s['general.'.$key]) : '' }}" alt="" id="prev-{{ $key }}" class="{{ $s['general.'.$key] ? '' : 'd-none' }}">
                    @unless ($s['general.'.$key])
                        <span class="text-body-tertiary small" id="none-{{ $key }}">{{ __('No logo') }}</span>
                    @endunless
                </div>
                <x-form.input :name="$key" type="file" :label="$label" accept="image/*" :data-preview="'#prev-'.$key" class="mb-1" />
                @if ($s['general.'.$key])
                    <button type="submit" form="remove-{{ $key }}" class="btn btn-link btn-sm text-danger p-0">{{ __('Remove logo') }}</button>
                @endif
            </div>
        @endforeach
    </div>
</x-card>

<x-card :title="__('BTRC licence')" :subtitle="__('Printed on documents where required.')">
    <div class="row">
        <x-form.select name="btrc_license_type" :label="__('Licence type')" :value="$s['general.btrc_license_type']" :placeholder="__('Select')" :tom="false"
            :options="['Nationwide ISP' => __('Nationwide ISP'), 'Divisional ISP' => __('Divisional ISP'), 'District ISP' => __('District ISP'), 'Upazila/Thana ISP' => __('Upazila/Thana ISP')]" class="col-md-6 mb-0" />
        <x-form.input name="btrc_license_number" :label="__('Licence number')" :value="$s['general.btrc_license_number']" class="col-md-6 mb-0" />
    </div>
</x-card>

@push('scripts')
    @foreach (['logo_light', 'logo_dark'] as $key)
        @if ($s['general.'.$key])
            <form id="remove-{{ $key }}" method="POST" action="{{ route('settings.logo.remove', $key) }}" data-confirm="{{ __('Remove this logo?') }}" class="d-none">
                @csrf @method('DELETE')
            </form>
        @endif
    @endforeach
@endpush
