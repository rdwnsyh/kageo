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
        $latest_loan = Loan::with('user')->where('user_id', $userId)->latest()->first();
        $loan_items = LoanItem::with('koleksi')->where('loan_id', $this->loan_id)->get();
        $loan = Loan::where('id', $this->loan_id)->first();
        return view('livewire.loan-detail-page', [
            'loan_items' => $loan_items,
            'loan' => $loan,
            'my_loan' => $latest_loan,
        ]);
    }
}
