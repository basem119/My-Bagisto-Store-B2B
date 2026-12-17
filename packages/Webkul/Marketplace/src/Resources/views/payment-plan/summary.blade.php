{{--
    Read-only PayByCredit payment plan for an order (the historical snapshot
    in marketplace_payment_plans / marketplace_payment_installments).
    Renders nothing for orders without a plan (Paymob, Cash On Delivery, ...).

    $order               Bagisto order.
    $showInstallments    Show each installment's amount (admin and buyer).
                         Vendors get only the term, because installment
                         amounts cover the whole order, other vendors' items
                         included.
--}}
@php
    $paymentPlan = \Webkul\Marketplace\Models\PaymentPlan::query()
        ->with('installments')
        ->where('order_id', $order->id)
        ->first();

    $showInstallments = $showInstallments ?? true;
@endphp

@if ($paymentPlan)
    <div
        class="mt-2 grid gap-1 text-xs"
        data-marketplace-payment-plan
    >
        <p class="font-semibold">
            @lang('marketplace::app.payment-plan.title')
        </p>

        <p>
            @lang('marketplace::app.payment-plan.term', ['days' => $paymentPlan->approved_term_days])
            &middot;
            @lang('marketplace::app.payment-plan.installments-count', ['count' => $paymentPlan->installments->count()])
        </p>

        <p>
            @lang('marketplace::app.payment-plan.final-due', ['date' => $paymentPlan->due_date->format('d M Y')])
            &middot;
            @lang('marketplace::app.payment-plan.status', ['status' => trans('marketplace::app.payment-plan.statuses.'.$paymentPlan->status)])
        </p>

        @if ($showInstallments)
            <table class="mt-1 w-full text-left">
                <thead>
                    <tr>
                        <th class="pe-2 font-medium">#</th>
                        <th class="pe-2 font-medium">@lang('marketplace::app.payment-plan.amount')</th>
                        <th class="pe-2 font-medium">@lang('marketplace::app.payment-plan.paid')</th>
                        <th class="pe-2 font-medium">@lang('marketplace::app.payment-plan.due-date')</th>
                        <th class="font-medium">@lang('marketplace::app.payment-plan.installment-status')</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($paymentPlan->installments->sortBy('installment_number') as $installment)
                        <tr>
                            <td class="pe-2">{{ $installment->installment_number }}</td>
                            <td class="pe-2">{{ core()->formatBasePrice($installment->amount) }}</td>
                            <td class="pe-2">{{ core()->formatBasePrice($installment->paid_amount) }}</td>
                            <td class="pe-2">{{ $installment->due_date->format('d M Y') }}</td>
                            <td>@lang('marketplace::app.payment-plan.statuses.'.$installment->status)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endif
