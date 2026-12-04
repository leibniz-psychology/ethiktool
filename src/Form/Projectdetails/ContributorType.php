<?php

namespace App\Form\Projectdetails;

use App\Abstract\ControllerAbstract;
use App\Abstract\TypeAbstract;
use App\Traits\Contributors\ContributorsTrait;
use Symfony\Component\Form\FormBuilderInterface;
use Traversable;

class ContributorType extends TypeAbstract
{
    use ContributorsTrait;

    private array $tasks;
    private string $committeeType;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $dummyParams = $options[self::dummyParams];
        $this->committeeType = $options[self::committeeType];
        $tasks = $dummyParams[self::taskNode];
        $this->tasks = array_keys($tasks);
        foreach ($tasks as $task) {
            foreach ($task as $key => $value) {
                $this->addFormElement($builder,$key,'checkbox',$value);
            }
        }
        $builder->setDataMapper($this);
        $this->addDummyForms($builder);
    }

    public function mapDataToForms(mixed $viewData, Traversable $forms): void
    {
        $forms = iterator_to_array($forms);
        foreach ($this->tasks as $tasksNode) {
            $tasks = $viewData[$tasksNode];
            if ($tasks!=='') {
                foreach (explode(',',$tasks) as $contributor) {
                    $forms[$tasksNode.$contributor]->setData(true);
                }
            }
        }
    }

    public function mapFormsToData(Traversable $forms, mixed &$viewData): void
    {
        $forms = iterator_to_array($forms);
        $viewData = array_fill_keys(array_diff(self::tasksNodes,in_array($this->committeeType,self::committeeSupervisor, true) ? [] : [self::taskSupervision]),'');
        $noForms = ['language',ControllerAbstract::submitDummy,ControllerAbstract::loadInput];
        foreach ($forms as $key => $element) {
            if (!in_array($key,$noForms,true) && $element->getData()) {
                $viewData[$this->splitStringByInt($key)] .= ','.$this->splitStringByInt($key,false);
            }

        }
        foreach ($this->tasks as $task) {
            $contributor = $viewData[$task];
            if ($contributor!=='') {
                $viewData[$task] = substr($contributor,1); // remove first comma
            }
        }
    }

    /** Finds the first digit in a string and splits it at that position. There must only be digits after the first digit.
     * @param string $input string to be split
     * @param bool $returnString if true, then the substring from to start to first digit (exclusive) is returned, else the substring from first digit (inclusive) to end as an int
     * @return string|int either the part before the digit(s) or the digit(s), depending on $returnString
     */
    private function splitStringByInt(string $input, bool $returnString = true): string|int
    {
        $intPos = strcspn($input,'0123456789');
        return $returnString ? substr($input,0,$intPos) : (int)(substr($input,$intPos));
    }
}