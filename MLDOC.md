# Explains the ML workflows and sequence

1. **Vendor creates a listing**

- **Workflow & Purpose**
  - **[VendorController.php](app\Http\Controllers\VendorController.php)** saves `$foodListing` & create `$snapshot` with the original category, quantity, prices, and pickup deadline
- Authentication
  - If vendor edits/deletes listing, snapshot become elgible_for_training = 0

2. **System record the outcome**

- [RecordDueFoodListingOutcomes.php](app/Console/Commands/RecordDueFoodListingOutcomes.php) finds eligible snapshot after their **pickup deadline**
- Calls [FoodListingOutcomeService.php](app\Services\FoodListingOutcomeService.php) to save `$unsold_quantity` and `outcome_recorded_at` in the snapshot

3. **Prepare listing examples for ML**

- 🟦 **Workflow & Purpose**
  - [FoodListingTrainingDataService.php](app/Services/FoodListingTrainingDataService.php) reads eligible snapshots with recorded outcomes, from oldest to newest.
  - `$trainingExamples` = listing details **and** the recorded answer for each snapshot.
  - `$features` = original details: category, initial quantity, original price, discounted price, and pickup deadline day.
  - `$label` = recorded answer: `no_unsold_quantity` OR `has_unsold_quantity`.

```php
$features = $trainingExample['features'];
$samples[] = $this->makeSample($features);
$labels[] = $label;
```

- 🟩 **Example**: Food, initial quantity `5`, discounted price `RM5` → recorded answer `has_unsold_quantity`.
- `makeLabeledDataset()` sends `$samples` (listing details) and `$labels` (recorded answers) to Rubix `Labeled`.
- 🟨 The label is the answer after the pickup deadline; it is **not** included in the listing details sent as model input

4. **Evaluate, train & save the decision tree**

- 🟦 **Workflow & Purpose**
  - [TrainFoodListingRiskModel.php](app/Console/Commands/TrainFoodListingRiskModel.php) calls [FoodListingModelWorkflowService.php](app/Services/FoodListingModelWorkflowService.php).
  - `$trainingExamples` = eligible recorded snapshot examples.
  - `$evaluationResult` = how the tree performed on newer test listings compared with the baseline.

```php
$trainingExamples = $this->trainingDataService->getTrainingExamples();
$evaluationResult = $this->evaluationService->evaluate($trainingExamples);
```

- [FoodListingModelEvaluationService.php](app/Services/FoodListingModelEvaluationService.php): older examples are candidates for training; newer examples are kept for testing. Earlier outcomes recorded after the test period started are excluded from training.
- `$testLabels` = real test answers; `$predictions` = tree answers; `$baselineLabel` = most common **training** answer, used as a simple comparison.
- 🟩 **Example**: tree gets `4 of 6` correct; baseline gets `3 of 6` correct.
- 🟨 Evaluation checks require at least 10 test examples, at least 2 of each answer, and a tree score above the baseline. These initial checks do **not** guarantee real-world accuracy.
- [FoodListingModelTrainingService.php](app/Services/FoodListingModelTrainingService.php): receives `$trainingDataset`, trains Rubix `ClassificationTree`, and returns `$decisionTree`.
- After evaluation passes, the workflow trains a **new** tree using all eligible recorded examples; it is not the exact tree used during evaluation.
- [FoodListingModelStorageService.php](app/Services/FoodListingModelStorageService.php): saves `$decisionTree` and loads it later from `storage/app/private/prediction-models/food-listing-risk.rbx`.

```php
$trainingDataset = $this->trainingDataService->makeLabeledDataset($trainingExamples);
$decisionTree = $this->trainingService->train($trainingDataset);
$this->storageService->save($decisionTree);
```

5. **Predict an active listing**

- 🟦 **Workflow & Purpose**
  - [AdminFoodListingRiskService.php](app/Services/AdminFoodListingRiskService.php) loads the saved `$decisionTree` and finds eligible active listing snapshots.
  - [FoodListingRiskPredictionService.php](app/Services/FoodListingRiskPredictionService.php) gets `$features` from the original snapshot, changes them into an ordered `$sample`, and asks the tree for `$predictions`.

```php
$features = $this->trainingDataService->getSnapshotFeatures($snapshot);
$sample = $this->trainingDataService->makeSample($features);
$predictions = $decisionTree->predict(new Unlabeled([$sample]));
return $predictions[0];
```

- 🟩 **Example**: `$sample = ['Food', 5.0, 10.0, 5.0, 1]` → `$predictions[0]` may be `has_unsold_quantity`.
- 🟨 This is an **estimate** using the creation snapshot. It does not update its input for later reservations and is not a guaranteed outcome.

6. **Display the result to Admin**

- 🟦 **Workflow & Purpose**
  - [web.php](routes/web.php) → [AdminReportController.php](app/Http/Controllers/AdminReportController.php) → `AdminFoodListingRiskService.php` → [reports.blade.php](resources/views/admin/reports.blade.php).
  - `$riskPredictions['model_available']` = whether a trained model was loaded.
  - `$riskPredictions['predictions']` = listing details and each tree answer.
- If no model exists, the Admin report displays the model-unavailable message. The outlet filter applies to predictions; historical report date filters do not.

7. **Commands for checking the flow**

```bash
php artisan food-listings:training-summary
php artisan food-listings:evaluate-risk-model
php artisan food-listings:train-risk-model
php artisan food-listings:demonstrate-risk-evaluation
```

- `training-summary` = counts eligible recorded snapshots for each answer.
- `evaluate-risk-model` = evaluates available real recorded examples; it does not save a model.
- `train-risk-model` = evaluates and, if initial checks pass, trains and saves a model. A successful later run replaces the existing model.
- `demonstrate-risk-evaluation` = uses generated examples **in memory only**. Its result is not real-world accuracy and does not change the report data.

> 🟨 **Current status:** More suitable real listing outcomes and further verification are needed. The model and predictions have only been checked with synthetic test examples.
>
> **Pickup deadline:** `food_listings.expiry_time`. **Food expiry:** `food_listings.food_expiry_at`. The ML outcome uses the pickup deadline.
