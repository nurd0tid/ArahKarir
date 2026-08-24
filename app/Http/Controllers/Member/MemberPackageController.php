<?php

namespace App\Http\Controllers\Member;

use App\Actions\Commerce\CreateOrder;
use App\Actions\Commerce\CreatePayment;
use App\Exceptions\CommerceOperationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\PurchasePlanRequest;
use App\Models\Plan;
use App\Models\User;
use App\Services\Commerce\MemberCommercePresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class MemberPackageController extends Controller
{
    public function index(Request $request, MemberCommercePresenter $commerce): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return view('member.packages.index', [
            'title' => 'Paket Belajar',
            'plans' => $commerce->plans($user),
        ]);
    }

    public function purchase(PurchasePlanRequest $request, Plan $plan, CreateOrder $orders, CreatePayment $payments): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        try {
            $order = $orders->execute($user, (string) $plan->public_id, $request->string('idempotency_key')->toString());
            $payment = $payments->execute($user, $order);
        } catch (CommerceOperationException $exception) {
            return back()->withErrors(['purchase' => $exception->getMessage()]);
        }

        if ($payment->provider === 'duitku' && $this->isTrustedDuitkuCheckout((string) $payment->checkout_reference)) {
            return redirect()->away((string) $payment->checkout_reference);
        }

        return to_route('member.transactions.index')->with([
            'toast_type' => 'success',
            'toast_message' => 'Order dibuat. Status akses menunggu webhook pembayaran terverifikasi.',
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
