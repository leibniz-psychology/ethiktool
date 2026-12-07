<?php

namespace App\Traits;

use DateTime;
use SimpleXMLElement;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Contains all variables, functions and methods that are used by forms (*Type classes) and by controllers. Each Trait for a specific page uses this Trait. The Type and Controller classes in turn use the page-specific Trait. */
trait PageTrait
{
    use ReviewProcessTrait;

    protected const string toolVersionAttr = 'toolVersion';
    protected const string toolVersion = '4.8.2';
    protected TranslatorInterface $translator;
    /** @var string session key for the committee type */
    protected const string committeeType = 'committeeType';
    /** @var string name of xml node for the committee */
    protected const string committee = 'committee';
    /** @var string name of the variable for session, forms, and views containing all committee parameters for, e.g., translations */
    protected const string committeeParams = 'committeeParams';
    /** @var string name of parameter indicating if current committee type is in beta status. */
    protected const string isCommitteeBeta = 'isCommitteeBeta';
    /** @var array committee translation keys and values. Keys: headings for optgroups. values: key-value pairs of committees. keys: translation keys. values: either the value or an array if two or more institutions share the same committee. Each element in this array is again a key-value pair. */
    protected const array committeeTypes = ['newForm.committee.headings.use' => ['newForm.committee.types.TUC' => 'TUC', 'newForm.committee.types.EUB' => 'EUB', 'newForm.committee.types.UPB' => 'UPB', 'newForm.committee.types.UH1' => 'UH1', 'newForm.committee.types.PHT' => 'PHT', 'newForm.committee.types.BTU' => 'BTU'], 'newForm.committee.headings.beta' => ['newForm.committee.types.JGU' => 'JGU', 'newForm.committee.types.DLR' => 'DLR', 'newForm.committee.types.TUD' => 'TUD', 'newForm.committee.types.PHHDSRH' => ['newForm.committee.types.PHHD' => 'PHHD', 'newForm.committee.types.SRH' => 'SRH'], 'newForm.committee.types.BICC' => 'BICC', 'newForm.committee.types.HTW' => 'HTW', 'newForm.committee.types.OL' => ['newForm.committee.types.UOL' => 'UOL', 'newForm.committee.types.JHS' => 'JHS', 'newForm.committee.types.HZO' => 'HZO', 'newForm.committee.types.OFFIS' => 'OFFIS', 'newForm.committee.types.HIFMB' => 'HIFMB', 'newForm.committee.types.DLRO' => 'DLRO', 'newForm.committee.types.IDMT' => 'IDMT', 'newForm.committee.types.DFKIO' => 'DFKIO'], 'newForm.committee.types.UHS' => 'UHS', 'newForm.committee.types.UTR' => 'UTR'], 'newForm.committee.headings.test' => ['newForm.committee.types.testCommittee' => 'testCommittee']];
    protected const array committeeNoMedicine = ['BICC','PHT']; // committees with disabled medicine. Values must equal the values of $committeeTypes
    protected const array committeeNoPrivacyTool = ['UPB','PHT']; // committees where the data privacy statement can not be created by the tool

