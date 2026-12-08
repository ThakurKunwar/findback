<x-layouts.admin title="Settings" section="settings">
    <x-ui.page-header title="Settings" subtitle="Change how matching, reports and claims behave. No deploy needed." />

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf @method('PUT')
        @foreach ($groups as $group => $settings)
            <x-ui.card>
                <h2 class="text-lg font-semibold">{{ $group }}</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    @foreach ($settings as $setting)
                        @php($field = str_replace('.', '_', $setting['key']))
                        <x-ui.input :name="$field" type="number" :label="$setting['label']" :value="old($field, $setting['value'])" :hint="$setting['hint'].' ('.$setting['min'].' to '.$setting['max'].')'" min="{{ $setting['min'] }}" max="{{ $setting['max'] }}" required />
                    @endforeach
                </div>
            </x-ui.card>
        @endforeach
        <div><x-ui.button size="lg">Save settings</x-ui.button></div>
    </form>
</x-layouts.admin>
