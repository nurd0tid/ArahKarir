<?php

namespace App\Http\Controllers\Member;

use App\Actions\Support\CreateSupportTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\CreateSupportTicketRequest;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberSupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $tickets = SupportTicket::query()->whereBelongsTo($user)->latest()->paginate(10);

        return view('member.support.index', ['title' => 'Bantuan', 'tickets' => $tickets]);
    }

    public function create(): View
    {
        return view('member.support.create', ['title' => 'Buat Tiket Bantuan']);
    }

    public function store(CreateSupportTicketRequest $request, CreateSupportTicket $create): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $ticket = $create->execute($user, $request->validated());

        return to_route('member.support.show', $ticket)->with('status', 'Tiket bantuan berhasil dibuat.');
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        abort_unless($ticket->user_id === $request->user()?->getKey(), 403);

        return view('member.support.show', ['title' => 'Detail Tiket', 'ticket' => $ticket]);
    }
}
