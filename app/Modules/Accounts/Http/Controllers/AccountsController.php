<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\DataTables\BookDataTable;
use App\Modules\Accounts\DataTables\LedgerDataTable;
use App\Modules\Accounts\DataTables\ProfitDataTable;
use App\Modules\Accounts\Http\Requests\BookRequest;
use App\Modules\Accounts\Http\Requests\EntryRequest;
use App\Modules\Accounts\Models\Account;
use App\Modules\Accounts\Services\BookkeepingService;
use App\Modules\Network\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AccountsController extends Controller
{
    public function books(Request $request, BookDataTable $table): Response|View
    {
        return $table->respond($request) ?? view('accounts.books', ['table' => $table]);
    }

    public function ledger(Request $request, LedgerDataTable $table): Response|View
    {
        return $table->respond($request) ?? view('accounts.ledger', ['table' => $table]);
    }

    public function profit(Request $request, ProfitDataTable $table): Response|View
    {
        return $table->respond($request) ?? view('accounts.profit', ['table' => $table]);
    }

    public function createBook(): View
    {
        return view('accounts.book-form', ['book' => new Account]);
    }

    public function editBook(Account $book): View
    {
        return view('accounts.book-form', ['book' => $book]);
    }

    public function updateBook(BookRequest $request, Account $book): JsonResponse|RedirectResponse
    {
        $book->update($request->validated());

        return $this->done($request, __('Changes saved.'), route('accounts.books'));
    }

    public function storeBook(BookRequest $request): JsonResponse|RedirectResponse
    {
        Account::query()->create($request->validated());

        return $this->done($request, __('Account book added.'), route('accounts.books'));
    }

    public function createEntry(): View
    {
        return view('accounts.entry-form', ['books' => Account::options(), 'zones' => Zone::treeOptions(),
            'categories' => DB::table('expense_categories')->orderBy('name')->pluck('name')]);
    }

    public function storeEntry(EntryRequest $request, BookkeepingService $books): JsonResponse|RedirectResponse
    {
        $books->enter($request->validated());

        return $this->done($request, __('Transaction recorded.'), route('accounts.ledger'));
    }
}
