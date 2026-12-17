<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // soft delete consumer & vendor account and its listings
        $accountDeleted = DB::transaction(function () use ($user) {
            if ($user->vendorOutlet) {
                $foodListings = $user->vendorOutlet->foodListings()
                    ->withTrashed()
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($foodListings as $foodListing) {
                    $hasUnclaimedReservations = $foodListing->reservations()
                        ->where('status', 'reserved')
                        ->lockForUpdate()
                        ->first();

                    if ($hasUnclaimedReservations && $foodListing->expiry_time->isFuture()) {
                        return false;
                    }
                }

                $user->vendorOutlet->foodListings()->delete();

                // check for unclaimed pickups before deleting. If pickup deadline is still in future, acc stay active
            }

            $user->delete();

            return true;
        });

        if (!$accountDeleted) {
            return Redirect::route('profile.edit')->withErrors([
                'account' => 'Your account cannot be deleted while you have unclaimed reservations. Please wait until they are collected or the pickup deadline passes.',
            ], 'userDeletion');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
