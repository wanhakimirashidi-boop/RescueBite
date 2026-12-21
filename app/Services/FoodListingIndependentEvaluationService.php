<?php

namespace App\Services;

use App\MachineLearning\FoodListingRiskTree;
use App\Models\FoodListingPredictionSnapshot;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Rubix\ML\Datasets\Unlabeled;
use Rubix\ML\PersistentModel;
use Rubix\ML\Persisters\Filesystem;
use RuntimeException;

class FoodListingIndependentEvaluationService
{
    protected $trainingDataService;
    protected $trainingService;

    public function __construct(
        FoodListingTrainingDataService $trainingDataService,
        FoodListingModelTrainingService $trainingService
    ) {
        $this->trainingDataService = $trainingDataService;
        $this->trainingService = $trainingService;
    }

    // Freezes old tree to compare with new upcoming listing
    public function freezeCandidate(): string
    {
        $candidatePath = Storage::disk('local')->path('prediction-models/independent-candidate.rbx');
        File::ensureDirectoryExists(dirname($candidatePath));
        $lockFile = fopen(dirname($candidatePath) . '/independent-candidate.lock', 'c');

        if (!$lockFile) {
            throw new RuntimeException('Unable to open the independent candidate lock.');
        }

        if (!flock($lockFile, LOCK_EX | LOCK_NB)) {
            fclose($lockFile);

            return 'busy';
        }

        try {
            if (is_file($candidatePath)) {
                return 'already_exists';
            }

            // Exclude the current second because database timestamps may not store fractions
            $trainingCutoff = now()->startOfSecond();
            $trainingExamples = [];
            $noUnsoldCount = 0;
            $unsoldCount = 0;

            foreach ($this->trainingDataService->getTrainingExamples() as $example) {
                if ($example['snapshot_created_at']->lessThan($trainingCutoff)
                    && $example['outcome_recorded_at']->lessThan($trainingCutoff)) {
                    $trainingExamples[] = $example;
                    if ($example['has_unsold_quantity']) {
                        $unsoldCount++;
                    } else {
                        $noUnsoldCount++;
                    }
                }
            }

            $trainingDataset = $this->trainingDataService->makeLabeledDataset($trainingExamples);
            $decisionTree = $this->trainingService->train($trainingDataset);

            if (!$decisionTree) {
                return 'insufficient_data';
            }

            $baselineLabel = 'no_unsold_quantity';
            if ($unsoldCount > $noUnsoldCount) {
                $baselineLabel = 'has_unsold_quantity';
            }

            // Future test listings must be created strictly after this time
            $frozenAt = now()->startOfSecond();
            if ($frozenAt->lessThan($trainingCutoff)) {
                throw new RuntimeException('The system clock moved backwards during candidate preparation.');
            }

            $decisionTree->setIndependentEvaluation([
                'training_cutoff' => $trainingCutoff->toIso8601String(),
                'frozen_at' => $frozenAt->toIso8601String(),
                'training_count' => count($trainingExamples),
                'no_unsold_count' => $noUnsoldCount,
                'unsold_count' => $unsoldCount,
                'baseline_label' => $baselineLabel,
                'features' => FoodListingTrainingDataService::FEATURE_NAMES,
            ]);

            $persistentModel = new PersistentModel($decisionTree, new Filesystem($candidatePath));
            $persistentModel->save();

            return 'candidate_frozen';
        } finally {
            flock($lockFile, LOCK_UN);
            fclose($lockFile);
        }
    }

