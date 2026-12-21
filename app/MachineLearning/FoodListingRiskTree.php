<?php

namespace App\MachineLearning;

use Rubix\ML\Classifiers\ClassificationTree;

// A Rubix decision tree that also retains the results of its evaluation
// purpose is to hold $evaluationMetrics
class FoodListingRiskTree extends ClassificationTree
{
    protected ?array $evaluationMetrics = null;
    protected ?array $independentEvaluation = null;

    public function setEvaluationMetrics(array $evaluationMetrics): void
    {
        $this->evaluationMetrics = $evaluationMetrics;
    }

    public function setIndependentEvaluation(array $independentEvaluation): void
    {
        $this->independentEvaluation = $independentEvaluation;
    }

    public function getIndependentEvaluation(): ?array
    {
        return $this->independentEvaluation;
    }

    public function getEvaluationMetrics(): ?array
    {
        return $this->evaluationMetrics;
    }
}
