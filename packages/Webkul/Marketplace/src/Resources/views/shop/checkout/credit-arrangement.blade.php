{{--
    PayByCredit payment arrangement panel. Rendered by Bagisto's own
    `bagisto.shop.checkout.onepage.payment_methods.after` hook, i.e. inside the
    v-checkout template, so `selectedPaymentMethod` and `cart` are in scope.
    Shown only while PayByCredit is the chosen method. Every option comes from
    the server (company payment policy); the choice is validated server-side.
--}}
<v-marketplace-credit-arrangement
    v-if="(selectedPaymentMethod || cart?.payment_method) == 'paybycredit'"
></v-marketplace-credit-arrangement>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-marketplace-credit-arrangement-template"
    >
        <div
            class="mb-7 rounded-xl border border-zinc-200 p-5 max-md:mb-4 max-md:p-4"
            data-marketplace-credit-arrangement
        >
            <h3 class="text-lg font-medium max-md:text-base">
                @lang('marketplace::app.shop.checkout.credit-arrangement.title')
            </h3>

            <p
                class="mt-3 text-sm text-zinc-500"
                v-if="isLoading"
            >
                @lang('marketplace::app.shop.checkout.credit-arrangement.loading')
            </p>

            <template v-else-if="options">
                <div class="mt-4 flex flex-col gap-4">
                    <!-- Full Payment -->
                    <label class="flex cursor-pointer items-start gap-3">
                        <input
                            type="radio"
                            name="marketplace_credit_arrangement"
                            value="full_payment"
                            v-model="arrangement"
                            @change="save"
                        >

                        <span>
                            <span class="block text-sm font-semibold">
                                @lang('marketplace::app.shop.checkout.credit-arrangement.full-payment')
                            </span>

                            <span class="block text-xs text-zinc-500">
                                @{{ fullPaymentHint }}
                            </span>
                        </span>
                    </label>

                    <!-- Payment Terms -->
                    <label
                        class="flex cursor-pointer items-start gap-3"
                        v-if="options.payment_terms.available"
                    >
                        <input
                            type="radio"
                            name="marketplace_credit_arrangement"
                            value="payment_terms"
                            v-model="arrangement"
                            @change="save"
                        >

                        <span>
                            <span class="block text-sm font-semibold">
                                @lang('marketplace::app.shop.checkout.credit-arrangement.payment-terms')
                            </span>

                            <span class="block text-xs text-zinc-500">
                                @lang('marketplace::app.shop.checkout.credit-arrangement.payment-terms-hint')
                            </span>
                        </span>
                    </label>

                    <div
                        class="flex flex-wrap gap-4 ltr:pl-7 rtl:pr-7"
                        v-if="arrangement == 'payment_terms'"
                    >
                        <label class="flex flex-col gap-1 text-sm">
                            @lang('marketplace::app.shop.checkout.credit-arrangement.term')

                            <select
                                class="rounded-lg border border-zinc-200 px-3 py-2 text-sm"
                                name="marketplace_credit_term_days"
                                v-model.number="termDays"
                                @change="save"
                            >
                                <option
                                    v-for="days in options.payment_terms.term_days"
                                    :value="days"
                                    v-text="dayLabel(days)"
                                >
                                </option>
                            </select>
                        </label>

                        <label class="flex flex-col gap-1 text-sm">
                            @lang('marketplace::app.shop.checkout.credit-arrangement.installments')

                            <select
                                class="rounded-lg border border-zinc-200 px-3 py-2 text-sm"
                                name="marketplace_credit_installments"
                                v-model.number="installments"
                                @change="save"
                            >
                                <option
                                    v-for="count in options.payment_terms.installments"
                                    :value="count"
                                    v-text="count"
                                >
                                </option>
                            </select>
                        </label>
                    </div>
                </div>

                <p
                    class="mt-3 text-xs text-green-700"
                    v-if="saved && ! errorMessage"
                >
                    @lang('marketplace::app.shop.checkout.credit-arrangement.saved')
                </p>
            </template>

            <p
                class="mt-3 text-sm text-red-500"
                v-if="errorMessage"
                v-text="errorMessage"
            >
            </p>
        </div>
    </script>

    <script type="module">
        app.component('v-marketplace-credit-arrangement', {
            template: '#v-marketplace-credit-arrangement-template',

            data() {
                return {
                    isLoading: true,

                    options: null,

                    arrangement: 'full_payment',

                    termDays: null,

                    installments: 1,

                    saved: false,

                    errorMessage: null,
                };
            },

            computed: {
                fullPaymentHint() {
                    return @json(trans('marketplace::app.shop.checkout.credit-arrangement.full-payment-hint'))
                        .replace(':days', this.options?.full_payment?.term_days ?? '');
                },
            },

            mounted() {
                this.load();
            },

            methods: {
                load() {
                    this.$axios.get("{{ route('marketplace.shop.checkout.credit-arrangement.show') }}")
                        .then(response => {
                            this.options = response.data.options;

                            const selection = response.data.selection;

                            const terms = this.options.payment_terms;

                            this.termDays = terms.term_days[terms.term_days.length - 1] ?? null;

                            this.installments = terms.installments[0] ?? 1;

                            if (selection) {
                                this.arrangement = selection.arrangement;

                                if (selection.arrangement == 'payment_terms') {
                                    this.termDays = selection.term_days;

                                    this.installments = selection.installments;
                                }

                                this.saved = true;
                            } else {
                                /**
                                 * Default to Full Payment so the order can be placed; the
                                 * server still validates it against the company policy.
                                 */
                                this.save();
                            }
                        })
                        .catch(error => {
                            this.errorMessage = error.response?.data?.message ?? null;
                        })
                        .finally(() => {
                            this.isLoading = false;
                        });
                },

                save() {
                    this.saved = false;

                    this.errorMessage = null;

                    this.$axios.post("{{ route('marketplace.shop.checkout.credit-arrangement.store') }}", {
                            arrangement: this.arrangement,
                            term_days: this.arrangement == 'payment_terms' ? this.termDays : null,
                            installments: this.arrangement == 'payment_terms' ? this.installments : null,
                        })
                        .then(() => {
                            this.saved = true;
                        })
                        .catch(error => {
                            this.errorMessage = error.response?.data?.message ?? null;
                        });
                },

                dayLabel(days) {
                    return @json(trans('marketplace::app.shop.checkout.credit-arrangement.days')).replace(':days', days);
                },
            },
        });
    </script>
@endPushOnce
