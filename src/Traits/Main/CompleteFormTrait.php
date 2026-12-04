<?php

namespace App\Traits\Main;

use App\Traits\PageTrait;
use Symfony\Component\HttpFoundation\Session\Session;

trait CompleteFormTrait
{
    use PageTrait;

    protected const string consent = 'consent';
    protected const string bias = 'bias';
    protected const string noBias = 'noBias';
    protected const string biasParticipate = 'participate';
    protected const string biasAccess = 'access';
    protected const array biasTypes = ['noBias','participate','access']; // values must equal the values of the preceding variables
    protected const string consentFurther = 'consentFurther';

    // functions

    /** Creates the string for instructions on how to proceed.
     * @param Session $session current session
     * @param bool $isTool true if the string should be created for the tool, false otherwise
     * @param bool $isSupervisor true if a supervisor is needed, false otherwise
     * @return string string for instructions on how to proceed
     */
    protected function getFinishEndText(Session $session, bool $isTool, bool $isSupervisor): string
    {
        return $this->translateString('completeForm.finish.text.end.text',array_merge($session->get(self::committeeParams),[self::fileName => $session->get(self::fileName), 'curDate' => $this->getCurrentTime()->format('Ymd'), 'isTool' => $this->getStringFromBool($isTool), 'isSupervisor' => $this->getStringFromBool($isSupervisor)]));
    }
}
