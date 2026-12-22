<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TransactionPolicy
{
    use ChecksOwnership;

    public function view(User $user, Transaction $transaction): Response
    {
        return $this->owns($user, $transaction);
    }

    public function update(User $user, Transaction $transaction): Response
    {
        return $this->owns($user, $transaction);
    }

    public function delete(User $user, Transaction $transaction): Response
    {
        return $this->owns($user, $transaction);
    }
}