    // constant variables
    protected const string passwordInput = 'passwordInput';
    protected const string requirements = 'requirements';
    protected const string technicalHint = 'technicalHint';
    protected const string committeeChange = 'committeeChange';
    /** Node name for nodes which indicate the selection of a radio button. */
    protected const string chosen = 'chosen'; // for nodes whose content indicates which answer was chosen, if any
    protected const string nameNode = 'name';
    protected const string descriptionNode = 'description'; // for nodes whose content is a description
    protected const string descriptionCap = 'Description';
    protected const string projectTitle = 'projectTitle';
    protected const string choiceTextHint = 'multiple.choiceTextHint'; // dropdowns and above disabled text fields
    protected const string dummyParams = 'dummy'; // dummy key for parameter that is passed to the options array of the Form Builder
    protected const string structureDescription = 'structureDescription';
    // node names
    protected const string studyNode = 'study';
    protected const string groupNode = 'group';
    protected const string measureTimePointNode = 'measureTimePoint';
    protected const string committeeEUB = 'EUB';
    protected const string committeeTUC = 'TUC';
    protected const string committeeTUD = 'TUD';
    protected const string committeeBICC = 'BICC';
    protected const string committeePHT = 'PHT';
    protected const string position = 'position';
    protected const string positionsStudent = 'student'; // must equal one of the keys in $positions
    protected const string positionsPhd = 'phd'; // must equal one of the keys in $positions
    protected const array positionsStudentPhd = ['student','phd']; // values must equal the values of the preceding variables
    protected const string positionOther = 'positionOther'; // must equal one of the keys in $positions
    protected const array positionsTypes = ['professorship' => 'multiple.position.professorship', 'scientific' => 'multiple.position.scientific', 'phd' => 'multiple.position.phd', 'student' => 'multiple.position.student', 'positionOther' => 'multiple.position.positionOther'];
    protected const array applicantContributorsInfosTypes = ['name', 'institution', 'department', 'professorship', 'eMail', 'position', 'phone'];
    protected const array committeeNoProfessorship = ['PHT']; // committees where no professorship is asked
    protected const string institutionInfo = 'institution'; // must equal one value in $applicantContributorsInfosTypes
    protected const string department = 'department'; // must equal one value in $applicantContributorsInfosTypes
    protected const string professorship = 'professorship'; // must equal one value in $applicantContributorsInfosTypes
    protected const array institutionPosition = ['institution','position']; // values must equals the values in $applicantContributorsInfosTypes
    protected const array institutionTypes = ['institutionSame' => 'multiple.infos.institutionTypes.institutionSame', 'institutionOther' => 'multiple.infos.institutionTypes.institutionOther'];
    protected const string institutionSameOption = 'multiple.infos.institutionTypes.institutionSame'; // must equal one value in $institutionTypes
    protected const string institutionSame = 'institutionSame'; // must equal one key in $institutionTypes
    protected const string institutionOther = 'institutionOther'; // must equal one key in $institutionTypes
    // contributor
    protected const string contributorNode = 'contributor';
    protected const string infosNode = 'infos';
    protected const string taskNode = 'tasks';
    // variables for adding hints that inputs on pages are going to be removed
    private const string pageNames = 'pageNames'; // key holding the page names with inputs
    private const string pageInputs = 'pageInputs'; // key holding the inputs that will be removed
    // session variables
    protected const string pdfParticipationArray = 'pdfParticipationArray'; // array of array with three elements containing the IDs of the participation documents to be created
    protected const string pdfParticipationCustom = 'pdfParticipationCustom'; // array with one sub-array for each study, group, and time point. Value for each time point is an array containing all values for which a custom pdf will be added

    // functions

    /** Gets the information keys for the contributors, i.e., eventually without professorship
     * @param string $committeeType current committee
     * @param bool $returnInfos if true, all information keys will be returned, otherwise only the mandatory ones
     * @return array information keys for the contributors
     */
    protected function getApplicantContributorsInfos(string $committeeType, bool $returnInfos = true): array
    {
        return array_values(array_diff($returnInfos ? self::applicantContributorsInfosTypes : ['name', 'institution', 'department', 'professorship', 'eMail'],in_array($committeeType,self::committeeNoProfessorship, true) ? [self::professorship] : [])); // mandatory infos must equal values from ContributorsTrait->$applicantContributorsInfosTypes and in the translation file (multiple->infos)
    }

    /** Gets the committee type.
     * @param Session $session current session
     * @return string committee type
     */
    protected function getCommitteeType(Session $session): string
    {
        return $session->get(self::committeeParams)[self::committeeType] ?? '';
    }

    /** Creates an array containing all committees that are currently in beta.
     * @return array<int, string> beta committees
     */
    protected function getCommitteeTypesBeta(): array
    {
        $committeesBeta = array_values(self::committeeTypes['newForm.committee.headings.beta']);
        $returnArray = [];
        foreach ($committeesBeta as $committee) {
            $returnArray = array_merge($returnArray,is_array($committee) ? array_values($committee) : [$committee]);
        }
        return $returnArray;
    }

