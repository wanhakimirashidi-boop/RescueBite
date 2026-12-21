<?php

namespace App\Services;

use App\MachineLearning\FoodListingRiskTree;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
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
                'features' => ['category', 'initial_quantity', 'original_price', 'discounted_price', 'pickup_day_of_week'],
            ]);

            $persistentModel = new PersistentModel($decisionTree, new Filesystem($candidatePath));
            $persistentModel->save();

            return 'candidate_frozen';
        } finally {
            flock($lockFile, LOCK_UN);
            fclose($lockFile);
        }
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
