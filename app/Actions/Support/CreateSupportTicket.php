<?php

namespace App\Actions\Support;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateSupportTicket
{
    /** @param array{category:string,subject:string,message:string} $data */
    public function execute(User $user, array $data): SupportTicket
    {
        return DB::transaction(fn (): SupportTicket => SupportTicket::query()->create([
            'user_id' => $user->getKey(),
            'category' => $data['category'],
            'subject' => trim($data['subject']),
            'message' => trim($data['message']),
            'status' => 'open',
            'priority' => 'normal',
        ]));
    }
}
