<?php

namespace App\Policies;

use App\Models\Budget;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class BudgetPolicy
{
    use ChecksOwnership;

    public function view(User $user, Budget $budget): Response
    {
        return $this->owns($user, $budget);
    }

    public function update(User $user, Budget $budget): Response
    {
        return $this->owns($user, $budget);
    }

    public function delete(User $user, Budget $budget): Response
    {
        return $this->owns($user, $budget);
    }
}
