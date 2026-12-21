{{-- Admin Waste Reduction Reports (RETURN VIEW) --}}

@extends('layouts.admin')

@section('title', 'Reports | RescueBite Admin Panel')

@section('content')
    @include('admin.partials.panel-overview', ['currentTab' => 'reports'])

    <section class="admin-tab-section">
        <div class="container">
            <section class="admin-card admin-light-card admin-light-card-purple admin-report-card" aria-labelledby="waste-report-title">
                <div class="admin-card-header">
                    <h2 id="waste-report-title">Generate Waste Reduction Report</h2>
                    <p>Filter rescued items, waste totals, and savings by date range or specific outlet</p>
                </div>

                <form class="admin-report-form" method="GET" action="{{ route('admin.reports') }}">
                    <div class="admin-report-filters">
                        <div class="admin-form-field">
                            {{-- 'for' must correspond to the input id --}}
                            <label for="from_date">From Date</label>
                            <input id="from_date" type="date" name="from_date" value="{{ $fromDate }}">
                            @if ($errors->has('from_date'))
                                <p class="admin-field-error">{{ $errors->first('from_date') }}</p>
                            @endif
                        </div>

                        <div class="admin-form-field">
                            <label for="to_date">To Date</label>
                            <input id="to_date" type="date" name="to_date" value="{{ $toDate }}">
                            @if ($errors->has('to_date'))
                                <p class="admin-field-error">{{ $errors->first('to_date') }}</p>
                            @endif
                        </div>

                        <div class="admin-form-field">
                            <label for="outlet_id">Vendor Outlet</label>
                            <select id="outlet_id" name="outlet_id">
                                <option value="">All outlets</option>   
                                {{--DROP DOWN--}}
                                @foreach ($vendorOutlets as $vendorOutlet)
                                    @if ($selectedOutletId == $vendorOutlet->id)
                                        <option value="{{ $vendorOutlet->id }}" selected>{{ $vendorOutlet->outlet_name }}</option>
                                    @else
                                        <option value="{{ $vendorOutlet->id }}">{{ $vendorOutlet->outlet_name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="admin-report-filter-actions">
                        <button class="admin-submit-button" type="submit">Update Preview</button>
                        @if ($fromDate || $toDate || $selectedOutletId)
                            <a class="admin-light-reset-button" href="{{ route('admin.reports') }}">Reset Filters</a>
                        @endif
                    </div>
                </form>

                <div class="admin-report-preview">
                    <div class="admin-report-preview-header">
                        <h3>Report Preview</h3>
                        <span>{{ $reportData['selectedOutletName'] }}</span>
                    </div>

                    <div class="admin-report-preview-grid">
                        <article class="admin-report-metric admin-report-metric-green">
                            <strong>{{ $reportData['itemsRescued'] }}</strong>
                            <span>Items Rescued</span>
                        </article>
                        <article class="admin-report-metric admin-report-metric-amber">
                            <strong>{{ $reportData['activeVendorsCount'] }}</strong>
                            <span>Active Vendors</span>
                        </article>
                        <article class="admin-report-metric admin-report-metric-pink">
                            <strong>RM {{ number_format($reportData['overallSavings'], 2) }}</strong>
                            <span>Overall Savings</span>    {{--Overall Savings Formula: sum of all claimed reservations * (original_price - discounted_price) --}}
                        </article>
                    </div>

                    <div class="admin-report-waste-row">
                        <span>Recovered Revenue: <strong class="admin-cell-green">RM {{ number_format($reportData['overallRevenue'], 2) }}</strong></span>  {{--Recovered Revenue Formula: sum of all claimed reservations * discounted_price--}}
                        <span>Expired Reservations: <strong class="admin-cell-red">{{ $reportData['expiredReservationsCount'] }}</strong></span>
                        <span>Unsold Food Wasted: <strong class="admin-cell-red">{{ $reportData['unsoldFoodWasted'] }}</strong></span>
                    </div>
                </div>

                <div class="admin-report-export-bar">
                    <div class="admin-report-export-info">
                        <strong>Export Report</strong>
                        <span>Download or print the current filtered report</span>
                    </div>
                    <div class="admin-report-export-actions">
                        <a class="admin-submit-button" href="{{ route('admin.reports.print', ['from_date' => $fromDate, 'to_date' => $toDate, 'outlet_id' => $selectedOutletId]) }}" target="_blank">Export As PDF</a>
                        <a class="admin-green-submit-button" href="{{ route('admin.reports.export-csv', ['from_date' => $fromDate, 'to_date' => $toDate, 'outlet_id' => $selectedOutletId]) }}">Export As Excel</a>
                    </div>
                </div>
            </section>

            {{-- Ml Unsold Risk Predictions --}}
            <section class="admin-card admin-light-card admin-light-card-purple" aria-labelledby="unsold-predictions-title">
                <div class="admin-card-header">
                    <h2 id="unsold-predictions-title">Unsold Quantity Predictions</h2>
                    <p>Estimates whether food will be fully reserved by the pickup deadline. Reservations do not guarantee collection.</p>
                </div>

                <div class="admin-risk-actions">
                    <form method="POST" action="{{ route('admin.reports.train-risk-model') }}">
                        @csrf
                        <input type="hidden" name="from_date" value="{{ $fromDate }}">          {{-- send these selected dates to AdminReportController on function trainRiskModel --}}
                        <input type="hidden" name="to_date" value="{{ $toDate }}">
                        <input type="hidden" name="outlet_id" value="{{ $selectedOutletId }}">
                        <button class="admin-submit-button" type="submit">Train Prediction Model</button>
                        <p class="admin-risk-note">Uses past results from all outlets. Saves the model only if checks pass.</p>
                    </form>

                    <form method="POST" action="{{ route('admin.reports.preview-risk-model') }}">
                        @csrf
                        <input type="hidden" name="from_date" value="{{ $fromDate }}">
                        <input type="hidden" name="to_date" value="{{ $toDate }}">
                        <input type="hidden" name="outlet_id" value="{{ $selectedOutletId }}">
                        <button class="admin-submit-button" type="submit">Show Experimental Preview</button>
                        <p class="admin-risk-note">For demonstration: previews experimental predictions without saving the tree.</p>
                    </form>
                </div>

                @if (session('risk_preview_error'))
                    <p class="admin-error-message" role="alert">{{ session('risk_preview_error') }}</p>
                @endif

                @if (session('risk_experimental_preview'))
                    <div class="admin-risk-unavailable" role="region" aria-label="Experimental prediction preview">
                        <strong>Experimental preview</strong>
                        <p class="admin-risk-note">Predictions may be unreliable. Do not use them for decisions.</p>
                        <p class="admin-risk-note">Predictions use original listing details. Later reservations and report date filters are not included.</p>
                        @if (count(session('risk_experimental_preview')['predictions']) === 0)
                            <p>No eligible active listings are available for this preview.</p>
                        @else
                            <div class="admin-table-wrapper">
                                <table class="admin-table">
                                    <thead><tr><th>Listing</th><th>Outlet</th><th>Pickup Deadline</th><th>Initial Quantity</th><th>Available Now</th><th>Prediction at Pickup Deadline</th></tr></thead>
                                    <tbody>
                                        @foreach (session('risk_experimental_preview')['predictions'] as $previewListing)
                                            <tr>
                                                <td>{{ $previewListing['item_name'] }}</td>
                                                <td>{{ $previewListing['outlet_name'] }}</td>
                                                <td>{{ $previewListing['pickup_deadline'] }}</td>
                                                <td>{{ $previewListing['initial_quantity'] }}</td>
                                                <td>{{ $previewListing['available_quantity'] }}</td>
                                                <td>
                                                    @if ($previewListing['prediction'] === 'has_unsold_quantity')
                                                        <span class="admin-risk-label admin-risk-label-unsold">Some unreserved</span>
                                                    @elseif ($previewListing['prediction'] === 'no_unsold_quantity')
                                                        <span class="admin-risk-label admin-risk-label-reserved">Fully reserved</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        <details class="admin-risk-preview-details">
                            <summary>Preview Tree: Test Result</summary>
                            <p class="admin-risk-note">Test results compare predictions with recorded outcomes.</p>
                            <div class="admin-risk-test-results" aria-label="Experimental model test results">
                                <div><span>Correct predictions</span><strong>{{ session('risk_experimental_preview')['correct_predictions'] }} of {{ session('risk_experimental_preview')['test_count'] }}</strong></div>
                                <div><span>Baseline correct</span><strong>{{ session('risk_experimental_preview')['correct_baseline_predictions'] }} of {{ session('risk_experimental_preview')['test_count'] }}</strong></div>
                                <div><span>Fully reserved identified</span><strong>{{ session('risk_experimental_preview')['correct_no_unsold_predictions'] }} of {{ session('risk_experimental_preview')['test_no_unsold_count'] }}</strong></div>
                                <div><span>Some unreserved identified</span><strong>{{ session('risk_experimental_preview')['correct_unsold_predictions'] }} of {{ session('risk_experimental_preview')['test_unsold_count'] }}</strong></div>
                            </div>
                            <p class="admin-risk-note">The baseline always predicts the most common training outcome.</p>
                        </details>
                    </div>
                @endif

                @if (session('risk_training_success'))
                    <p class="admin-success-message" role="status">{{ session('risk_training_success') }}</p>
                @endif

                @if (session('risk_training_error'))
                    <p class="admin-error-message" role="alert">{{ session('risk_training_error') }}</p>
                @endif

                @if (session('risk_training_evaluation'))
                    <div class="admin-risk-unavailable">
                        <strong>Latest training test</strong>
                        <div class="admin-risk-test-results" aria-label="Latest training test results">
                            <div><span>Correct predictions</span><strong>{{ session('risk_training_evaluation')['correct_predictions'] }} of {{ session('risk_training_evaluation')['test_count'] }}</strong></div>
                            <div><span>Baseline correct</span><strong>{{ session('risk_training_evaluation')['correct_baseline_predictions'] }} of {{ session('risk_training_evaluation')['test_count'] }}</strong></div>
                            <div><span>Fully reserved identified</span><strong>{{ session('risk_training_evaluation')['correct_no_unsold_predictions'] }} of {{ session('risk_training_evaluation')['test_no_unsold_count'] }}</strong></div>
                            <div><span>Some unreserved identified</span><strong>{{ session('risk_training_evaluation')['correct_unsold_predictions'] }} of {{ session('risk_training_evaluation')['test_unsold_count'] }}</strong></div>
                        </div>
                        <p class="admin-risk-note">Best possible with identical listing details: {{ session('risk_training_evaluation')['matching_input_max_correct'] }} of {{ session('risk_training_evaluation')['test_count'] }}. Listings with identical inputs receive the same prediction.</p>
                        <p class="admin-risk-note">The baseline predicts the most common training outcome. Results do not guarantee future accuracy.</p>
                    </div>
                @endif

                @if ($riskPredictions['model_available'])
                    @if ($riskPredictions['saved_evaluation'])
                        <div class="admin-risk-unavailable">
                            <strong>Saved model test results</strong>
                            <p>Correct predictions: {{ $riskPredictions['saved_evaluation']['correct_predictions'] }} of {{ $riskPredictions['saved_evaluation']['test_count'] }} listings.</p>
                            <p>Simple baseline: {{ $riskPredictions['saved_evaluation']['correct_baseline_predictions'] }} of {{ $riskPredictions['saved_evaluation']['test_count'] }} listings.</p>
                            <p>These results describe the saved model's test, not a guarantee of future accuracy.</p>
                        </div>
                    @else
                        <p class="admin-empty-note">Test results are unavailable for this saved model.</p>
                    @endif
                @endif

                {{-- error handling if model cannot be read --}}
                @if (!$riskPredictions['model_available'])
                    <div class="admin-risk-unavailable">
                        <strong>Saved model unavailable</strong>
                        <p>Normal predictions require a saved model. A model can be saved after it passes evaluation.</p>
                        <p>Eligible recorded outcomes across all outlets: {{ $recordedOutcomeCount }}
                            ({{ $noUnreservedCount }} with no quantity left unreserved; {{ $someUnreservedCount }} with some quantity left unreserved).</p>
                        <p>Training also requires an evaluation using later listings.</p>
                    </div>
                @elseif (count($riskPredictions['predictions']) === 0)
                    <p class="admin-empty-note">No eligible active listings are available for prediction.</p>
                @else
                    <div class="admin-table-wrapper">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Listing</th>
                                    <th>Outlet</th>
                                    <th>Pickup Deadline</th>
                                    <th>Initial Quantity</th>
                                    <th>Available Now</th>
                                    <th>Predicted Outcome</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($riskPredictions['predictions'] as $riskPrediction)
                                    <tr>
                                        <td>{{ $riskPrediction['food_listing']->item_name }}</td>
                                        <td>{{ $riskPrediction['food_listing']->vendorOutlet->outlet_name }}</td>
                                        <td>{{ $riskPrediction['food_listing']->expiry_time->format('d M Y, g:i A') }}</td>
                                        <td>{{ $riskPrediction['initial_quantity'] }}</td>
                                        <td>{{ $riskPrediction['food_listing']->quantity }}</td>
                                        <td>
                                            @if ($riskPrediction['prediction'] === 'has_unsold_quantity')
                                                        <span class="admin-risk-label admin-risk-label-unsold">Some unreserved</span>
                                            @elseif ($riskPrediction['prediction'] === 'no_unsold_quantity')
                                                        <span class="admin-risk-label admin-risk-label-reserved">Fully reserved</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                <details class="admin-risk-unavailable admin-risk-independent" @if (session('independent_evaluation_result') || session('independent_evaluation_error') || session('risk_candidate_success') || session('risk_candidate_error')) open @endif>
                    <summary>Frozen Tree: Later Listing Results</summary>
                    <p class="admin-risk-note">Compare a separate experimental tree with later listing outcomes. This is not the preview or saved model.</p>
                    @if ($independentCandidate && !isset($independentCandidate['unavailable']))
                        <div class="admin-risk-tree-details">
                            <p>Tree frozen: <strong>{{ $independentCandidate['frozen_at_display'] }}</strong></p>
                            <p>Training listings: <strong>{{ $independentCandidate['training_count'] }}</strong></p>
                        </div>
                        <p class="admin-risk-note">Evaluation uses later eligible listings from all outlets. Report filters do not limit its results.</p>
                        <form class="admin-risk-independent-action" method="POST" action="{{ route('admin.reports.evaluate-risk-candidate') }}">
                            @csrf
                            <input type="hidden" name="from_date" value="{{ $fromDate }}">
                            <input type="hidden" name="to_date" value="{{ $toDate }}">
                            <input type="hidden" name="outlet_id" value="{{ $selectedOutletId }}">
                            <button class="admin-submit-button" type="submit">Evaluate Later Listings</button>
                        </form>
                    @elseif ($independentCandidate)
                        <p>Frozen tree details could not be loaded. The existing tree will not be replaced.</p>
                    @else
                        <form class="admin-risk-independent-action" method="POST" action="{{ route('admin.reports.freeze-risk-candidate') }}">
                            @csrf
                            <input type="hidden" name="from_date" value="{{ $fromDate }}">
                            <input type="hidden" name="to_date" value="{{ $toDate }}">
                            <input type="hidden" name="outlet_id" value="{{ $selectedOutletId }}">
                            <button class="admin-submit-button" type="submit">Freeze Tree</button>
                        </form>
                    @endif
                    @if (session('independent_evaluation_error'))
                        <p class="admin-error-message" role="alert">{{ session('independent_evaluation_error') }}</p>
                    @endif
                    @if (session('independent_evaluation_result'))
                        @if (session('independent_evaluation_result')['status'] === 'no_outcomes')
                            <p>No eligible later listings have a recorded outcome yet.</p>
                        @else
                            <div class="admin-risk-independent-results">
                                <strong>Later listing results</strong>
                                <div class="admin-risk-test-results" aria-label="Later listing evaluation results">
                                    <div><span>Correct predictions</span><strong>{{ session('independent_evaluation_result')['correct_predictions'] }} of {{ session('independent_evaluation_result')['test_count'] }}</strong></div>
                                    <div><span>Baseline correct</span><strong>{{ session('independent_evaluation_result')['correct_baseline_predictions'] }} of {{ session('independent_evaluation_result')['test_count'] }}</strong></div>
                                    <div><span>Fully reserved identified</span><strong>{{ session('independent_evaluation_result')['correct_no_unsold_predictions'] }} of {{ session('independent_evaluation_result')['test_no_unsold_count'] }}</strong></div>
                                    <div><span>Some unreserved identified</span><strong>{{ session('independent_evaluation_result')['correct_unsold_predictions'] }} of {{ session('independent_evaluation_result')['test_unsold_count'] }}</strong></div>
                                </div>
                                @if (isset(session('independent_evaluation_result')['incorrect_unsold_predictions'], session('independent_evaluation_result')['missed_unsold_predictions']))
                                    <strong>Incorrect predictions</strong>
                                    <div class="admin-risk-test-results" aria-label="Incorrect prediction details">
                                        <div><span>Predicted unreserved, but fully reserved</span><strong>{{ session('independent_evaluation_result')['incorrect_unsold_predictions'] }}</strong></div>
                                        <div><span>Predicted fully reserved, but some unreserved</span><strong>{{ session('independent_evaluation_result')['missed_unsold_predictions'] }}</strong></div>
                                    </div>
                                @endif
                            </div>
                            <p class="admin-risk-note">The baseline uses the most common outcome from the frozen tree’s training listings.</p>
                            <p class="admin-risk-note">Early results may change and do not establish real-world accuracy. These results do not approve the tree or replace the normal prediction model.</p>
                        @endif
                    @endif
                    @if (session('risk_candidate_success'))
                        <p class="admin-success-message" role="status">{{ session('risk_candidate_success') }}</p>
                    @endif
                    @if (session('risk_candidate_error'))
                        <p class="admin-error-message" role="alert">{{ session('risk_candidate_error') }}</p>
                    @endif
                </details>
            </section>

            <section class="admin-card admin-light-card admin-light-card-green" aria-labelledby="outlet-savings-title">
                <div class="admin-card-header">
                    <h2 id="outlet-savings-title">Outlet Savings &amp; Waste Breakdown</h2>
                    <p>Detailed comparison for the selected date range and outlet</p>
                </div>

                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Outlet</th>
                                <th class="admin-cell-center">Items Rescued</th>
                                <th class="admin-cell-center">Expired Reservations</th>
                                <th class="admin-cell-center">Unsold Food Wasted</th>
                                <th class="admin-cell-center">Rescue Rate</th>
                                <th class="admin-cell-center">Recovered Revenue</th>
                                <th class="admin-cell-center">Total Savings</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($reportData['outletBreakdown'] as $outletRow)
                                <tr>
                                    <td>
                                        <span class="admin-cell-strong">{{ $outletRow['outletName'] }}</span>
                                        <span class="admin-user-outlet">{{ $outletRow['outletLocation'] }}</span>
                                    </td>
                                    <td class="admin-cell-green admin-cell-center">{{ $outletRow['itemsRescued'] }}</td>
                                    <td class="admin-cell-red admin-cell-center">{{ $outletRow['expiredReservations'] }}</td>
                                    <td class="admin-cell-red admin-cell-center">{{ $outletRow['unsoldFoodWasted'] }}</td>
                                    <td class="admin-cell-purple admin-cell-center">{{ $outletRow['rescueRate'] }}%</td>
                                    <td class="admin-cell-green admin-cell-center">RM {{ number_format($outletRow['recoveredRevenue'], 2) }}</td>
                                    <td class="admin-statistic-pink admin-cell-center"><strong>RM {{ number_format($outletRow['totalSavings'], 2) }}</strong></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="admin-empty-cell">No vendor outlets found for this report.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </section>
@endsection
