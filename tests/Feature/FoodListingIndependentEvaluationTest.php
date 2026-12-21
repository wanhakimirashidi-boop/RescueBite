<?php

use App\Models\FoodListing;
use App\Models\FoodListingPredictionSnapshot;
use App\Models\User;
use App\Models\VendorOutlet;
use App\Services\FoodListingIndependentEvaluationService;
use App\Services\FoodListingTrainingDataService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

function independentEvaluationExample($createdAt, $recordedAt, $hasUnsoldQuantity)
{
    $quantity = 2;
    if ($hasUnsoldQuantity) {
        $quantity = 8;
    }

    return [
        'snapshot_created_at' => $createdAt,
        'outcome_recorded_at' => $recordedAt,
        'features' => [
            'category' => 'Food',
            'initial_quantity' => $quantity,
            'original_price' => 10.0,
            'discounted_price' => 5.0,
            'pickup_day_of_week' => 1,
        ],
        'has_unsold_quantity' => $hasUnsoldQuantity,
    ];
}

test('a candidate uses only prior outcomes and never replaces an existing model or candidate', function () {
    Storage::fake('local');
    $freezeTime = Carbon::parse('2026-12-20 09:00:00', config('app.timezone'));
    $this->travelTo($freezeTime);
    $examples = [];

    for ($i = 0; $i < 20; $i++) {
        $examples[] = independentEvaluationExample($freezeTime->copy()->subHours(2), $freezeTime->copy()->subHour(), $i % 2 === 1);
    }
    $examples[] = independentEvaluationExample($freezeTime->copy()->subHours(2), $freezeTime->copy(), true);
    $examples[] = independentEvaluationExample($freezeTime->copy(), $freezeTime->copy()->subHour(), false);

    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class)->makePartial();
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn($examples);
    $this->app->instance(FoodListingTrainingDataService::class, $trainingDataService);

    $approvedModelPath = 'prediction-models/food-listing-risk.rbx';
    Storage::disk('local')->put($approvedModelPath, 'existing approved model');
    $service = app(FoodListingIndependentEvaluationService::class);

    expect($service->freezeCandidate())->toBe('candidate_frozen');
    $details = $service->getCandidateDetails();
    expect($details['training_count'])->toBe(20);
    expect($details['no_unsold_count'])->toBe(10);
    expect($details['unsold_count'])->toBe(10);
    expect($details['baseline_label'])->toBe('no_unsold_quantity');
    expect(Carbon::parse($details['frozen_at'])->equalTo($freezeTime))->toBeTrue();
    expect(Storage::disk('local')->get($approvedModelPath))->toBe('existing approved model');

    $candidatePath = 'prediction-models/independent-candidate.rbx';
    $candidateContents = Storage::disk('local')->get($candidatePath);
    expect($service->freezeCandidate())->toBe('already_exists');
    expect(Storage::disk('local')->get($candidatePath))->toBe($candidateContents);
});

test('the candidate requires enough eligible recorded outcomes', function () {
    Storage::fake('local');
    $service = app(FoodListingIndependentEvaluationService::class);

    expect($service->freezeCandidate())->toBe('insufficient_data');
    Storage::disk('local')->assertMissing('prediction-models/independent-candidate.rbx');
});

test('only admins may freeze an independent candidate', function () {
    Storage::fake('local');
    $this->post(route('admin.reports.freeze-risk-candidate'))->assertRedirect(route('login'));
    $consumer = User::factory()->create(['role' => 'consumer']);
    $this->actingAs($consumer)->post(route('admin.reports.freeze-risk-candidate'))->assertRedirect(route('dashboard'));
    Storage::disk('local')->assertMissing('prediction-models/independent-candidate.rbx');
});

