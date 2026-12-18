@php $toggleable = $modules->toggleable(); @endphp
<x-card :title="__('Modules')" :subtitle="__('Switch off modules you do not use. Their menus and pages are hidden; no data is deleted.')">
    @forelse ($toggleable as $key => $module)
        <x-form.switch name="enabled[]" :value="$key" :label="__($module['name'])" :checked="$modules->isEnabled($key)" :help="__($module['description'] ?? '')" />
    @empty
        <x-empty-state icon="grid" :title="__('All installed modules are part of the core')" :text="__('More modules appear here as they are installed.')" />
    @endforelse
</x-card>
