<?php

namespace App\Livewire;

use App\Models\Loan;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class MyLoanPage extends Component
{
    use WithPagination;

    public function render()
    {
        $userId = Auth::id();
        $my_loans = Loan::where('user_id', $userId)->latest()->paginate(10);
        return view('livewire.my-loan-page', [
            'loans' => $my_loans,
        ]);
    }
}