test('the admin report starts candidate preparation and displays its status', function () {
    Storage::fake('local');
    $candidateService = Mockery::mock(FoodListingIndependentEvaluationService::class);
    $candidateService->shouldReceive('freezeCandidate')->once()->andReturn('candidate_frozen');
    $this->app->instance(FoodListingIndependentEvaluationService::class, $candidateService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->post(route('admin.reports.freeze-risk-candidate'))
        ->assertRedirect(route('admin.reports'))
        ->assertSessionHas('risk_candidate_success', 'Tree frozen. It has not yet been independently evaluated.');
});


test('the admin report shows the frozen candidate after a later visit', function () {
    Storage::fake('local');
    $candidateService = Mockery::mock(FoodListingIndependentEvaluationService::class);
    $candidateService->shouldReceive('getCandidateDetails')->once()->andReturn([
        'frozen_at_display' => '20 Dec 2026, 9:00:00 AM',
        'training_count' => 20,
    ]);
    $this->app->instance(FoodListingIndependentEvaluationService::class, $candidateService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Tree frozen:')
        ->assertSee('20 Dec 2026, 9:00:00 AM')
        ->assertSee('Training listings:')
        ->assertSee('20')
        ->assertSee('Evaluate Later Listings')
        ->assertDontSee('Freeze Tree');
});


test('independent evaluation uses only valid completed snapshots created after freezing', function () {
    Storage::fake('local');
    $freezeTime = Carbon::parse('2026-12-20 09:00:00', config('app.timezone'));
    $this->travelTo($freezeTime);
    $trainingExamples = [];
    for ($i = 0; $i < 20; $i++) {
        $trainingExamples[] = independentEvaluationExample($freezeTime->copy()->subHours(2), $freezeTime->copy()->subHour(), $i % 2 === 1);
    }
    $trainingDataService = Mockery::mock(FoodListingTrainingDataService::class)->makePartial();
    $trainingDataService->shouldReceive('getTrainingExamples')->once()->andReturn($trainingExamples);
    $this->app->instance(FoodListingTrainingDataService::class, $trainingDataService);
    $service = app(FoodListingIndependentEvaluationService::class);
    expect($service->freezeCandidate())->toBe('candidate_frozen');
    expect($service->evaluateCandidate()['status'])->toBe('no_outcomes');

    $this->travelTo($freezeTime->copy()->addHours(3));
    $vendor = User::factory()->create(['role' => 'vendor']);
    $outlet = VendorOutlet::create(['user_id' => $vendor->id, 'outlet_name' => 'Independent Outlet', 'outlet_location' => 'Test Location']);
    $cases = [
        ['created' => 1, 'deadline' => 2, 'outcome' => 3, 'quantity' => 2, 'unsold' => 0, 'eligible' => true],
        ['created' => 1, 'deadline' => 2, 'outcome' => 3, 'quantity' => 8, 'unsold' => 1, 'eligible' => true],
        ['created' => 0, 'deadline' => 2, 'outcome' => 3, 'quantity' => 2, 'unsold' => 0, 'eligible' => true],
        ['created' => 1, 'deadline' => 2, 'outcome' => 3, 'quantity' => 8, 'unsold' => 1, 'eligible' => false],
        ['created' => 1, 'deadline' => 3, 'outcome' => 2, 'quantity' => 2, 'unsold' => 0, 'eligible' => true],
        ['created' => 1, 'deadline' => 2, 'outcome' => null, 'quantity' => 8, 'unsold' => null, 'eligible' => true],
        ['created' => 1, 'deadline' => 2, 'outcome' => 3, 'quantity' => 2, 'unsold' => 0, 'eligible' => true, 'archived' => true],
        ['created' => 1, 'deadline' => 2, 'outcome' => 3, 'quantity' => 8, 'unsold' => 1, 'eligible' => true, 'deadline_changed' => true],
        ['created' => 1, 'deadline' => 300, 'outcome' => 301, 'quantity' => 8, 'unsold' => 1, 'eligible' => true],
    ];

    foreach ($cases as $index => $case) {
        $createdAt = $freezeTime->copy()->addMinutes($case['created']);
        $deadline = $freezeTime->copy()->addMinutes($case['deadline']);
        $listing = FoodListing::create([
            'vendor_outlet_id' => $outlet->id,
            'item_name' => 'Independent Meal ' . $index,
            'category' => 'Food',
            'quantity' => 1,
            'original_price' => 10,
            'discounted_price' => 5,
            'pickup_start_at' => $createdAt,
            'expiry_time' => $deadline,
            'status' => 'expired',
        ]);
        $outcomeAt = null;
        if ($case['outcome'] !== null) {
            $outcomeAt = $freezeTime->copy()->addMinutes($case['outcome']);
        }
        $snapshot = FoodListingPredictionSnapshot::create([
            'food_listing_id' => $listing->id,
            'category' => 'Food',
            'initial_quantity' => $case['quantity'],
            'original_price' => 10,
            'discounted_price' => 5,
            'pickup_start_at' => $createdAt,
            'pickup_deadline_at' => $deadline,
            'unsold_quantity' => $case['unsold'],
            'outcome_recorded_at' => $outcomeAt,
            'eligible_for_training' => $case['eligible'],
        ]);
        $snapshot->created_at = $createdAt;
        $snapshot->save();
        if (!empty($case['archived'])) {
            $listing->delete();
        }
        if (!empty($case['deadline_changed'])) {
            $listing->update(['expiry_time' => $deadline->copy()->addMinute()]);
        }
    }

    $candidatePath = 'prediction-models/independent-candidate.rbx';
    $candidateContents = Storage::disk('local')->get($candidatePath);
    $result = $service->evaluateCandidate();

    expect($result['status'])->toBe('evaluated');
    expect($result['test_count'])->toBe(2);
    expect($result['correct_predictions'])->toBe(2);
    expect($result['correct_baseline_predictions'])->toBe(1);
    expect($result['test_no_unsold_count'])->toBe(1);
    expect($result['test_unsold_count'])->toBe(1);
    expect($result['incorrect_unsold_predictions'])->toBe(0);
    expect($result['missed_unsold_predictions'])->toBe(0);
    expect(Storage::disk('local')->get($candidatePath))->toBe($candidateContents);
    Storage::disk('local')->assertMissing('prediction-models/food-listing-risk.rbx');
});

test('independent evaluation rejects a candidate with changed input names', function () {
    Storage::fake('local');
    $now = Carbon::parse('2026-12-20 09:00:00', config('app.timezone'));
    $this->travelTo($now);
    $examples = [];
    for ($i = 0; $i < 20; $i++) {
        $examples[] = independentEvaluationExample($now->copy()->subHours(2), $now->copy()->subHour(), $i % 2 === 1);
    }
    $trainingDataService = app(FoodListingTrainingDataService::class);
    $dataset = $trainingDataService->makeLabeledDataset($examples);
    $tree = app(\App\Services\FoodListingModelTrainingService::class)->train($dataset);
    $tree->setIndependentEvaluation([
        'frozen_at' => $now->toIso8601String(),
        'baseline_label' => 'no_unsold_quantity',
        'features' => ['different_input'],
    ]);
    Storage::disk('local')->makeDirectory('prediction-models');
    $path = Storage::disk('local')->path('prediction-models/independent-candidate.rbx');
    $persisted = new \Rubix\ML\PersistentModel($tree, new \Rubix\ML\Persisters\Filesystem($path));
    $persisted->save();

    expect(app(FoodListingIndependentEvaluationService::class)->evaluateCandidate()['status'])->toBe('features_changed');
});

test('independent evaluation requires admin access and retains report filters', function () {
    Storage::fake('local');
    $this->post(route('admin.reports.evaluate-risk-candidate'))->assertRedirect(route('login'));
    $consumer = User::factory()->create(['role' => 'consumer']);
    $this->actingAs($consumer)->post(route('admin.reports.evaluate-risk-candidate'))->assertRedirect(route('dashboard'));

    $service = Mockery::mock(FoodListingIndependentEvaluationService::class);
    $service->shouldReceive('evaluateCandidate')->once()->andReturn(['status' => 'no_outcomes']);
    $this->app->instance(FoodListingIndependentEvaluationService::class, $service);
    $filters = ['from_date' => '2026-11-01', 'to_date' => '2026-11-30'];
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->post(route('admin.reports.evaluate-risk-candidate'), $filters)
        ->assertRedirect(route('admin.reports', $filters))
        ->assertSessionHas('independent_evaluation_result', ['status' => 'no_outcomes']);
});


test('the admin report explains when no later outcomes are available', function () {
    Storage::fake('local');
    $candidateService = Mockery::mock(FoodListingIndependentEvaluationService::class);
    $candidateService->shouldReceive('getCandidateDetails')->once()->andReturn([
        'frozen_at_display' => '20 Dec 2026, 9:00:00 AM',
        'training_count' => 20,
    ]);
    $this->app->instance(FoodListingIndependentEvaluationService::class, $candidateService);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->withSession(['independent_evaluation_result' => ['status' => 'no_outcomes']])
        ->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('No eligible later listings have a recorded outcome yet.')
        ->assertSee('Report filters do not limit its results.');
});

test('the admin report displays independent results without approving the candidate', function () {
    Storage::fake('local');
    $candidateService = Mockery::mock(FoodListingIndependentEvaluationService::class);
    $candidateService->shouldReceive('getCandidateDetails')->once()->andReturn([
        'frozen_at_display' => '20 Dec 2026, 9:00:00 AM',
        'training_count' => 20,
    ]);
    $this->app->instance(FoodListingIndependentEvaluationService::class, $candidateService);
    $result = [
        'status' => 'evaluated',
        'test_count' => 2,
        'correct_predictions' => 2,
        'correct_baseline_predictions' => 1,
        'test_no_unsold_count' => 1,
        'test_unsold_count' => 1,
        'correct_no_unsold_predictions' => 1,
        'correct_unsold_predictions' => 1,
        'incorrect_unsold_predictions' => 0,
        'missed_unsold_predictions' => 0,
    ];

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->withSession(['independent_evaluation_result' => $result])
        ->get(route('admin.reports'))
        ->assertOk()
        ->assertSee('Correct predictions')
        ->assertSee('2 of 2')
        ->assertSee('Baseline correct')
        ->assertSee('1 of 2')
        ->assertSee('These results do not approve the tree or replace the normal prediction model.');
});
