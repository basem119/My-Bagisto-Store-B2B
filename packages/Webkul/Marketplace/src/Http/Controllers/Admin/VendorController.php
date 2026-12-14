<?php

namespace Webkul\Marketplace\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Marketplace\Exceptions\VendorMembershipException;
use Webkul\Marketplace\Http\Requests\VendorStatusActionRequest;
use Webkul\Marketplace\Models\Vendor;
use Webkul\Marketplace\Repositories\VendorRepository;
use Webkul\Marketplace\Services\VendorMembershipService;
use Webkul\Marketplace\Services\VendorOperatorService;
use Webkul\Marketplace\Services\VendorService;
use Webkul\User\Models\Admin;

/**
 * Platform-admin vendor lifecycle management. All status changes go through
 * VendorService — this controller never writes `vendors.status` directly.
 */
class VendorController extends Controller
{
    public function __construct(
        protected VendorRepository $vendorRepository,
        protected VendorService $vendorService,
        protected VendorMembershipService $membershipService,
        protected VendorOperatorService $operatorService,
    ) {}

    public function index(): View
    {
        return view('marketplace::admin.vendors.index', [
            'vendors' => $this->vendorRepository->paginate(20),
        ]);
    }

    public function view(Vendor $vendor): View
    {
        return view('marketplace::admin.vendors.view', [
            'vendor' => $vendor,
            'members' => $this->membershipService->listMembers($vendor),
            'statusHistories' => $vendor->statusHistories()->latest()->get(),
            'operators' => $vendor->operators()->with('admin')->get(),
            'ownedProductCount' => $vendor->products()->count(),
        ]);
    }

    public function approve(VendorStatusActionRequest $request, Vendor $vendor)
    {
        $this->vendorService->approve($vendor, $this->currentAdminId(), $request->validated('note'));

        return redirect()->route('marketplace.admin.vendors.view', $vendor->id)->with('success', 'Vendor approved.');
    }

    public function reject(VendorStatusActionRequest $request, Vendor $vendor)
    {
        $this->vendorService->reject($vendor, $this->currentAdminId(), $request->validated('note'));

        return redirect()->route('marketplace.admin.vendors.view', $vendor->id)->with('success', 'Vendor rejected.');
    }

    public function suspend(VendorStatusActionRequest $request, Vendor $vendor)
    {
        $this->vendorService->suspend($vendor, $this->currentAdminId(), $request->validated('note'));

        return redirect()->route('marketplace.admin.vendors.view', $vendor->id)->with('success', 'Vendor suspended.');
    }

    public function reactivate(VendorStatusActionRequest $request, Vendor $vendor)
    {
        $this->vendorService->reactivate($vendor, $this->currentAdminId(), $request->validated('note'));

        return redirect()->route('marketplace.admin.vendors.view', $vendor->id)->with('success', 'Vendor reactivated.');
    }

    public function updateCommissionRate(Request $request, Vendor $vendor)
    {
        $data = $request->validate([
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $vendor->update([
            'commission_rate' => $data['commission_rate'] ?? null,
        ]);

        return redirect()->route('marketplace.admin.vendors.view', $vendor->id)
            ->with('success', trans('marketplace::app.admin.vendors.view.commission-rate-updated'));
    }

    /**
     * Link an existing Bagisto admin account to this vendor as a product
     * console operator (see VendorOperatorService).
     */
    public function linkOperator(Request $request, Vendor $vendor)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'exists:admins,email'],
        ]);

        try {
            $this->operatorService->link($vendor, Admin::query()->where('email', $data['email'])->firstOrFail(), $this->currentAdminId());
        } catch (VendorMembershipException $e) {
            return redirect()->route('marketplace.admin.vendors.view', $vendor->id)->with('error', $e->getMessage());
        }

        return redirect()->route('marketplace.admin.vendors.view', $vendor->id)
            ->with('success', trans('marketplace::app.admin.vendors.view.operator-linked'));
    }

    public function unlinkOperator(Vendor $vendor, int $adminId)
    {
        try {
            $this->operatorService->unlink($vendor, Admin::query()->findOrFail($adminId));
        } catch (VendorMembershipException $e) {
            return redirect()->route('marketplace.admin.vendors.view', $vendor->id)->with('error', $e->getMessage());
        }

        return redirect()->route('marketplace.admin.vendors.view', $vendor->id)
            ->with('success', trans('marketplace::app.admin.vendors.view.operator-unlinked'));
    }

    protected function currentAdminId(): ?int
    {
        return auth()->guard('admin')->id();
    }
}
