<?php

namespace App\Livewire;

use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class LoanDetailPage extends Component
{
    public $uuid;

    public function mount($uuid)
    {
        $this->uuid = $uuid;
    }

    public function render()
    {
        $userId = Auth::id();
        $loan = Loan::with('user')->whereUuid($this->uuid)->where('user_id', $userId)->firstOrFail();
        $loan_items = LoanItem::with('koleksi')->where('loan_id', $loan->id)->get();

        return view('livewire.loan-detail-page', [
            'loan_items' => $loan_items,
            'loan' => $loan,
        ]);
    }
}
