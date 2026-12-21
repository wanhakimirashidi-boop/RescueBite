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
- 🟩 **Baseline example**: 30 training listings have no quantity left and 20 have some left → `$baselineLabel = no_unsold_quantity` for every test listing. It is the most common answer, not an average.
- 🟩 **Example**: tree gets `4 of 6` correct; baseline gets `3 of 6` correct.
- 🟨 Evaluation checks require at least 10 test examples, at least 2 of each answer, at least one correct prediction for each outcome, and a tree score above the baseline. These initial checks do **not** guarantee real-world accuracy. If identical test inputs with different outcomes make a score above baseline impossible, training reports that specific limitation.
- [FoodListingModelTrainingService.php](app/Services/FoodListingModelTrainingService.php): receives `$trainingDataset`, trains Rubix `ClassificationTree`, and returns `$decisionTree`.
- After evaluation passes, `$evaluationResult['decision_tree']` gives the workflow the **same** `$decisionTree` that answered the test listings. The test listings were not used to train it.
- [FoodListingModelStorageService.php](app/Services/FoodListingModelStorageService.php): saves `$decisionTree` and loads it later from `storage/app/private/prediction-models/food-listing-risk.rbx`.
- [FoodListingRiskTree.php](app/MachineLearning/FoodListingRiskTree.php) extends the Rubix tree and keeps the evaluation counts inside the same saved model. The Admin report shows these saved-model results separately from a new training attempt. Older models can still load but may have no saved test results.

