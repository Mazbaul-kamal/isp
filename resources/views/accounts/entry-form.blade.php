<x-offcanvas-form :title="__('Record transaction')" :action="route('accounts.ledger.store')" x-data="{ kind: 'expense' }">
    <input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    <x-form.select name="type" :label="__('Type')" :tom="false" x-model="kind" :options="['expense'=>__('Expense'),'income'=>__('Income'),'transfer'=>__('Transfer')]" required />
    <x-form.select name="account_id" :label="__('Account book')" :options="$books" :placeholder="__('Select')" required />
    <div x-show="kind === 'transfer'" x-cloak>
        <x-form.select name="destination_id" :label="__('Destination book')" :options="$books" :placeholder="__('Select')" required />
    </div>
    <div x-show="kind !== 'transfer'">
        <x-form.input name="category" :label="__('Category')" list="entry-categories" maxlength="100" required />
        <datalist id="entry-categories">
            @foreach($categories as $category)
                <option value="{{ $category }}">{{ \App\Modules\Accounts\Models\AccountTransaction::categoryLabel($category) }}</option>
            @endforeach
        </datalist>
        <x-form.select name="zone_id" :label="__('Zone')" :options="$zones" :placeholder="__('Unassigned')" />
    </div>
    <x-form.input name="amount" type="number" min="0.01" step="0.01" :label="__('Amount')" required />
    <x-form.input name="date" type="date" :value="today()->toDateString()" :label="__('Date')" required />
    <x-form.input name="reference" :label="__('Reference')" maxlength="255" />
</x-offcanvas-form>
