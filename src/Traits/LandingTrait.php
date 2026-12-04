<?php

namespace App\Traits;

trait LandingTrait
{
    use PageTrait; // for dummyParams in LandingType

    protected const string isMeasure = 'isMeasure';
    protected const string newElement = 'new';
    protected const string isProjectdetails = 'isProjectdetails';
    protected const string editName = 'editText'; // prefix for the IDs of the text fields for editing the group name.
}
