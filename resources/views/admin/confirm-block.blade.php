{{-- Admin User Block Warning And Double Confirmation --}}

@extends('layouts.admin')

@section('title', 'Confirm Block User | RescueBite Admin Panel')

@section('content')
    @include('admin.partials.panel-overview', ['currentTab' => 'users'])

    <section class="admin-tab-section">
        <div class="container">
            @if (session('error'))
                <p class="admin-error-message">{{ session('error') }}</p>
            @endif

            <section class="admin-card admin-light-card admin-confirm-block-card" aria-labelledby="confirm-block-title">
                <div class="admin-card-header">
                    <h2 id="confirm-block-title">Confirm User Block</h2>
                    <p>Review the account details and warning before blocking <strong>{{ $targetUser->name }}</strong>.</p>
                </div>

                <div class="admin-block-warning" role="alert">
                    <strong>Warning: You are about to block {{ $targetUser->name }}.</strong>
                    <p>Blocking this account will immediately prevent <strong>{{ $targetUser->name }}</strong> from using RescueBite. If they are currently signed in, they will be logged out.</p>
                    @if ($targetUser->role === 'vendor')
                        <p>Because this is a vendor account, they will lose access to the vendor panel and will not be able to manage listings or claim reservations until unblocked. Existing listings and reservation history will remain saved.</p>
                    @else
                        <p>Existing reservation history will remain saved, and you can unblock this account later from the Users page.</p>
                    @endif
                </div>

                <dl class="admin-confirm-user-details">
                    <div class="admin-confirm-detail-row">
                        <dt>User name</dt>
                        <dd>{{ $targetUser->name }}</dd>
                    </div>
                    <div class="admin-confirm-detail-row">
                        <dt>Email</dt>
                        <dd>{{ $targetUser->email }}</dd>
                    </div>
                    <div class="admin-confirm-detail-row">
                        <dt>Role</dt>
                        <dd>
                            @if ($targetUser->role === 'vendor')
                                <span class="admin-role-badge admin-role-vendor">Vendor</span>
                            @else
                                <span class="admin-role-badge admin-role-consumer">Consumer</span>
                            @endif
                        </dd>
                    </div>
                    <div class="admin-confirm-detail-row">
                        <dt>Current status</dt>
                        <dd><span class="admin-status-badge admin-status-active-soft">Active</span></dd>
                    </div>
                    @if ($targetUser->vendorOutlet)
                        <div class="admin-confirm-detail-row">
                            <dt>Vendor outlet</dt>
                            <dd>{{ $targetUser->vendorOutlet->outlet_name }} ({{ $targetUser->vendorOutlet->outlet_location }})</dd>
                        </div>
                    @endif
                </dl>

                <form class="admin-confirm-block-form" method="POST" action="{{ route('admin.users.toggle-block', $targetUser) }}">
                    @csrf
                    @method('PATCH')

                    <label class="admin-confirm-checkbox" for="confirm_block">
                        <input id="confirm_block" type="checkbox" name="confirm_block" value="1" required>
                        <span>I understand this warning and confirm that I want to block <strong>{{ $targetUser->name }}</strong>.</span>
                    </label>

                    @if ($errors->has('confirm_block'))
                        <p class="admin-field-error">{{ $errors->first('confirm_block') }}</p>
                    @endif

                    <div class="admin-confirm-block-actions">
                        <a class="admin-light-reset-button" href="{{ $returnUrl }}">Cancel</a>
                        <button class="admin-confirm-block-submit" type="submit">Confirm Block {{ $targetUser->name }}</button>
                    </div>
                </form>
            </section>
        </div>
    </section>
@endsection
