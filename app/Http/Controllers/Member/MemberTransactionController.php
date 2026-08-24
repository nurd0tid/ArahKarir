<?php

namespace App\Http\Controllers\Member;

use App\Actions\Commerce\CreatePayment;
use App\Exceptions\CommerceOperationException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\Commerce\MemberCommercePresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberTransactionController extends Controller
{
    public function index(Request $request, MemberCommercePresenter $commerce): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return view('member.transactions.index', [
            'title' => 'Riwayat Transaksi',
            'orders' => $commerce->orders($user),
        ]);
    }

    public function retry(Request $request, Order $order, CreatePayment $payments): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        try {
            $payment = $payments->execute($user, $order);
        } catch (CommerceOperationException $exception) {
            return back()->withErrors(['payment' => $exception->getMessage()]);
        }

        if ($payment->provider === 'duitku' && $this->isTrustedDuitkuCheckout((string) $payment->checkout_reference)) {
            return redirect()->away((string) $payment->checkout_reference);
        }

        return back()->with([
            'toast_type' => 'success',
            'toast_message' => 'Sesi pembayaran tersedia kembali. Aktivasi tetap menunggu webhook terverifikasi.',
            'payment_reference' => $payment->checkout_reference,
        ]);
    }

    private function isTrustedDuitkuCheckout(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return parse_url($url, PHP_URL_SCHEME) === 'https'
            && is_string($host)
            && ($host === 'duitku.com' || str_ends_with($host, '.duitku.com'));
    }
}
