<?php

use App\Models\User;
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
        ->assertSessionHas('risk_candidate_success', 'Candidate frozen. It has not yet been independently evaluated.');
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
        ->assertSee('Candidate frozen: 20 Dec 2026, 9:00:00 AM')
        ->assertSee('Training listings: 20. Independent evaluation is not yet available.')
        ->assertDontSee('Freeze Evaluation Candidate');
});