    // Compares the frozen candidate (tree) with completed listings created after it was frozen
    public function evaluateCandidate(): array
    {
        $candidatePath = Storage::disk('local')->path('prediction-models/independent-candidate.rbx');

        if (!is_file($candidatePath)) {
            return ['status' => 'no_candidate'];
        }

        $persistentModel = PersistentModel::load(new Filesystem($candidatePath));
        $decisionTree = $persistentModel->base();

        if (!$decisionTree instanceof FoodListingRiskTree || !$decisionTree->trained()) {
            return ['status' => 'unavailable'];
        }

        $candidateDetails = $decisionTree->getIndependentEvaluation();
        if (!$candidateDetails || !isset($candidateDetails['frozen_at'], $candidateDetails['baseline_label'], $candidateDetails['features'])) {
            return ['status' => 'unavailable'];
        }

        if ($candidateDetails['features'] !== FoodListingTrainingDataService::FEATURE_NAMES) {
            return ['status' => 'features_changed'];
        }

        $baselineLabel = $candidateDetails['baseline_label'];
        if (!in_array($baselineLabel, ['no_unsold_quantity', 'has_unsold_quantity'], true)) {
            return ['status' => 'unavailable'];
        }

        $frozenAt = Carbon::parse($candidateDetails['frozen_at'])->setTimezone(config('app.timezone'));
        if ($frozenAt->greaterThan(now())) {
            return ['status' => 'clock_error'];
        }

        // Ignore edited, archived, not-yet-due, and inconsistent listing outcomes.
        $snapshots = FoodListingPredictionSnapshot::where('eligible_for_training', true)
            ->where('created_at', '>', $frozenAt)
            ->whereNotNull('outcome_recorded_at')
            ->whereNotNull('unsold_quantity')
            ->where('pickup_deadline_at', '<=', now())
            ->where('outcome_recorded_at', '<=', now())
            ->whereColumn('pickup_deadline_at', '>', 'created_at')
            ->whereColumn('outcome_recorded_at', '>=', 'pickup_deadline_at')
            ->whereHas('foodListing', function ($listingQuery) {
                $listingQuery->whereNull('food_listings.deleted_at')
                    ->whereColumn('food_listings.expiry_time', 'food_listing_prediction_snapshots.pickup_deadline_at');
            })
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        if ($snapshots->isEmpty()) {
            return ['status' => 'no_outcomes'];
        }

        $samples = [];
        $recordedOutcomes = [];
        foreach ($snapshots as $snapshot) {
            $features = $this->trainingDataService->getSnapshotFeatures($snapshot);
            $samples[] = $this->trainingDataService->makeSample($features);
            $recordedOutcome = 'no_unsold_quantity';
            if ($snapshot->unsold_quantity > 0) {
                $recordedOutcome = 'has_unsold_quantity';
            }
            $recordedOutcomes[] = $recordedOutcome;
        }

        $predictions = $decisionTree->predict(new Unlabeled($samples));
        $correctPredictions = 0;
        $correctBaselinePredictions = 0;
        $noUnsoldCount = 0;
        $unsoldCount = 0;
        $correctNoUnsoldPredictions = 0;
        $correctUnsoldPredictions = 0;

        foreach ($recordedOutcomes as $i => $recordedOutcome) {
            if ($recordedOutcome === 'has_unsold_quantity') {
                $unsoldCount++;
            } else {
                $noUnsoldCount++;
            }

            if ($predictions[$i] === $recordedOutcome) {
                $correctPredictions++;
                if ($recordedOutcome === 'has_unsold_quantity') {
                    $correctUnsoldPredictions++;
                } else {
                    $correctNoUnsoldPredictions++;
                }
            }

            if ($baselineLabel === $recordedOutcome) {
                $correctBaselinePredictions++;
            }
        }

        return [
            'status' => 'evaluated',
            'test_count' => count($recordedOutcomes),
            'correct_predictions' => $correctPredictions,
            'correct_baseline_predictions' => $correctBaselinePredictions,
            'test_no_unsold_count' => $noUnsoldCount,
            'test_unsold_count' => $unsoldCount,
            'correct_no_unsold_predictions' => $correctNoUnsoldPredictions,
            'correct_unsold_predictions' => $correctUnsoldPredictions,
            'incorrect_unsold_predictions' => $noUnsoldCount - $correctNoUnsoldPredictions,     // show both type of incorrect predictions (here and below it)
            'missed_unsold_predictions' => $unsoldCount - $correctUnsoldPredictions,
        ];
    }

    // Reads the candidate's stored details for the Admin report
    public function getCandidateDetails(): ?array
    {
        $candidatePath = Storage::disk('local')->path('prediction-models/independent-candidate.rbx');

        if (!is_file($candidatePath)) {
            return null;
        }

        try {
            $persistentModel = PersistentModel::load(new Filesystem($candidatePath));
            $decisionTree = $persistentModel->base();

            if (!$decisionTree instanceof FoodListingRiskTree || !$decisionTree->trained()) {
                return ['unavailable' => true];
            }

            $details = $decisionTree->getIndependentEvaluation();
            if (!$details || !isset($details['frozen_at'], $details['training_count'])) {
                return ['unavailable' => true];
            }

            $details['frozen_at_display'] = Carbon::parse($details['frozen_at'])
                ->setTimezone(config('app.timezone'))
                ->format('d M Y, g:i:s A');

            return $details;
        } catch (\Throwable $exception) {
            report($exception);

            return ['unavailable' => true];
        }
    }
}