```php
$decisionTree = $evaluationResult['decision_tree'];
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
  - `$riskPredictions['predictions']` = listing details, snapshot initial quantity, and each tree answer. The report shows the live listing quantity separately as Available Now.
  - 🟨 The prediction estimates whether **any quantity** will remain unreserved at the **pickup deadline**. It does not predict an exact quantity or whether reserved food will be collected.
- If no model exists or the saved model cannot be loaded, the Admin report displays the model-unavailable message and eligible recorded outcome counts across all outlets. Loading errors are recorded for troubleshooting. The outlet filter applies to predictions; historical report date filters do not.

7. **Commands for checking the flow**

```bash
php artisan food-listings:training-summary
php artisan food-listings:evaluate-risk-model
php artisan food-listings:train-risk-model
php artisan food-listings:demonstrate-risk-evaluation
```

- `training-summary` = counts eligible recorded snapshots for each answer. It also counts groups where the tree receives the same five inputs but the recorded outcomes differ. Different outcomes can happen naturally; they do not automatically indicate incorrect data.
- `evaluate-risk-model` = evaluates recorded examples without saving a model. It also shows the maximum correct answers possible on that test set for a deterministic model using the same inputs: each group of matching inputs can receive only one answer. This limit describes the test set, not real-world accuracy.
- `train-risk-model` = trains and evaluates a model, then saves that same model if initial checks pass. A successful later run replaces the existing model. If a check fails, the command explains the first failed check; no new model is saved.
- Admin can also select **Train Prediction Model** in Reports. The POST route calls `AdminReportController::trainRiskModel()`, which runs the same workflow and displays whether the model was saved. Training uses all outlets, even when the report is filtered. The result includes the test counts from that same attempt; the trained tree itself is not sent to the session.

- 🟨 **Experimental preview:** Admin can select **Show Experimental Preview** in Reports. `web.php` → `AdminReportController::previewRiskModel()` → `FoodListingModelEvaluationService::evaluate()` → `AdminFoodListingRiskService::getPredictionsForTree()` → `reports.blade.php`.
  - `$evaluationResult['decision_tree']` is the same Rubix tree used for the displayed test counts and the preview predictions. It is not saved; the normal saving checks remain unchanged.
  - The preview shows up to 20 eligible active listings, respects the outlet filter, and does not use historical report date filters. It disappears after a later refresh. The warning and test counts describe its limitations.

- `demonstrate-risk-evaluation` = uses generated examples **in memory only**. It shows how many predictions were correct for each recorded outcome. Its result is not real-world accuracy and does not change the report data.

> 🟨 **Current status:** The model has been evaluated using recorded project listings, and the flow has automated synthetic tests. Neither establishes reliable performance on future real-world listings.
>
> **Pickup deadline:** `food_listings.expiry_time`. **Food expiry:** `food_listings.food_expiry_at`. The ML outcome uses the pickup deadline.


8. **How Rubix decision tree connects to RescueBite**

- 🟦 **Workflow & Purpose**
  - Rubix ML is the external PHP package. RescueBite prepares the listing information and calls Rubix; we do not edit the files in `vendor/rubix/ml`.
  - A decision tree learns checks from the training examples. A check might be: "Is the initial quantity greater than 4?" The tree's actual checks depend on its training data.
  - Rubix compares possible checks using **Gini impurity**: it prefers splits that make each group's recorded answers less mixed, accounting for group size. See [CART.php](vendor/rubix/ml/src/Graph/Trees/CART.php) and [ClassificationTree.php](vendor/rubix/ml/src/Classifiers/ClassificationTree.php).
  - 🟩 **Example only**: quantities `2, 3` had no quantity left; `7, 8` had some left. A check such as `quantity <= 5` separates the answers into two groups. A listing with quantity `7` follows the second group → `has_unsold_quantity`. The actual tree's checks may differ.

  - 🟩 **Example only**: initial quantity `5` -> follow a learned check -> prediction `has_unsold_quantity`. This example is not a real model result.

- **RescueBite prepares the information** - [FoodListingTrainingDataService.php](app/Services/FoodListingTrainingDataService.php)
  - `$samples` = original category, initial quantity, original price, discounted price, and pickup deadline day, in a fixed order.
  - `$labels` = recorded answers for those samples: `no_unsold_quantity` OR `has_unsold_quantity`.
  - `Labeled` is the Rubix dataset class that receives the matching samples and labels.

```php
return new Labeled($samples, $labels);
```

- **Rubix learns** - [FoodListingModelTrainingService.php](app/Services/FoodListingModelTrainingService.php) calls [Rubix ClassificationTree.php](vendor/rubix/ml/src/Classifiers/ClassificationTree.php).
  - `$trainingDataset` = Rubix dataset containing the selected listing samples and their recorded answers.
  - `$decisionTree` = the Rubix model. The first value `3` limits its maximum height; `$featureCount` lets Rubix consider all dataset features at each split. With our five inputs, `$featureCount` is `5`.
  - Rubix `train()` checks the dataset and calls its own `grow()` method to build the tree.

```php
$featureCount = $trainingDataset->numFeatures();
$decisionTree = new FoodListingRiskTree(3, 5, 1e-7, $featureCount);
$decisionTree->train($trainingDataset);
```

- **Rubix predicts** - [FoodListingRiskPredictionService.php](app/Services/FoodListingRiskPredictionService.php)
  - `$sample` = one current listing's original snapshot details in the same order as training.
  - `Unlabeled` gives Rubix the listing details without the answer. Rubix `predict()` returns a list of predicted answers.
  - `$predictions[0]` = the answer for this one listing: `no_unsold_quantity` OR `has_unsold_quantity`.

```php
$predictions = $decisionTree->predict(new Unlabeled([$sample]));
return $predictions[0];
```

- 🟨 The model learns from the provided examples; it is not guaranteed to be correct. The synthetic demo follows an invented rule and does not establish accuracy for real listings.

9. **Meaning of the recorded answers**

- `no_unsold_quantity` = **no quantity left unreserved** at the pickup deadline (`unsold_quantity = 0`).
- `has_unsold_quantity` = **some quantity left unreserved** at the pickup deadline (`unsold_quantity > 0`).
- 🟨 Reserved does not mean collected: a reservation may later be unclaimed. The listing outcome and an expired reservation are different report values.
- Evaluation's `test_no_unsold_count` and `test_unsold_count` count **listings**, not the total food quantity.

10. **Investigating item name and outlet**

- 🟦 The current snapshot does not store item name or outlet ID; they are available through the related food listing. The normal vendor edit flow marks the snapshot ineligible, but changes outside that flow may not preserve the original values.
- 🟨 In the current 19-listing test, every listing has a different item name, but 16 names did not appear in the earlier training examples. All 19 belong to the same outlet. Unique names alone do not mean the tree can learn their outcomes.
- 🟩 An exploratory split within the older history used 50 training listings and 15 validation listings. Existing inputs scored 10/15; adding item name scored 6/15; adding outlet scored 9/15 but did not correctly identify any listing with no quantity left unreserved. This small comparison does not establish future accuracy.
- 🟨 The pickup-window length was also tried on that same earlier split: 6/15, with none of the 9 listings that had quantity left correctly identified. It was not added; this small comparison is not a final evaluation.
- 🟨 Because the existing 19-listing test was inspected during investigation, a later independent test is needed before claiming final model performance. No candidate input was added or saved as a model from this comparison.


11. **Short FYP walkthrough**

- 🟦 Vendor creates a listing → RescueBite stores the original category, quantity, prices and pickup deadline in a snapshot.
- 🟦 After the pickup deadline (`expiry_time`), RescueBite records the quantity left **unreserved**. Reserved food is not necessarily collected.
- 🟦 Older eligible snapshots teach the Rubix decision tree; later snapshots test its answers against recorded outcomes and the most common training answer (baseline).
- 🟨 **Show Experimental Preview** uses that same evaluated tree for active listings. It is not saved and must not be presented as a reliable model.
- 🟨 **Train Prediction Model** saves a tree only when its initial checks pass. The current evaluation has not established reliable real-world performance.


12. **Freeze a tree for independent evaluation**

- 🟦 Admin selects **Freeze Tree** in Reports → `AdminReportController::freezeRiskCandidate()` → [FoodListingIndependentEvaluationService.php](app/Services/FoodListingIndependentEvaluationService.php).
- `$trainingCutoff` = time before training starts. Only snapshots created and outcomes recorded **before** this time enter `$trainingExamples`.
- `$frozenAt` = time after training finishes. A future evaluation must use listings created **strictly after** this time. Their outcomes must be recorded after their pickup deadlines.
- The tree, cutoff, training counts, baseline answer, and feature names are saved together in `storage/app/private/prediction-models/independent-candidate.rbx`. This is **not** the normal prediction model; an existing frozen tree cannot be overwritten by the button.
- 🟦 **Evaluate Later Listings** loads that same frozen tree. It selects eligible snapshots created strictly after `$frozenAt`, with an outcome recorded at or after their pickup deadline. It excludes edited or archived listings, mismatched deadlines, and outcomes that are not yet due.
- `$predictions` = frozen tree answers; `$recordedOutcomes` = later recorded answers; `$baselineLabel` = most common outcome stored when the tree was frozen. The report shows their correct counts for all outlets.
- 🟨 No completed later outcomes means there is nothing to evaluate yet. Results do not automatically approve the tree or replace the normal prediction model, and a small or repeatedly inspected test does not establish real-world accuracy. Keep feature extraction unchanged during this evaluation; the feature-name check alone cannot detect every code change.

13. **Why the two test results differ**

- 🟦 **Preview Tree: Test Result** tests the temporary tree used by the experimental preview. It trains on older eligible snapshots and tests on later snapshots from the current history. The tree is not saved.
- 🟦 **Frozen Tree: Later Listing Results** tests the separate tree saved when **Freeze Tree** was clicked. It uses eligible listings created after that freeze time.
- 🟨 The trees and test listings differ, so their scores can differ. The frozen-tree result does not measure the preview tree or approve a normal prediction model.
- Example checked on 22 Dec 2026: the frozen tree predicted 19 of 37 later listings correctly; the baseline predicted 21 of 37. These are demonstration results, not a guarantee of future accuracy.

14. **Demo sequence**

1. 🟦 In Admin Reports, click **Show Experimental Preview**. Show one listing and its predicted reservation outcome at the pickup deadline.
2. 🟦 Open **Preview Tree: Test Result**. Compare the tree's correct predictions with the baseline; the baseline always chooses the most common training outcome.
3. 🟦 Open **Frozen Tree: Later Listing Results** and click **Evaluate Later Listings**. Explain that this is a separate frozen tree tested on listings created after it was frozen.
4. 🟨 If showing **Train Prediction Model**, explain that it trains and tests a new tree. It saves the normal model only if the checks pass; the result may be that no model is saved.
5. 🟨 Predictions concern unreserved quantity at the pickup deadline, not completed collection. Both trees are experimental and may be wrong.
