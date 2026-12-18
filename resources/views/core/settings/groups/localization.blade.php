<x-card :title="__('Language & Format')" :subtitle="__('Defaults for everyone. Each user can still pick their own language.')">
    <div class="row">
        <x-form.select name="default_locale" :label="__('Default language')" :value="$s['localization.default_locale']" :options="['bn' => 'বাংলা (Bangla)', 'en' => 'English']" :tom="false" required class="col-md-6 mb-3" />
        <x-form.select name="date_format" :label="__('Date format')" :value="$s['localization.date_format']" :tom="false" required class="col-md-6 mb-3"
            :options="collect(['d M Y', 'd/m/Y', 'd-m-Y', 'Y-m-d'])->mapWithKeys(fn ($f) => [$f => now()->format($f)])->all()" />
    </div>
    <x-form.switch name="bangla_numerals" :label="__('Show numbers in Bangla digits (১২৩) when the language is Bangla')" :checked="(bool) old('bangla_numerals', $s['localization.bangla_numerals'])" />
    <x-form.switch name="show_english_alongside" :label="__('Show English next to Bangla page titles (e.g. গ্রাহক · Subscribers)')" :checked="(bool) old('show_english_alongside', $s['localization.show_english_alongside'])" class="form-check form-switch mb-0" />
</x-card>
