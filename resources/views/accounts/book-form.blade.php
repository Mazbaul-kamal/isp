<x-offcanvas-form :title="$book->exists ? __('Edit account book').' · '.$book->label() : __('Add account book')" :method="$book->exists ? 'PUT' : 'POST'"
    :action="$book->exists ? route('accounts.books.update', $book) : route('accounts.books.store')">
    @unless($book->method)
        <x-form.input name="name" :label="__('Account book')" :value="$book->name" maxlength="100" required />
    @endunless
    @unless($book->exists)
        <x-form.select name="type" :label="__('Type')" :tom="false" :options="['cash'=>__('Cash'),'bank'=>__('Bank'),'wallet'=>__('Wallet')]" required />
    @endunless
    <x-form.input name="opening_balance" :label="__('Opening balance')" type="number" step="0.01" :value="$book->opening_balance ?? 0" required />
</x-offcanvas-form>
