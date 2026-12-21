<?php

use App\Models\FoodListing;
use App\Models\User;
use App\Models\VendorOutlet;
use App\Services\AdminFoodListingRiskService;
use App\Services\FoodListingModelWorkflowService;
use App\Services\FoodListingModelEvaluationService;
use App\Services\FoodListingTrainingDataService;
use App\MachineLearning\FoodListingRiskTree;

test('the admin report explains when the prediction model is unavailable', function () {
    $riskService = Mockery::mock(AdminFoodListingRiskService::class);
    $riskService->shouldReceive('getPredictions')->once()->with(null)
        ->andReturn(['model_available' => false, 'saved_evaluation' => null, 'predictions' => []]);
    $this->app->instance(AdminFoodListingRiskService::class, $riskService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Train Prediction Model')
        ->assertSee('Normal predictions require a saved model. A model can be saved after it passes evaluation.')
        ->assertSee('Estimates whether food will be fully reserved by the pickup deadline. Reservations do not guarantee collection.');
});

test('the admin report passes the outlet filter and displays a predicted outcome', function () {
    $vendor = User::factory()->create(['role' => 'vendor']);
    $outlet = VendorOutlet::create([
        'user_id' => $vendor->id,
        'outlet_name' => 'Risk Test Outlet',
        'outlet_location' => 'Test Location',
    ]);
    $listing = new FoodListing(['item_name' => 'Risk Test Meal', 'expiry_time' => now()->addHour()]);
    $listing->setRelation('vendorOutlet', $outlet);

    $riskService = Mockery::mock(AdminFoodListingRiskService::class);
    $riskService->shouldReceive('getPredictions')->once()->with((string) $outlet->id)
        ->andReturn(['model_available' => true, 'saved_evaluation' => null, 'predictions' => [
            ['food_listing' => $listing, 'initial_quantity' => 9, 'prediction' => 'has_unsold_quantity'],
        ]]);
    $this->app->instance(AdminFoodListingRiskService::class, $riskService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reports', ['outlet_id' => $outlet->id]))
        ->assertOk()
        ->assertSee('Risk Test Meal')
        ->assertSee('Predicted: Some quantity left unreserved');
});


test('the unavailable model message counts recorded outcomes across all outlets', function () {
    $outlets = [];

    foreach ([0, 2, 1] as $index => $unsoldQuantity) {
        $vendor = User::factory()->create(['role' => 'vendor']);
        $outlet = VendorOutlet::create([
            'user_id' => $vendor->id,
            'outlet_name' => 'Outcome Outlet ' . $index,
            'outlet_location' => 'Test Location',
        ]);
        $deadline = now()->subHour();
        $listing = FoodListing::create([
            'vendor_outlet_id' => $outlet->id,
            'item_name' => 'Outcome Meal ' . $index,
            'category' => 'Food',
            'quantity' => $unsoldQuantity,
            'original_price' => 10,
            'discounted_price' => 5,
            'expiry_time' => $deadline,
            'status' => 'expired',
        ]);
        $eligibleForTraining = true;
        if ($index === 2) {
            $eligibleForTraining = false;
        }
        \App\Models\FoodListingPredictionSnapshot::create([
            'food_listing_id' => $listing->id,
            'category' => 'Food',
            'initial_quantity' => 5,
            'original_price' => 10,
            'discounted_price' => 5,
            'pickup_start_at' => $deadline->copy()->subHour(),
            'pickup_deadline_at' => $deadline,
            'unsold_quantity' => $unsoldQuantity,
            'outcome_recorded_at' => now(),
            'eligible_for_training' => $eligibleForTraining,
        ]);
        $outlets[] = $outlet;
    }

    $riskService = Mockery::mock(AdminFoodListingRiskService::class);
    $riskService->shouldReceive('getPredictions')->once()->with((string) $outlets[0]->id)
        ->andReturn(['model_available' => false, 'saved_evaluation' => null, 'predictions' => []]);
    $this->app->instance(AdminFoodListingRiskService::class, $riskService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reports', ['outlet_id' => $outlets[0]->id]))
        ->assertOk()
        ->assertSee('Eligible recorded outcomes across all outlets: 2')
        ->assertSee('1 with no quantity left unreserved')
        ->assertSee('1 with some quantity left unreserved');
});

test('the admin report remains available when the model file is unreadable', function () {
    \Illuminate\Support\Facades\Storage::fake('local');
    \Illuminate\Support\Facades\Storage::disk('local')->put('prediction-models/food-listing-risk.rbx', 'invalid model content');
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Normal predictions require a saved model. A model can be saved after it passes evaluation.');
});

test('an admin can train the model from the report and see the result', function () {
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldReceive('trainAndSave')->once()->andReturn(['status' => 'model_saved', 'evaluation' => null]);
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->post(route('admin.reports.train-risk-model'))
        ->assertRedirect(route('admin.reports'))
        ->assertSessionHas('risk_training_success', 'The prediction model was saved after passing its initial checks. Predictions are estimates.');
});

test('the report explains why the model was not saved', function (string $workflowResult, string $expectedMessage) {
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldReceive('trainAndSave')->once()->andReturn(['status' => $workflowResult, 'evaluation' => null]);
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->post(route('admin.reports.train-risk-model'))
        ->assertRedirect(route('admin.reports'))
        ->assertSessionHas('risk_training_error', $expectedMessage);
})->with([
    ['insufficient_data', 'The model was not saved. There are not enough suitable recorded listing outcomes.'],
    ['insufficient_test_examples', 'The model was not saved. The evaluation needs at least 10 test listings, including at least 2 of each outcome.'],
    ['matching_inputs_limit', 'The model was not saved. Some test listings have identical details but different outcomes, so these inputs cannot beat the baseline on this test.'],
    ['missed_outcome', 'The model was not saved. It did not correctly identify both outcomes in the test listings.'],
    ['baseline_not_exceeded', 'The model was not saved. It did not perform better than the simple baseline.'],
]);

test('only admins can start training from the report', function () {
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldNotReceive('trainAndSave');
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);

    $this->post(route('admin.reports.train-risk-model'))->assertRedirect(route('login'));
    $consumer = User::factory()->create(['role' => 'consumer']);
    $this->actingAs($consumer)->post(route('admin.reports.train-risk-model'))->assertRedirect(route('dashboard'));

    $vendor = User::factory()->create(['role' => 'vendor']);
    $this->actingAs($vendor)->post(route('admin.reports.train-risk-model'))->assertRedirect(route('vendor.dashboard'));
});


test('the report displays the evaluation counts from the same training attempt', function () {
    $evaluationMetrics = [
        'test_count' => 19,
        'correct_predictions' => 11,
        'correct_baseline_predictions' => 11,
        'matching_input_max_correct' => 11,
        'correct_no_unsold_predictions' => 11,
        'test_no_unsold_count' => 11,
        'correct_unsold_predictions' => 0,
        'test_unsold_count' => 8,
    ];
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldReceive('trainAndSave')->once()->andReturn([
        'status' => 'missed_outcome',
        'evaluation' => $evaluationMetrics,
    ]);
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->post(route('admin.reports.train-risk-model'))
        ->assertSessionHas('risk_training_evaluation', $evaluationMetrics);

    $this->actingAs($admin)->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Correct predictions: 11 of 19 listings.')
        ->assertSee('Simple baseline: 11 of 19 listings.')
        ->assertSee('Best possible when matching listing details receive the same prediction: 11 of 19 listings.')
        ->assertSee('Correctly identified some quantity left unreserved: 0 of 8 listings.');
});


test('the report displays the saved model evaluation separately from the latest attempt', function () {
    $riskService = Mockery::mock(AdminFoodListingRiskService::class);
    $riskService->shouldReceive('getPredictions')->once()->with(null)->andReturn([
        'model_available' => true,
        'saved_evaluation' => [
            'correct_predictions' => 8,
            'correct_baseline_predictions' => 5,
            'test_count' => 10,
        ],
        'predictions' => [],
    ]);
    $this->app->instance(AdminFoodListingRiskService::class, $riskService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Saved model test results')
        ->assertSee('Correct predictions: 8 of 10 listings.')
        ->assertSee('Simple baseline: 5 of 10 listings.');
});


test('experimental preview requires an admin and valid outlet', function () {
    $this->post(route('admin.reports.preview-risk-model'))->assertRedirect(route('login'));

    $consumer = User::factory()->create(['role' => 'consumer']);
    $this->actingAs($consumer)->post(route('admin.reports.preview-risk-model'))->assertRedirect(route('dashboard'));

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->from(route('admin.reports'))
        ->post(route('admin.reports.preview-risk-model'), ['outlet_id' => 999999])
        ->assertSessionHasErrors('outlet_id');
});

test('experimental preview explains when there is not enough training data', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->post(route('admin.reports.preview-risk-model'))
        ->assertRedirect(route('admin.reports'))
        ->assertSessionHas('risk_preview_error', 'Experimental preview is unavailable: there are not enough suitable recorded outcomes to train and evaluate a tree.');
});


test('the experimental preview predicts using the same tree that was evaluated', function () {
    $decisionTree = new FoodListingRiskTree();
    $trainingExamples = [['example' => 'recorded listing']];
    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class);
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn($trainingExamples);
    $this->app->instance(FoodListingTrainingDataService::class, $trainingDataService);

    $evaluationService = Mockery::mock(FoodListingModelEvaluationService::class);
    $evaluationService->shouldReceive('evaluate')->once()->with($trainingExamples)->andReturn([
        'decision_tree' => $decisionTree,
        'training_count' => 40,
        'test_count' => 10,
        'correct_predictions' => 5,
        'correct_baseline_predictions' => 5,
        'correct_no_unsold_predictions' => 5,
        'test_no_unsold_count' => 5,
        'correct_unsold_predictions' => 0,
        'test_unsold_count' => 5,
    ]);
    $this->app->instance(FoodListingModelEvaluationService::class, $evaluationService);

    $riskService = Mockery::mock(AdminFoodListingRiskService::class);
    $riskService->shouldReceive('getPredictionsForTree')->once()->with(Mockery::on(function ($previewTree) use ($decisionTree) {
        return $previewTree === $decisionTree;
    }), null, 20)->andReturn([]);
    $this->app->instance(AdminFoodListingRiskService::class, $riskService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->post(route('admin.reports.preview-risk-model'))
        ->assertRedirect(route('admin.reports'))
        ->assertSessionHas('risk_experimental_preview', function ($previewResult) {
            return $previewResult['correct_predictions'] === 5
                && $previewResult['test_count'] === 10
                && !array_key_exists('decision_tree', $previewResult);
        });
});


test('training preserves the selected report filters when the model is not saved', function () {
    $vendor = User::factory()->create(['role' => 'vendor']);
    $outlet = VendorOutlet::create([
        'user_id' => $vendor->id,
        'outlet_name' => 'Training Filter Outlet',
        'outlet_location' => 'Test Location',
    ]);
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldReceive('trainAndSave')->once()->andReturn([
        'status' => 'insufficient_data',
        'evaluation' => null,
    ]);
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);
    $reportFilters = ['from_date' => '2026-11-01', 'to_date' => '2026-11-30', 'outlet_id' => $outlet->id];

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->post(route('admin.reports.train-risk-model'), $reportFilters)
        ->assertRedirect(route('admin.reports', $reportFilters))
        ->assertSessionHas('risk_training_error');
});

test('training rejects invalid report filters before running the workflow', function () {
    $workflowService = Mockery::mock(FoodListingModelWorkflowService::class);
    $workflowService->shouldNotReceive('trainAndSave');
    $this->app->instance(FoodListingModelWorkflowService::class, $workflowService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->from(route('admin.reports'))
        ->post(route('admin.reports.train-risk-model'), ['from_date' => '2026-11-30', 'to_date' => '2026-11-01'])
        ->assertSessionHasErrors('to_date');
});


test('the experimental preview shows clear labels for both predictions', function () {
    $previewResult = [
        'test_count' => 10,
        'correct_predictions' => 5,
        'correct_baseline_predictions' => 5,
        'correct_no_unsold_predictions' => 5,
        'test_no_unsold_count' => 5,
        'correct_unsold_predictions' => 0,
        'test_unsold_count' => 5,
        'predictions' => [
            ['item_name' => 'Meal A', 'outlet_name' => 'Outlet', 'pickup_deadline' => '20 Dec 2026, 5:00 PM', 'initial_quantity' => 5, 'available_quantity' => 3, 'prediction' => 'has_unsold_quantity'],
            ['item_name' => 'Meal B', 'outlet_name' => 'Outlet', 'pickup_deadline' => '20 Dec 2026, 5:00 PM', 'initial_quantity' => 5, 'available_quantity' => 3, 'prediction' => 'no_unsold_quantity'],
        ],
    ];

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->withSession(['risk_experimental_preview' => $previewResult])
        ->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Some unreserved')
        ->assertSee('Fully reserved')
        ->assertSee('Reservations do not guarantee collection.')
        ->assertSee('Do not use them for decisions.');
});
