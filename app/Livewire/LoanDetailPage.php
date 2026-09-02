<?php

namespace App\Livewire;

use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class LoanDetailPage extends Component
{
    public $loan_id;

    public function mount($loan_id)
    {
        $this->loan_id = $loan_id;
    }

    public function render()
    {
        $userId = Auth::id();
        $loan = Loan::with('user')->where('id', $this->loan_id)->where('user_id', $userId)->firstOrFail();
        $loan_items = LoanItem::with('koleksi')->where('loan_id', $this->loan_id)->get();

        return view('livewire.loan-detail-page', [
            'loan_items' => $loan_items,
            'loan' => $loan,
        ]);
    }
}

