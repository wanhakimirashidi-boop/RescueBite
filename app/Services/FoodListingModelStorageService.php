<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Rubix\ML\Classifiers\ClassificationTree;
use Rubix\ML\PersistentModel;
use Rubix\ML\Persisters\Filesystem;

class FoodListingModelStorageService
{
    // Saves a trained decision tree to the application's private local storage.
    public function save(ClassificationTree $decisionTree): void
    {
        // check if $decisionTree has been trained
        if (!$decisionTree->trained()) {
            throw new InvalidArgumentException('The decision tree must be trained before it can be saved.');
        }

        // and save into Rubix private storage
        
        $modelPath = Storage::disk('local')->path('prediction-models/food-listing-risk.rbx');
        File::ensureDirectoryExists(dirname($modelPath));

        $persistentModel = new PersistentModel($decisionTree, new Filesystem($modelPath));
        $persistentModel->save();
    }

    // Loads the previously saved decision tree, or returns null if no model exists
    public function load(): ?ClassificationTree
    {
        $modelPath = Storage::disk('local')->path('prediction-models/food-listing-risk.rbx');

        if (!is_file($modelPath)) {
            return null;
        }

        // error handling if saved model cannot be read
        try {
            $persistentModel = PersistentModel::load(new Filesystem($modelPath));
            $decisionTree = $persistentModel->base();
        } catch (\Throwable $exception) {
            report($exception);

            return null;
        }

        if (!$decisionTree instanceof ClassificationTree || !$decisionTree->trained()) {
            return null;
        }

        return $decisionTree;
    }
}