    /** Checks if a supervisor is needed.
     * @param string $committeeType committee
     * @param string|null $position position of the applicant
     * @return bool true is a supervisor is needed, false otherwise
     */
    protected function checkSupervisor(string $committeeType, ?string $position): bool
    {
        return in_array($committeeType,self::committeeSupervisor, true) && ($position===self::positionsStudent || in_array($committeeType,self::committeeSupervisorPhD) && $position===self::positionsPhd);
    }

    /** Checks if only finding is selected for risks.
     * @param array $risks array containing the risks
     * @return bool true if any risks is selected, but not only finding, false otherwise
     */
    protected function checkOnlyFinding(array $risks): bool
    {
        return count($risks)>1 || !array_key_exists(self::risksFinding,$risks);
    }

    /** Creates a string with concatenated IDs and underscores between them. Optionally the string can be prefixed or suffixed.
     * @param array<int, mixed> $ids array of three elements in following order: study ID, group ID, measure time point ID
     * @param string $prefix string to be added at the beginning
     * @param string $suffix string to be added at the end
     * @return string concatenated IDs
     */
    protected function concatIDs(array $ids,string $prefix = '', string $suffix = ''): string
    {
        return $prefix.$ids[0].'_'.$ids[1].'_'.$ids[2].$suffix;
    }

    /** Adds a child to \$element with the name \$name. To this new node a child with the name 'chosen' is added.
     * @param SimpleXMLElement $element node where the child get added
     * @param string $name name of the new child
     * @return SimpleXMLElement the node with the name $name
     */
    protected function addChosenNode(SimpleXMLElement $element, string $name): SimpleXMLElement
    {
        $returnNode = $element->addChild($name);
        $returnNode->addChild(self::chosen);
        return $returnNode;
    }

    /** Converts a string representing a date to the format specific for the language.
     * @param string|DateTime $dateString string to be converted
     * @param bool $noTime if true, only the date will be added, without the current time
     * @return string converted string
     * @throws \DateMalformedStringException if an exception occurs during creation of the DateTime element
     */
    protected function convertDate(string|DateTime $dateString, bool $noTime = true): string
    {
        if ($dateString!=='') {
            if (is_string($dateString)) {
                $dateString = new DateTime($dateString);
            }
            $dateString = $dateString->format($this->translateString('dateFormat',['noTime' => $this->getStringFromBool($noTime)]));
        }
        return $dateString;
    }

    /** Returns the Berlin timezone
     * @return \DateTimeZone Berlin timezone
     */
    protected function getTimezone(): \DateTimeZone
    {
        return new \DateTimeZone('Europe/Berlin');
    }

    /** Converts a string to an integer.
     * @param string|null $string string to be converted
     * @param int|string $default value that should be returned if string is empty or null
     * @return int|string converted string or $default if string is empty or null
     */
    protected function getIntFromString(?string $string, int|string $default = ''): int|string
    {
        return ($string==='' || $string===null) ? $default : (int)($string);
    }

    /** Converts a string to a boolean.
     * @param string $string string to be converted
     * @return bool true if the string equals 'true' or '1', false otherwise
     */
    protected function getBoolFromString(string $string): bool
    {
        return $string==='true' || $string==='1';
    }

    /** Converts a boolean to a string.
     * @param bool $bool bool to be converted
     * @return string 'true' or 'false'
     */
    protected function getStringFromBool(bool $bool): string
    {
        return $bool ? 'true' : 'false';
    }

