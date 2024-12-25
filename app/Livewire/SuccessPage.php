<?php

namespace App\Livewire;

use App\Models\Loan;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class SuccessPage extends Component
{

    public function render()
    {
        $userId = Auth::id();
        $latest_loan = Loan::with('user')->where('user_id', $userId)->latest()->first();
        return view('livewire.success-page', [
            'loan' => $latest_loan,
        ]);
    }
}
