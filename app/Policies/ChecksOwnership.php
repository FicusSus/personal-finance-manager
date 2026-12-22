<?php

namespace App\Policies;

use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Auth\Access\Response;

trait ChecksOwnership
{
    /** Answers with 404 rather than 403, so ids of other users' records cannot be probed. */
    private function owns(User $user, Category|Transaction|Budget $record): Response
    {
        return $record->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