    /** Creates and array whose keys are the values of $array and the values are the values of $array prefixed by either calling createPrefixArray() or prefixArray(). If prefixArray() is called, the keys of $array are used as keys.
     * @param array $array array to be used
     * @param string $prefixArray if not an empty string, prefixArray() is called, otherwise createPrefixArray()
     * @param array $values if $prefixArray is not an empty string, the array to be used for calling prefixArray(). If empty, $array will be used
     * @param string $valuePrefix if createPrefixArray() is called, valuePrefix argument
     * @return array prefixed array
     */
    protected function combinePrefixArray(array $array, string $prefixArray = '', array $values = [], string $valuePrefix = ''): array
    {
        return array_combine($array,$prefixArray==='' ? $this->createPrefixArray($array,valuePrefix: $valuePrefix) : $this->prefixArray($values!==[] ? $values : $array,$prefixArray));
    }

    /** Creates an array whose keys are the values of \$array prefixed by \$prefix. All keys and values are additionally prefixed with a string.
     * @param array|string $array $array array to be used
     * @param string $prefix string to be used as the prefix
     * @param string $valuePrefix if not an empty string, the values of the return array are the values prefixed by this string, otherwise suffixed by 'Text'
     * @return array array with the keys and values
     */
    protected function createPrefixArray(array|string $array, string $prefix = '', string $valuePrefix = ''): array
    {
        $returnArray = [];
        $array = is_array($array) ? $array : [$array];
        foreach ($array as $value) {
            $prefixedValue = $prefix.$value;
            $returnArray[$prefixedValue] = $valuePrefix==='' ? $this->appendText($prefixedValue) : $valuePrefix.$value;
        }
        return $returnArray;
    }

    /** Adds a prefix to each element in the array.
     * @param array $array array whose elements get prefixed
     * @param string $prefix prefix to be added
     * @return array $array with each element prefixed
     */
    protected function prefixArray(array $array, string $prefix): array
    {
        return substr_replace($array,$prefix,0,0);
    }

    /** Appends 'Text' at the end of the string.
     * @param string $string string which gets appended
     * @return string $string with 'Text' appended
     */
    protected function appendText(string $string): string
    {
        return $string.'Text';
    }

    /** Adds 'Div' to a string.
     * @param string $string string where 'Div' gets appended
     * @param bool $addMiddle if false, only 'Div' will be appended
     * @param bool $addText if true, 'Text' will be added before 'Div', otherwise 'Description'. Only used if $addMiddle is true
     * @return string $string with 'Div' appended
     */
    private function addDiv(string $string, bool $addMiddle = false, bool $addText = true): string
    {
        return $string.($addMiddle ? ($addText ? 'Text' : self::descriptionCap) : '').'Div';
    }

    /** Gets the route from the request.
     * @return string route
     */
    protected function getRoute(Request $request):string
    {
        return $request->attributes->get('_route');
    }

    /** Gets the route parameter from the request.
     * @return array route parameter
     */
    protected function getRouteParams(Request $request): array
    {
        return $request->attributes->get('_route_params');
    }

    /** Creates an array where each key is the concatenation of \$prefix and a value in \$values and the values are $values.
     * @param string $prefix first part of the keys
     * @param array $values values to appended to the prefix
     * @param bool $flip if true, then keys and values are flipped
     * @return array keys: concatenation of \$prefix and each value in \$values, values: $values
     */
    protected function translateArray(string $prefix, array $values, bool $flip = false): array
    {
        $returnArray = [];
        foreach ($values as $value) {
            $returnArray[$prefix.$value] = $value;
        }
        return $flip ? array_flip($returnArray) :$returnArray;
    }

    /** Translates a string.
     * @param string $string String to be translated. Must be a valid key in the translation file
     * @param array $parameters parameters for the translation.
     * @param string $domain domain to be used for the translation. Defaults to 'messages'
     * @return string the translated string
     */
    protected function translateString(string $string, array $parameters = [], string $domain = 'messages'): string
    {
        return $this->translator->trans($string, $parameters, $domain);
    }

    // functions involving xml

    /** Checks if an xml-element exists.
     * @param string $name name of the element
     * @param SimpleXMLElement $element parent element
     * @return bool true if element has a child called name, false otherwise
     */
    protected function checkElement(string $name, SimpleXMLElement $element): bool
    {
        return $element->{$name}->getName()!=='';
    }
}
