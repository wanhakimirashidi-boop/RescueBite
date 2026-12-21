<?php

namespace App\Http\Controllers;

use App\Models\FoodListing;
use App\Models\FoodListingPredictionSnapshot;
use App\Models\Reservation;
use App\Models\VendorOutlet;
use App\Services\AdminSummaryService;
use App\Services\AdminFoodListingRiskService;
use App\Services\FoodListingModelWorkflowService;
use App\Services\FoodListingModelEvaluationService;
use App\Services\FoodListingTrainingDataService;
use App\Services\FoodListingIndependentEvaluationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminReportController extends Controller
{
    protected $adminSummaryService;

    // Shared AdminSummaryService.php - supplies the 4 top KPI cards in admin/panel-overview.blade
    public function __construct(AdminSummaryService $adminSummaryService)
    {
        $this->adminSummaryService = $adminSummaryService;
    }

    // this function is called when user click "Reports" tab or submit filters in admin/reports.blade, referring to web.php GET (/admin/reports)
    public function reports(Request $request, AdminFoodListingRiskService $riskService, FoodListingIndependentEvaluationService $independentEvaluationService)   // Request $request = to get the filter inputs from admin/reports.blade (from_date, to_date, outlet_id)
    {
        $summaryStatistics = $this->adminSummaryService->getSummaryStatistics();
        $vendorOutlets = VendorOutlet::orderByRaw('LOWER(outlet_name) ASC')->get(); // to view the dropdown in alphatical order
        $reportData = $this->buildReportData($request);

        // ML prediction
        $riskPredictions = $riskService->getPredictions($reportData['selectedOutletId']);
        $recordedOutcomeCount = 0;
        $noUnreservedCount = 0;
        $someUnreservedCount = 0;

        // if no saved prediction model or answer available, show recorded outcomes to admin dashboard
        if (!$riskPredictions['model_available']) {                                                     // $riskPredictions = info about the prediction model & its predicted answer
            $recordedOutcomes = FoodListingPredictionSnapshot::where('eligible_for_training', true)     // $recordedOutcomes = select past snapshots with real recorded answers from the db
                ->whereNotNull('outcome_recorded_at')
                ->whereNotNull('unsold_quantity');

            $noUnreservedCount = (clone $recordedOutcomes)
                ->where('unsold_quantity', 0)
                ->count();

            $someUnreservedCount = (clone $recordedOutcomes)
                ->where('unsold_quantity', '>', 0)
                ->count();
            
            // recordedOutcomes select eligible snapshots with recorded answer & sends to report.blade
            $recordedOutcomeCount = $noUnreservedCount + $someUnreservedCount;
        }

        return view('admin.reports', [
            // left 'vendorOutlets' is the same variable mentioned in reports.blade || right side $vendorOutlets is from controller variable
            'summaryStatistics' => $summaryStatistics,
            'vendorOutlets' => $vendorOutlets,
            'reportData' => $reportData,
            'riskPredictions' => $riskPredictions,
            'independentCandidate' => $independentEvaluationService->getCandidateDetails(),
            'recordedOutcomeCount' => $recordedOutcomeCount,
            'noUnreservedCount' => $noUnreservedCount,
            'someUnreservedCount' => $someUnreservedCount,
            'fromDate' => $reportData['fromDate'],
            'toDate' => $reportData['toDate'],
            'selectedOutletId' => $reportData['selectedOutletId'],
        ]);
    }

    // Runs the existing model evaluation and training workflow from the Admin report.
    public function trainRiskModel(Request $request, FoodListingModelWorkflowService $modelWorkflowService)
    {
        // prediction model now keeps selected report dates & outlets
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'outlet_id' => ['nullable', 'exists:vendor_outlets,id'],
        ]);
        $reportFilters = [];

        foreach (['from_date', 'to_date', 'outlet_id'] as $filterName) {
            if (!empty($validated[$filterName])) {
                $reportFilters[$filterName] = $validated[$filterName];
            }
        }

        try {
            $trainingResult = $modelWorkflowService->trainAndSave();
            $workflowResult = $trainingResult['status'];
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('admin.reports', $reportFilters)->with('risk_training_error', 'Training could not be completed. Please check the application log.');
        }

        if ($workflowResult === 'model_saved') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_training_success', 'The prediction model was saved after passing its initial checks. Predictions are estimates.')
                ->with('risk_training_evaluation', $trainingResult['evaluation']);
        }

        if ($workflowResult === 'insufficient_data') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_training_error', 'The model was not saved. There are not enough suitable recorded listing outcomes.')
                ->with('risk_training_evaluation', $trainingResult['evaluation']);
        }

        if ($workflowResult === 'insufficient_test_examples') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_training_error', 'The model was not saved. The evaluation needs at least 10 test listings, including at least 2 of each outcome.')
                ->with('risk_training_evaluation', $trainingResult['evaluation']);
        }

        if ($workflowResult === 'matching_inputs_limit') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_training_error', 'The model was not saved. Some test listings have identical details but different outcomes, so these inputs cannot beat the baseline on this test.')
                ->with('risk_training_evaluation', $trainingResult['evaluation']);
        }

        if ($workflowResult === 'missed_outcome') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_training_error', 'The model was not saved. It did not correctly identify both outcomes in the test listings.')
                ->with('risk_training_evaluation', $trainingResult['evaluation']);
        }

        if ($workflowResult === 'baseline_not_exceeded') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_training_error', 'The model was not saved. It did not perform better than the simple baseline.')
                ->with('risk_training_evaluation', $trainingResult['evaluation']);
        }

        return redirect()->route('admin.reports', $reportFilters)->with('risk_training_error', 'Training could not be completed. Please check the application log.');
    }

    // Evaluates a tree and previews its predictions without saving it
    public function previewRiskModel(
        Request $request,
        FoodListingTrainingDataService $trainingDataService,
        FoodListingModelEvaluationService $evaluationService,
        AdminFoodListingRiskService $riskService
    ) {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'outlet_id' => ['nullable', 'exists:vendor_outlets,id'],
        ]);
        $outletId = $validated['outlet_id'] ?? null;
        $reportFilters = [];

        foreach (['from_date', 'to_date', 'outlet_id'] as $filterName) {
            if (!empty($validated[$filterName])) {
                $reportFilters[$filterName] = $validated[$filterName];
            }
        }

        try {
            $trainingExamples = $trainingDataService->getTrainingExamples();
            $evaluationResult = $evaluationService->evaluate($trainingExamples);

            if (!$evaluationResult) {
                return redirect()->route('admin.reports', $reportFilters)
                    ->with('risk_preview_error', 'Experimental preview is unavailable: there are not enough suitable recorded outcomes to train and evaluate a tree.');
            }

            $decisionTree = $evaluationResult['decision_tree'];
            $predictions = $riskService->getPredictionsForTree($decisionTree, $outletId, 20);
            $previewListings = [];

            foreach ($predictions as $prediction) {
                $foodListing = $prediction['food_listing'];
                $previewListings[] = [
                    'item_name' => $foodListing->item_name,
                    'outlet_name' => $foodListing->vendorOutlet->outlet_name,
                    'pickup_deadline' => $foodListing->expiry_time->format('d M Y, g:i A'),
                    'initial_quantity' => $prediction['initial_quantity'],
                    'available_quantity' => $foodListing->quantity,
                    'prediction' => $prediction['prediction'],
                ];
            }

            $previewResult = [
                'training_count' => $evaluationResult['training_count'],
                'test_count' => $evaluationResult['test_count'],
                'correct_predictions' => $evaluationResult['correct_predictions'],
                'correct_baseline_predictions' => $evaluationResult['correct_baseline_predictions'],
                'correct_no_unsold_predictions' => $evaluationResult['correct_no_unsold_predictions'],
                'test_no_unsold_count' => $evaluationResult['test_no_unsold_count'],
                'correct_unsold_predictions' => $evaluationResult['correct_unsold_predictions'],
                'test_unsold_count' => $evaluationResult['test_unsold_count'],
                'predictions' => $previewListings,
            ];

            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_experimental_preview', $previewResult);
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_preview_error', 'Experimental preview could not be completed. Please check the application log.');
        }
    }

    // Freezes the old tree to compare with new listings
    public function freezeRiskCandidate(Request $request, FoodListingIndependentEvaluationService $independentEvaluationService)
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'outlet_id' => ['nullable', 'exists:vendor_outlets,id'],
        ]);
        $reportFilters = [];

        foreach (['from_date', 'to_date', 'outlet_id'] as $filterName) {
            if (!empty($validated[$filterName])) {
                $reportFilters[$filterName] = $validated[$filterName];
            }
        }

        try {
            $result = $independentEvaluationService->freezeCandidate();
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_candidate_error', 'The candidate could not be prepared. Please check the application log.');
        }

        if ($result === 'candidate_frozen') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_candidate_success', 'Candidate frozen. It has not yet been independently evaluated.');
        }

        if ($result === 'already_exists') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_candidate_error', 'An independent evaluation candidate already exists and was not replaced.');
        }

        if ($result === 'busy') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('risk_candidate_error', 'A candidate is already being prepared. Please try again shortly.');
        }

        return redirect()->route('admin.reports', $reportFilters)
            ->with('risk_candidate_error', 'Not enough suitable recorded outcomes to prepare a candidate.');
    }

    // Evaluates the frozen candidate using completed listings created later
    public function evaluateRiskCandidate(Request $request, FoodListingIndependentEvaluationService $independentEvaluationService)
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'outlet_id' => ['nullable', 'exists:vendor_outlets,id'],
        ]);
        $reportFilters = [];
        foreach (['from_date', 'to_date', 'outlet_id'] as $filterName) {
            if (!empty($validated[$filterName])) {
                $reportFilters[$filterName] = $validated[$filterName];
            }
        }

        try {
            $evaluationResult = $independentEvaluationService->evaluateCandidate();
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('admin.reports', $reportFilters)
                ->with('independent_evaluation_error', 'Independent evaluation could not be completed. Please check the application log.');
        }

        if ($evaluationResult['status'] === 'evaluated' || $evaluationResult['status'] === 'no_outcomes') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('independent_evaluation_result', $evaluationResult);
        }

        if ($evaluationResult['status'] === 'features_changed') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('independent_evaluation_error', 'The model inputs have changed since this candidate was frozen, so it cannot be evaluated safely.');
        }

        if ($evaluationResult['status'] === 'clock_error') {
            return redirect()->route('admin.reports', $reportFilters)
                ->with('independent_evaluation_error', 'The candidate freeze time is in the future. Check the system clock before evaluating.');
        }

        return redirect()->route('admin.reports', $reportFilters)
            ->with('independent_evaluation_error', 'The frozen candidate is unavailable or cannot be read.');
    }

    // this function is called when user click "Export As PDF" in admin/reports.blade, referring to web.php GET (/admin/reports/print)
    public function printReport(Request $request)
    {
        $reportData = $this->buildReportData($request);

        return view('admin.reports-print', [
            'reportData' => $reportData,
            'fromDate' => $reportData['fromDate'],
            'toDate' => $reportData['toDate'],
        ]);
    }

    // this function is called when user click "Export As Excel" in admin/reports.blade, referring to web.php GET (/admin/reports/export-csv)
    public function exportReportCsv(Request $request)
    {
        $reportData = $this->buildReportData($request);

        $fromDateLabel = 'All dates';
        if ($reportData['fromDate']) {
            $fromDateLabel = $reportData['fromDate'];
        }

        $toDateLabel = 'All dates';
        if ($reportData['toDate']) {
            $toDateLabel = $reportData['toDate'];
        }

        return response()->streamDownload(function () use ($reportData, $fromDateLabel, $toDateLabel) {
            $fileHandle = fopen('php://output', 'w');

            // UTF-8 BOM ensures Microsoft Excel opens symbols and formatting cleanly
            fwrite($fileHandle, "\xEF\xBB\xBF");

            fputcsv($fileHandle, ['RESCUEBITE - WASTE REDUCTION REPORT']);
            fputcsv($fileHandle, ['Generated At', now()->format('d M Y, g:i A')]);
            fputcsv($fileHandle, ['Outlet Filter', $reportData['selectedOutletName']]);
            fputcsv($fileHandle, ['From Date', $fromDateLabel]);
            fputcsv($fileHandle, ['To Date', $toDateLabel]);
            fputcsv($fileHandle, []);

            fputcsv($fileHandle, ['SUMMARY METRICS']);
            fputcsv($fileHandle, ['Metric', 'Value']);
            fputcsv($fileHandle, ['Items Rescued (Claimed)', $reportData['itemsRescued']]);
            fputcsv($fileHandle, ['Active Vendors', $reportData['activeVendorsCount']]);
            fputcsv($fileHandle, ['Overall Savings (RM)', number_format($reportData['overallSavings'], 2, '.', '')]);
            fputcsv($fileHandle, ['Recovered Revenue (RM)', number_format($reportData['overallRevenue'], 2, '.', '')]); // formula: sum of all claimed reservations * discounted_price
            fputcsv($fileHandle, ['Expired Reservations', $reportData['expiredReservationsCount']]);
            fputcsv($fileHandle, ['Unsold Food Wasted (Qty)', $reportData['unsoldFoodWasted']]);
            fputcsv($fileHandle, []);

            fputcsv($fileHandle, ['OUTLET BREAKDOWN']);
            fputcsv($fileHandle, ['Outlet', 'Location', 'Items Rescued', 'Expired Reservations', 'Unsold Food Wasted', 'Rescue Rate (%)', 'Recovered Revenue (RM)', 'Total Savings (RM)']);

            foreach ($reportData['outletBreakdown'] as $outletRow) {
                fputcsv($fileHandle, [
                    $outletRow['outletName'],
                    $outletRow['outletLocation'],
                    $outletRow['itemsRescued'],
                    $outletRow['expiredReservations'],
                    $outletRow['unsoldFoodWasted'],
                    $outletRow['rescueRate'] . '%',
                    number_format($outletRow['recoveredRevenue'], 2, '.', ''),
                    number_format($outletRow['totalSavings'], 2, '.', ''),
                ]);
            }

            fputcsv($fileHandle, [
                'TOTAL',
                $reportData['selectedOutletName'],
                $reportData['itemsRescued'],
                $reportData['expiredReservationsCount'],
                $reportData['unsoldFoodWasted'],
                '-',
                number_format($reportData['overallRevenue'], 2, '.', ''),
                number_format($reportData['overallSavings'], 2, '.', ''),
            ]);

            fclose($fileHandle);
        }, 'rescuebite-waste-report.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    // Validates the report filters once and calculates both per-outlet and grand total waste/savings numbers in one loop.
    private function buildReportData(Request $request)
    {
        // 'from_date', 'to_date', and 'outlet_id' come from admin/reports.blade.php filter inputs
        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'outlet_id' => ['nullable', 'exists:vendor_outlets,id'],
        ]);

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $selectedOutletId = $request->input('outlet_id');

        $outletQuery = VendorOutlet::orderByRaw('LOWER(outlet_name) ASC');

        if ($selectedOutletId) {
            $outletQuery->where('id', $selectedOutletId);
        }

        $outlets = $outletQuery->get();
        $selectedOutletName = 'All outlets';

        if ($selectedOutletId && $outlets->count() > 0) {
            $selectedOutletName = $outlets->first()->outlet_name;
        }

        $itemsRescued = 0;
        $activeVendorsCount = 0;
        $overallSavings = 0;
        $overallRevenue = 0;
        $expiredReservationsCount = 0;
        $unsoldFoodWasted = 0;
        $outletBreakdown = [];

        foreach ($outlets as $outlet) {
            $outletListingIds = $outlet->foodListings()->withTrashed()->pluck('id');    // withTrashed = include soft delete

            // 1. Claimed reservations for this outlet within the selected dates
            $claimedQuery = Reservation::with('foodListing')
                ->whereIn('food_listing_id', $outletListingIds)
                ->where('status', 'claimed');

            // 2. Expired reservations (reserved but never picked up) for this outlet
            $expiredReservationQuery = Reservation::whereIn('food_listing_id', $outletListingIds)
                ->where('status', 'expired');

            // 3. Expired unsold food listings for this outlet
            $expiredListingQuery = FoodListing::withTrashed()->where('vendor_outlet_id', $outlet->id)
                ->where('status', 'expired');

            if ($fromDate) {
                $startOfRange = Carbon::parse($fromDate)->startOfDay();
                $claimedQuery->where('claimed_at', '>=', $startOfRange);
                $expiredReservationQuery->whereHas('foodListing', function ($query) use ($startOfRange) {
                    $query->where('expiry_time', '>=', $startOfRange);
                });
                $expiredListingQuery->where('expiry_time', '>=', $startOfRange);
            }

            if ($toDate) {
                $endOfRange = Carbon::parse($toDate)->endOfDay();
                $claimedQuery->where('claimed_at', '<=', $endOfRange);
                $expiredReservationQuery->whereHas('foodListing', function ($query) use ($endOfRange) {
                    $query->where('expiry_time', '<=', $endOfRange);
                });
                $expiredListingQuery->where('expiry_time', '<=', $endOfRange);
            }

            $claimedReservations = $claimedQuery->get();
            $outletRescued = $claimedReservations->sum('quantity');
            $outletExpiredReservations = $expiredReservationQuery->count();
            $outletUnsoldWasted = (int) $expiredListingQuery->sum('quantity');

            $outletSavings = 0;
            $outletRevenue = 0;

            foreach ($claimedReservations as $claimedReservation) {
                if ($claimedReservation->foodListing) {
                    $outletRevenue += $claimedReservation->foodListing->discounted_price * $claimedReservation->quantity;

                    $savingAmount = $claimedReservation->foodListing->original_price - $claimedReservation->foodListing->discounted_price;
                    if ($savingAmount > 0) {
                        $outletSavings += $savingAmount * $claimedReservation->quantity;
                    }
                }
            }

            $outletExpiredPortions = (int) $expiredReservationQuery->sum('quantity');
            $outletTotalPortions = $outletRescued + $outletExpiredPortions + $outletUnsoldWasted;
            $outletRescueRate = 0;

            if ($outletTotalPortions > 0) {
                $outletRescueRate = (int) round(($outletRescued / $outletTotalPortions) * 100);
            }

            $hasLiveStock = FoodListing::where('vendor_outlet_id', $outlet->id)
                ->where('status', 'active')
                ->where('quantity', '>', 0)
                ->where('expiry_time', '>', now())
                ->exists();

            if ($outletRescued > 0 || $hasLiveStock) {
                $activeVendorsCount++;
            }

            // Add this outlet's numbers directly into the grand totals
            $itemsRescued += $outletRescued;
            $overallSavings += $outletSavings;
            $overallRevenue += $outletRevenue;
            $expiredReservationsCount += $outletExpiredReservations;
            $unsoldFoodWasted += $outletUnsoldWasted;

            $outletBreakdown[] = [
                'outletName' => $outlet->outlet_name,
                'outletLocation' => $outlet->outlet_location,
                'itemsRescued' => $outletRescued,
                'expiredReservations' => $outletExpiredReservations,
                'unsoldFoodWasted' => $outletUnsoldWasted,
                'rescueRate' => $outletRescueRate,
                'recoveredRevenue' => $outletRevenue,
                'totalSavings' => $outletSavings,
            ];
        }

        return [
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'selectedOutletId' => $selectedOutletId,
            'selectedOutletName' => $selectedOutletName,
            'itemsRescued' => $itemsRescued,
            'activeVendorsCount' => $activeVendorsCount,
            'overallSavings' => $overallSavings,
            'overallRevenue' => $overallRevenue,
            'expiredReservationsCount' => $expiredReservationsCount,
            'unsoldFoodWasted' => $unsoldFoodWasted,
            'outletBreakdown' => $outletBreakdown,
        ];
    }
}
