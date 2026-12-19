<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\VendorOutlet;
use App\Services\AdminSummaryService;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    protected $adminSummaryService;

    // Shared AdminSummaryService.php - supplies the 4 top KPI cards in admin/panel-overview.blade
    public function __construct(AdminSummaryService $adminSummaryService)
    {
        $this->adminSummaryService = $adminSummaryService;
    }

    // Connected view: admin/users.blade.php
    public function users()
    {
        // this function is called when user click "Users" tab or submits Search/Filters in admin/users.blade, referring to web.php GET (/admin/users)
        // it loads paginated users (filtered by search/role/status and sorted) and active consumers, then opens admin/users.blade (in the return view below)

        $summaryStatistics = $this->adminSummaryService->getSummaryStatistics();
        $searchTerm = request('search');                            // search from "name=search" in admin/users.blade
        $selectedRole = $this->normalizeRoleFilter(request('role'));    //normalizeRoleFilter() = allows only valid role filter values from the Role dropdown in admin/users.blade
        $selectedStatus = $this->normalizeStatusFilter(request('status'));
        $selectedSort = $this->normalizeSortOption(request('sort'));

        // specifically for admin/users.blade (line 52). bcs we need user to hold vendorOutlet if they have one for that blade section
        $userQuery = User::with('vendorOutlet');                    // with('vendorOutlet') = after finding all users, also show their vendorOutlet (Vendor) ONLY IF they have one

        // % for similarity search, like a "contains" search
        if ($searchTerm) {
            $userQuery->where(function ($query) use ($searchTerm) {
                $query->where('name', 'like', '%' . $searchTerm . '%')
                    ->orWhere('email', 'like', '%' . $searchTerm . '%')
                    ->orWhere('role', 'like', '%' . $searchTerm . '%');
            });
        }

        if ($selectedRole) {
            $userQuery->where('role', $selectedRole);
        }

        if ($selectedStatus === 'active') {
            $userQuery->where('is_blocked', false);
        }

        if ($selectedStatus === 'blocked') {
            $userQuery->where('is_blocked', true);
        }

        if ($selectedSort === 'name_desc') {
            $userQuery->orderByDesc('name');
        } elseif ($selectedSort === 'latest') {
            $userQuery->orderByDesc('created_at');
        } elseif ($selectedSort === 'oldest') {
            $userQuery->orderBy('created_at');
        } else {
            $userQuery->orderBy('name');
        }

        // withQueryString() = keeps active search, filters, and sort when changing pages
        $users = $userQuery->paginate(10)->withQueryString();

        // Autofill Consumer Email when admin clicks "Make Vendor" on Users table
        $selectedConsumerEmail = request('promote_email');

        // Standardized location options for the Grant Vendor Access dropdown
        $outletLocations = ['UPTEN', 'IOI City Mall', 'Bandar Baru Bangi', 'Seri Kembangan', 'Putrajaya', 'Others'];

        return view('admin.users', [
            'summaryStatistics' => $summaryStatistics,
            'users' => $users,
            'selectedConsumerEmail' => $selectedConsumerEmail,
            'outletLocations' => $outletLocations,
            'searchTerm' => $searchTerm,
            'selectedRole' => $selectedRole,
            'selectedStatus' => $selectedStatus,
            'selectedSort' => $selectedSort,
        ]);
    }

    // Allows only valid role filter values from the Role dropdown
    private function normalizeRoleFilter($requestedRole)    // $requestedRole is from the request('role') in the users() function above, which is from the Role dropdown in admin/users.blade
    {
        $allowedRoles = ['consumer', 'vendor', 'admin'];

        if (in_array($requestedRole, $allowedRoles, true)) {
            return $requestedRole;
        }

        return null;
    }

    // Allows only valid status filter values from the Status dropdown
    private function normalizeStatusFilter($requestedStatus)
    {
        $allowedStatuses = ['active', 'blocked'];

        if (in_array($requestedStatus, $allowedStatuses, true)) {
            return $requestedStatus;
        }

        return null;
    }

    // Allows only valid sort choices from the Sort dropdown (defaults to Name A-Z)
    private function normalizeSortOption($requestedSort)
    {
        $allowedSorts = ['name_asc', 'name_desc', 'latest', 'oldest'];

        if (in_array($requestedSort, $allowedSorts, true)) {
            return $requestedSort;
        }

        return 'name_asc';
    }

    // Function is called when admin click "Block" in admin/users.blade, refer to web.php GET (/admin/users/{user}/confirm-block)
    // Shows a warning and double-confirmation page before submitting to toggleUserBlock()
    public function confirmBlock(Request $request, User $user)
    {
        if ($user->role === 'admin') {
            return redirect()->route('admin.users')->with('error', 'Admin accounts cannot be blocked.');
        }

        // if user is already blocked authentication
        if ($user->is_blocked) {
            return redirect()->route('admin.users')->with('error', $user->name . ' is already blocked.');
        }

        $user->load('vendorOutlet');
        $summaryStatistics = $this->adminSummaryService->getSummaryStatistics();
        $returnQuery = [];

        if ($request->filled('search')) {
            $returnQuery['search'] = $request->input('search');
        }

        $normalizedRole = $this->normalizeRoleFilter($request->input('role'));
        if ($normalizedRole) {
            $returnQuery['role'] = $normalizedRole;
        }

        $normalizedStatus = $this->normalizeStatusFilter($request->input('status'));
        if ($normalizedStatus) {
            $returnQuery['status'] = $normalizedStatus;
        }

        if ($request->filled('sort')) {
            $normalizedSort = $this->normalizeSortOption($request->input('sort'));
            if ($normalizedSort !== 'name_asc') {
                $returnQuery['sort'] = $normalizedSort;
            }
        }

        if ($request->filled('page') && is_numeric($request->input('page')) && (int) $request->input('page') > 1) {
            $returnQuery['page'] = (int) $request->input('page');
        }

        return view('admin.confirm-block', [
            'summaryStatistics' => $summaryStatistics,
            'targetUser' => $user,
            'returnUrl' => route('admin.users', $returnQuery),
        ]);
    }

    // function is called when admin confirms blocking in admin/confirm-block.blade or clicks "Unblock" in admin/users.blade and it refer to web.php PATCH then opens this function
    // e.g; "block" button clicked, it will change/toggle current user is_blocked status
    public function toggleUserBlock(Request $request, User $user)
    {
        if ($user->role === 'admin') {
            return back()->with('error', 'Admin accounts cannot be blocked.');
        }

        // Confirmation Block: need to clicked "Agree" to proceed
        if (!$user->is_blocked) {
            $request->validate([
                'confirm_block' => ['accepted'],
            ], [
                'confirm_block.accepted' => 'Please tick the confirmation box before blocking ' . $user->name . '.',
            ]);
        }

        // NOT(user is blocked) || REFER EXAMPLE ABOVE
        $newBlockedStatus = !$user->is_blocked; // is_blocked uses boolean on DB

        $user->update([
            'is_blocked' => $newBlockedStatus,
        ]);

        // web.php refer to User ID, so it automatically detect which user opened the page
        if ($newBlockedStatus) {
            return redirect()->route('admin.users')->with('success', $user->name . ' has been blocked.');
        }

        return redirect()->route('admin.users')->with('success', $user->name . ' has been unblocked.');
    }

    // this function is called when admin clicks "Approve as Vendor" button in admin/users.blade, referring to web.php POST (/admin/users/grant-vendor)
    public function grantVendorAccess(Request $request) // Request $request = to get the form inputs from admin/users.blade (consumer_email, outlet_name, outlet_location)
    {
        $validated = $request->validate([
            'consumer_email' => ['required', 'email', 'exists:users,email'],
            'outlet_name' => ['required', 'string', 'max:255', 'unique:vendor_outlets,outlet_name'],
            'outlet_location' => ['required', 'string', 'in:UPTEN,IOI City Mall,Bandar Baru Bangi,Seri Kembangan,Putrajaya,Others'],
            'custom_outlet_location' => ['nullable', 'string', 'max:255', 'required_if:outlet_location,Others'],
            'opening_time' => ['required', 'date_format:H:i', 'before:closing_time'],
            'closing_time' => ['required', 'date_format:H:i', 'after:opening_time'], // outlet closing time so consumer cant come after closing hours
        ]);

        $finalOutletLocation = $validated['outlet_location'];

        if ($validated['outlet_location'] === 'Others') {
            $finalOutletLocation = trim($validated['custom_outlet_location']);
        }

        $selectedUser = User::where('email', $validated['consumer_email'])->firstOrFail();

        if ($selectedUser->is_blocked) {
            return back()->withInput()->with('error', 'Blocked accounts cannot be approved as a vendor.');
        }

        if ($selectedUser->role !== 'consumer') {
            return back()->withInput()->with('error', 'Only consumer accounts can be upgraded to a vendor.');   //withInput() = keeps the form input values after redirect back to the form page
        }

        if ($selectedUser->vendorOutlet) {
            return back()->withInput()->with('error', 'This user already manages a vendor outlet.');
        }

        $selectedUser->update([
            'role' => 'vendor',
        ]);

        VendorOutlet::create([
            'user_id' => $selectedUser->id,
            'outlet_name' => $validated['outlet_name'],
            'outlet_location' => $finalOutletLocation,
            'opening_time' => $validated['opening_time'],
            'closing_time' => $validated['closing_time'],
        ]);

        // it validates the form, changes selected consumer's role to 'vendor', and creates their row in vendor_outlets table
        return redirect()->route('admin.users')
            ->with('success', $selectedUser->name . ' has been approved as a vendor for ' . $validated['outlet_name'] . '.');
    }

    // This function is called when admin clicks "Update Closing Time" button on a vendor row in admin/users.blade, referring to web.php PATCH (/admin/users/{vendorOutlet}/update-closing-time)
    // Updates the closing time & opening time for one existing vendor outlet from admin/users.blade || so the outlet hours can validate food pickup times
    public function updateOutletHours(Request $request, VendorOutlet $vendorOutlet)
    {
        $validated = $request->validate([
            'opening_time' => ['required', 'date_format:H:i', 'before:closing_time'],
            'closing_time' => ['required', 'date_format:H:i', 'after:opening_time'],
        ]);

        $vendorOutlet->update([
            'opening_time' => $validated['opening_time'],
            'closing_time' => $validated['closing_time'],
        ]);

        return redirect()->route('admin.users')
            ->with('success', 'Outlet hours updated for ' . $vendorOutlet->outlet_name . '.');
    }

    // this function is called when admin clicks "Revoke" button on a vendor row in admin/users.blade, referring to web.php PATCH (/admin/users/{user}/revoke-vendor)
    // it removes the empty vendor_outlets row and reverts the user's role back to 'consumer'
    public function revokeVendorAccess(User $user)
    {
        if ($user->role !== 'vendor') {
            return back()->with('error', 'Only vendor accounts can have vendor access revoked.');
        }

        if ($user->vendorOutlet && $user->vendorOutlet->foodListings()->exists()) {
            return back()->with('error', 'Cannot revoke vendor access because this outlet already has food listings or reservation history. Block the account instead.');
        }

        if ($user->vendorOutlet) {
            $user->vendorOutlet->delete();
        }

        $user->update([
            'role' => 'consumer',
        ]);

        return redirect()->route('admin.users')
            ->with('success', 'Vendor access revoked for ' . $user->name . '. Account reverted to consumer.');
    }
}
