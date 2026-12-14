<?php

namespace App\Abstract;

use App\Classes\CheckDocClass;
use App\Controller\PDF\ApplicationController;
use App\Traits\AppData\AppDataTrait;
use App\Traits\Main\BetaCommitteeTrait;
use App\Traits\Main\CompleteFormTrait;
use App\Traits\Projectdetails\ProjectdetailsTrait;
use DateTime;
use DOMDocument;
use Exception;
use GravityMedia\Ghostscript\Ghostscript;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException;
use setasign\Fpdi\PdfParser\Filter\FilterException;
use setasign\Fpdi\PdfParser\PdfParserException;
use setasign\Fpdi\PdfParser\Type\PdfTypeException;
use setasign\Fpdi\PdfReader\PageBoundaries;
use setasign\Fpdi\PdfReader\PdfReaderException;
use SimpleXMLElement;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tomsgu\PdfMerger\Exception\FileNotFoundException;
use Tomsgu\PdfMerger\Exception\InvalidArgumentException;
use Tomsgu\PdfMerger\PdfCollection;
use Tomsgu\PdfMerger\PdfMerger;
use ZipArchive;

/** Contains all variables, functions and methods that are used in several controller classes. Therefore, it extends AbstractController. All controller classes inherit this class. */
abstract class ControllerAbstract extends AbstractController
{
    use AppDataTrait;
    use ProjectdetailsTrait;
    use CompleteFormTrait;
    use BetaCommitteeTrait;
    protected const string pageTitle = 'pageTitle'; // variable name for the twig variable for the title of the page
    public const string submitDummy = 'submitDummy'; // name of the form element that hold the route to redirect to; needed in TypeAbstract, therefore public
    protected const string landing = 'landing'; // name of the session variable
    protected const string content = 'content'; // name of the variable that is passed to the template
    protected const array routeOrder = ['app_coreData','app_votes','app_medicine','app_summary','app_contributors','app_landing','app_dataSource','app_groups','app_information','app_informationII','app_consent','app_measures','app_burdensRisks','app_compensation','app_texts','app_informationIII','app_legal','app_dataPrivacy','app_dataReuse','app_contributor']; // must equal the route names
    // constant variables for node names
    protected const string docName = 'document'; // array of documents. Each time an input is made, a copy is added. If the page is left, all copies except the most recent one are removed.
    protected const string docNameRecent = 'documentRecent'; // Same as 'document' but including changes on other pages. Will be used if the xml-file or the single documents are downloaded before the page is left, but only on pages whose inputs may affect other pages. Therefore, the key only exists on such pages.
    protected const string contributorsSessionName = 'contributors'; // name of the key in the session where the most recent contributors are stored
    public const string fileName = 'fileName'; // needed in NewFormType, therefore public
    protected const string saveNodeName = 'saveDate';
    protected const string pdfNodeName = 'pdfDate';
    protected const string appDataNodeName = 'AppData';
    protected const string contributorsNodeName = 'Contributors';
    protected const string projectdetailsNodeName = 'Projectdetails';
    protected const string completeFormNodeName = 'CompleteForm';
    protected const string language = 'language'; // value needs to be the same as in PageTrait
    protected static bool $savePDF = false; // indicates if the pdf should be saved
    protected static bool $isCompleteForm = false; // indicates if the complete proposal should be created
    protected const array customPDForder = [self::dataSetNode, self::legitimizationNode, self::privacyNode, 'begun', self::informationNode, self::informationIINode, self::measuresNode, self::interventionsNode, self::otherSourcesNode]; // order of custom PDFs
    public const  string loadInput = 'loadInput'; // form element that holds the loaded xml-file; needed in TypeAbstract, therefore public
    protected const string subPages = 'subPages';
    protected const string label = 'label';
    protected const string route = 'route';
    protected const string routeIDs = 'routeIDs';
    protected const string error = 'error';

    protected const string fileNameTemp = 'fileNameTemp';
    protected const string committeeTemp = 'committeeTemp';
    protected const string requirementsTemp = 'requirementsTemp';
    protected const string technicalHintTemp = 'technicalHintTemp';
    protected const string committeeChangeTemp = 'committeeChangeTemp';
    protected const string wrongPassword = 'wrongPassword'; // session variable indicating that a wrong password was entered
    protected const string tempFolder = 'tmpFiles'; // name of folder where PDFs will be temporarily saved if the complete proposal is created. Must be equal to the name in knp_snappy.yaml
    protected const string newForm = 'newForm'; // name of session variable indicating that a new proposal was created successfully
    protected const string pdfLoad = 'pdfLoadFailure'; // name of session variable indicating that a custom pdf could not be added
    protected const string xmlLoad = 'xmlFailure'; // name of session variable indicating that the xml could not be loaded
    protected const string loadSuccess = 'loadSuccess'; // name of session variable indicating the xml was successfully loaded
    protected const string errorModal = 'errorMessage'; // name of session variable indicating that an error occurred and the user was redirected to the main page
    protected const string preview = 'preview'; // name of the session variable indicating the position of the preview
    private string $previewTab = 'previewTab'; // name of the session variable indicating the active preview tab
    private string $previewTabApplication = 'tabApplication'; // name of application preview tab
    protected const string quit = 'quit'; // name of session variable indicating that the proposal should be saved before quitting the tool
    protected const string pageErrors = 'pageErrors'; // name of twig variable containing the errors on a single page
    protected const string dummyString = 'dummyString'; // dummy string used as a placeholder if multiple elements are listed separated by a comma except for the last two elements
    private const string answerYes = 'yes'; // answer for brief report (same for following three variables)
    private const string answerNo = 'no';
    private const string answerUnclear = 'unclear';
    private const string answerRestricted = 'restricted';
    private Fpdi $fpdi; // used for merging PDFs
    private string $failureName;
    private PdfCollection $pdfParticipation;
    protected static bool $markInput; // true if user input should be marked in pdf

    public function __construct(TranslatorInterface $translator)
    {
        $this->translator = $translator;
    }

    // functions

    /** Creates the form and handles the submission of the form. If the data should be saved, it is saved in the session and on disk. Then page is reloaded or redirected. This function can only be invoked for pages whose submitted data is converted to xml as it is, i.e., no additional transformation or manipulation needs to be done.
     * @param string $type Type class
     * @param array $subNodeNames names of the sub nodes starting from the root node to the top node of the page
     * @param array<string, mixed> $parameters parameters for the view that gets rendered if form is not submitted. Passed keys will not be overwritten
     * @param array<string, mixed> $options parameters that are passed to the FormBuilder
     */
    protected function createFormAndHandleSubmit(string $type, Request $request, array $subNodeNames, array $parameters = [], array $options = []): Response
    {
        $session = $request->getSession();
        $appNode = $this->getXMLfromSession($session);
        $isProjectdetails = !in_array(self::appDataNodeName,$subNodeNames); // currently only AppData- and Projectdetails-pages call this function
        if (!$appNode || $isProjectdetails && !($this->getMeasureTimePointNode($request) instanceof SimpleXMLElement)) { // page was opened before a proposal was created/loaded or a non-existent study / group / measure time point was opened
            return $this->redirectToRoute('app_main');
        }
        if ($isProjectdetails) {
            $parameters = array_merge($this->getProjectdetailsParameters($request),$parameters);
            $subNodeNames = array_merge([self::projectdetailsNodeName,self::studyNode,self::groupNode,self::measureTimePointNode],$subNodeNames);
            foreach ([self::addresseeString,self::participantsString,self::addresseeType,self::informationNode] as $curParam) {
                $options[$curParam] = $parameters[$curParam];
            }
        }
        $pageNode = $appNode;
        foreach ($subNodeNames as $subName) { // get node for current page
            $pageNode = $pageNode->{$subName}[$subName===self::studyNode ? $parameters[self::studyID]-1 : ($subName===self::groupNode ? $parameters[self::groupID]-1 : ($subName===self::measureTimePointNode ? $parameters[self::measureID]-1 : 0))];
        }
        $pageArray = $this->xmlToArray($pageNode);
        if ($pageArray===[]) { // page was opened, but is not active
            return $this->redirectToRoute('app_main');
        }

        $form = $this->createFormAndHandleRequest($type,$pageArray,$request,$options);
        if ($form->isSubmitted()) { // a button was clicked or the language was changed
            $this->getDataAndConvert($form,$pageNode);
            return $this->saveDocumentAndRedirect($request,$appNode);
        }
        // Get the controller name from the request and concatenate every sub-route with '/' until the string 'Controller' is found. E.g.: App\Controller\Projectdetails\CompensationController::showCompensation -> Projectdetails/compensation
        // -> each route must have the function showPageName and the twig file pageName.html.twig
        $controller = $request->attributes->get('_controller');
        $controller = substr((string) $controller,strpos((string) $controller,'Controller')+strlen('Controller')+1);
        $controllerName = '';
        foreach (explode('\\',$controller) as $curString) { // get every sub-route until the string contains 'Controller'
            $controllerName .= str_contains($curString,'Controller::') ? lcfirst(explode('Controller::show',$curString)[1]) : ucfirst($curString).'/';
        }
        return $this->render(ucfirst($controllerName).'.html.twig', $this->setRenderParameters($request,$form,$parameters,($isProjectdetails ? 'projectdetails.' : 'appData.').$pageNode->getName())); // if $isProjectdetails is true, parameters for projectdetails are already set
    }

    /** Adds the language key to $data, sets the languageChanged key in the session to false, creates a form and handles the request.
     * @param string $type Type class
     * @param array|null $data data that is rendered
     * @param array<string, mixed> $options options passed to the FormBuilder
     */
    protected function createFormAndHandleRequest(string $type, ?array $data, Request $request, array $options = []): FormInterface
    {
        $session = $request->getSession();
        $committeeParams = $session->get(self::committeeParams) ?? [];
        $options = array_merge($options,$committeeParams,[self::committeeParams => $committeeParams]);
        TypeAbstract::setReviewProcess($session->get(self::reviewProcess) ?? '');
        TypeAbstract::setPage(lcfirst(str_replace('Type','',substr($type,strrpos($type,"\\")+1))));

        return $this->createForm($type,$data,$options)->handleRequest($request);
    }

    /** Sets parameters that are needed on most pages for a view that gets rendered.
     * @param Request $request current Request
     * @param FormInterface $form form to be rendered
     * @param array $parameters array where the parameters are added. Keys that already exist in this array are not overwritten
     * @param string $pageTitle if not an empty string, 'pageTitle' and 'preview' will be added
     * @param bool $addProjectdetails if true, getProjectdetailsParameters() will be called
     * @param bool $addErrors if true, 'pageErrors' will be added. May only be true if $pageTitle is not an empty string
     * @return array parameters  for a view
     */
    protected function setRenderParameters(Request $request, FormInterface $form, array $parameters = [], string $pageTitle = '', bool $addProjectdetails = false, bool $addErrors = true): array
    {
        $session = $request->getSession();
        $committeeParams = $session->get(self::committeeParams) ?? [self::committeeType => 'noCommittee', self::toolVersionAttr => self::toolVersion];
        $xml = $this->getXMLfromSession($session);
        $returnArray = array_merge($committeeParams,
            [self::content => $form,
             'isUpdateTime' => $this->getUpdateTimeString(),
             self::committeeParams => $committeeParams,
             'committeeBeta' => $this->getCommitteeTypesBeta(),
              self::reviewProcess => $xml ? $this->getCurrentReviewProcess($xml) : '']);
        if ($pageTitle!=='') {
            $returnArray[self::pageTitle] = $pageTitle;
            $returnArray[self::preview] = (int) ($session->get(self::preview) ?? 0);
            $previewTab = $session->get($this->previewTab);
            $isCompleteForm = $pageTitle==='completeForm';
            $previewTab = $previewTab==='tabCompletePDF' && !$isCompleteForm ? $this->previewTabApplication : $previewTab;
            $returnArray[$this->previewTab] = $previewTab;
            $session->set($this->previewTab,$previewTab); // twig macro addPreview() needs preview tab value -> set again in case complete form is left while complete pdf was previewed
            $session->set(self::preview,0); // if the page is reloaded, go to the top of the preview
            if ($addErrors) {
                $returnArray[self::pageErrors] = $this->getErrors($request,substr($pageTitle,strrpos($pageTitle,'.')+1));
            }
        }
        if ($addProjectdetails) {
            $tempParams = $this->getProjectdetailsParameters($request);
            $tabName  = '';
            if ($tempParams['multipleStudyGroupMeasure']) {
                $tabName .= ' - ';
                foreach ([self::studyNode => self::studyID, self::groupNode => self::groupID, self::measureTimePointNode => self::measureID] as $type => $typeID) {
                    $tabName .= ($type!==self::studyNode ? ' / ' : '').ucfirst($this->translateString('projectdetails.headings.'.$type)).' '.$tempParams[$typeID];
                }
            }
            $returnArray = array_merge($returnArray,$tempParams,['tabName' => $this->translateString('pages.'.$pageTitle).$tabName]);
        }
        return array_merge($returnArray,$parameters);
    }

    /** Creates the string saying that an update is about to be or is ongoing.
     * @return string update string or an empty string if no update is about to be or is ongoing
     */
    protected function getUpdateTimeString(): string
    {
        try { // set times for maintenance messages
            $date = $this->getCurrentTime();
            $timeString = strtotime($date->format('H:i:s'));
            return $date->format('l')==='Monday' ? ($timeString>=strtotime('7:30:00') ? ($timeString<strtotime('8:00:00') ? 'before' : ($timeString<strtotime('8:30:00') ? 'during' : '')) : '') : '';
        } catch (\Throwable) {
            return '';
        }
    }

    /** Checks whether the password entered for a beta committee is correct.
     * @param Session $session current session
     * @param array<string, mixed> $data data that was submitted
     * @return bool true if the password was correct, false otherwise
     */
    protected function checkPassword(Session $session, array $data): bool
    {
        $committeeType = $data[self::committee];
        if (in_array($committeeType,$this->getCommitteeTypesBeta()) && $data[self::passwordInput]!==self::betaPasswords[$committeeType]) {
            $session->set(self::wrongPassword,'');
            $this->setTemp($session,$data);
            return false;
        }
        return true;
    }

    /** Gets the parameters for projectdetails pages.
     * @param Request $request current request
     * @return array array with projectdetails parameters
     */
    private function getProjectdetailsParameters(Request $request): array
    {
        $appNode = $this->getXMLfromSession($request->getSession());
        $routeParams = $this->getRouteParams($request);
        $studyID = $routeParams[self::studyID];
        $groupID = $routeParams[self::groupID];
        $measureID = $routeParams[self::measureID];
        $returnArray['choiceTextHint'] = self::choiceTextHint;
        $returnArray[self::studyID] = $studyID;
        $returnArray[self::groupID] = $groupID;
        $returnArray[self::measureID] = $measureID;
        $returnArray['routeIDsParam'] = ['routeIDs' => $this->createRouteIDs([self::studyNode => $studyID, self::groupNode => $groupID, self::measureTimePointNode => $measureID])];
        $studyNode = $appNode->{self::projectdetailsNodeName}->{self::studyNode}[$studyID-1];
        $returnArray[self::studyName] = (string) $studyNode->{self::nameNode};
        $groupNode = $studyNode->{self::groupNode}[$groupID-1];
        $returnArray[self::groupName] = (string) $groupNode->{self::nameNode};
        $measureNode = $groupNode->{self::measureTimePointNode}[$measureID-1];
        $returnArray['measureName'] = (string) $measureNode->{self::nameNode};
        $returnArray['multipleStudyGroupMeasure'] = $this->getMultiStudyGroupMeasure($appNode); // indicates if there are multiple studies, groups, or measure points in time
        if (count($measureNode->{self::groupsNode}->children())>0) {
            $addressee = $this->getAddresseeFromRequest($request);
            $returnArray[self::addresseeType] = $addressee;
            $returnArray[self::participantsString] = $this->getAddresseeString($addressee, false, true, $addressee===self::addresseeParticipants);
            $returnArray[self::addresseeString] = $this->getAddresseeString($addressee);
            $returnArray[self::informationNode] = $this->getInformation($request);
        }
        $returnArray[self::reviewProcess] = $this->getCurrentReviewProcess($appNode);
        return $returnArray;
    }

    /** Saves the document if other form elements than the language are submitted and redirects to the same page or to another page.
     * @param SimpleXMLElement|bool $appNode xml-document that will be saved or false if no xml-document exists (i.e., if the language is changed on the main page before an application was opened)
     * @param SimpleXMLElement|null $appNodeNew if not null, the document to be saved in the 'documentRecent' session key
     */
    protected function saveDocumentAndRedirect(Request $request, SimpleXMLElement|bool $appNode, ?SimpleXMLElement $appNodeNew = null): Response
    {
        $session = $request->getSession();
        try {
            $response = $request->request->all();
            $curRoute = $this->getRoute($request); // current route
            if ($curRoute==='app_completeForm' && ($response===[] || $_SERVER['CONTENT_LENGTH']>((int) ini_get('post_max_size')*1024*1024))) { // response should only be empty if current route is complete form
                $session->set(self::pdfLoad,'sizeExceed');
                return $this->redirectToRoute($curRoute);
            }
            $curRouteWoApp = substr($curRoute, 4); // current route without '_app'
            $nodeName = str_contains($curRoute, self::informationNode) ? ($curRouteWoApp===self::informationIIINode ? 'information_iii' : self::informationNode) : strtolower((string) preg_replace('/[A-Z]/', '_$0', $curRouteWoApp)); // current route with camel case converted to snake case
            $formContent = $response[$nodeName];
            $submitDummy = (string) $formContent[self::submitDummy];
            $hasPreview = str_starts_with($submitDummy, self::preview);
            if ($hasPreview) {
                $submitDummy = explode("\n", $submitDummy);
                $preview = explode(':',trim($submitDummy[0])); // 0: 'preview', 1: scroll position of preview, 2: active preview tab
                $session->set(self::preview, $preview[1] ?? 0);
                $session->set($this->previewTab,$preview[2] ?? $this->previewTabApplication);
                foreach ($submitDummy as $key => $value) { // if a link is double-clicked, the 'preview:X' value may exist twice
                    if (str_contains($value, self::preview)) {
                        unset($submitDummy[$key]);
                    }
                }
                $submitDummy = implode("\n", $submitDummy);
            }
            if (str_contains($submitDummy, 'quit')) { // quit program
                if ($submitDummy==='quitModalButton') { // save file before quit
                    $session->set(self::quit,'download');
                }
                return $this->redirectToRoute('app_quit');
            }
            $loadInput = $request->files->all()[$nodeName][self::loadInput] ?? [];
            $isDownload = str_contains($submitDummy, 'download');
            $oldLanguage = $request->getLocale();
            if ($loadInput!==[]) { // form was loaded
                try {
                    $xmlString = file_get_contents($loadInput->getRealPath());
                    $xml = simplexml_load_string($xmlString);
                    $attributes = $xml->attributes();
                    $toolVersion = (string) ($attributes[self::toolVersionAttr] ?? '');
                    if ($xml->getName()!=='Application' || // root node must be 'Application'
                        count($attributes)!==1 || // root node must have exactly one attribute 'toolVersion'
                        $toolVersion==='' || !preg_match("/^(\\d+).(\\d+).(\\d+)\$/", $toolVersion) || // tool version must be 'X.Y.Z'
                        str_contains($xmlString,'<script') || str_contains($xmlString,'&lt;script')) { // xml must not contain a starting 'script' tag
                        $session->set(self::xmlLoad,'');
                        return $this->redirectToRoute('app_main');
                    }
                    $xmlArray = $this->xmlToArray($xml);
                    unset($xmlArray['@attributes']); // attribute is checked separately
                    foreach ($xmlArray as $key => $value) {
                        $xmlArray[$key] = $this->replaceOpeningTag($value);
                    }
                    $this->arrayToXml($xmlArray,$xml);
                    // set contributors and projectdetails nodes to avoid numbers as tags in case there are multiple nodes with the same name
                    $contributorsNode = $xml->{self::contributorsNodeName};
                    $this->removeAllChildNodes($contributorsNode);
                    foreach ($this->getContributorsArray($xmlArray) as $contributor) {
                        $this->arrayToXml($contributor,$contributorsNode->addChild(self::contributorNode));
                    }
                    $projectdetailsNode = $xml->{self::projectdetailsNodeName};
                    $hasStructureDescription = $this->checkElement(self::structureDescription,$projectdetailsNode);
                    $structureDescription = $hasStructureDescription ? ((string) $projectdetailsNode->{self::structureDescription}) : '';
                    $this->removeAllChildNodes($projectdetailsNode);
                    if ($hasStructureDescription) {
                        $projectdetailsNode->addChild(self::structureDescription,$structureDescription);
                    }
                    foreach ($this->addZeroIndex($xmlArray[self::projectdetailsNodeName][self::studyNode]) as $study) {
                        $studyNode = $projectdetailsNode->addChild(self::studyNode);
                        $studyNode->addChild(self::nameNode,str_replace('&','&amp;',$study[self::nameNode]));
                        foreach ($this->addZeroIndex($study[self::groupNode]) as $group) {
                            $groupNode = $studyNode->addChild(self::groupNode);
                            $groupNode->addChild(self::nameNode,str_replace('&','&amp;',$group[self::nameNode]));
                            foreach ($this->addZeroIndex($group[self::measureTimePointNode]) as $measure) {
                                $this->arrayToXml($measure,$groupNode->addChild(self::measureTimePointNode));
                            }
                        }
                    }
                    $loadedVersion = $this->getToolVersion($xml);
                    $this->updateXML($request,$xml);
                    $xmlArray = $this->xmlToArray($xml);
                    $isLoaded1 = str_starts_with($loadedVersion,'1');
                    if ($isLoaded1) {
                        $session->set('updateProcess',true); // used in core data to check if first visit after update
                    }
                    $session->set(self::reviewProcess,$isLoaded1 ? self::reviewFullDocs : $this->getCurrentReviewProcess($xmlArray)); // if loaded file is before version 2.0.0, set fullDocs to keep all inputs. Needs to be set before getErrors() is called
                    $this->setCommittee($session, $xmlArray[self::committee], $oldLanguage);
                    $session->set(self::fileName, preg_replace("/_(20\\d{10})\$/",'',str_replace('.xml', '', $loadInput->getClientOriginalName())));
                    $session->set(self::docName, [$xml->asXML()]);
                    $session->set(self::contributorsSessionName, [0 => $this->getContributorsArray($xmlArray)]);
                    $loadedExploded = explode('.',$loadedVersion);
                    $major = $loadedExploded[0];
                    $session->set(self::loadSuccess,['isMain' => $this->getStringFromBool($curRoute==='app_main'), 'isMajor' => $major==='1', 'isInstUpdate' => $major==='2' || $major==='3' && $loadedExploded[1]<'2']); // isInstUpdate gets true for versions of at least 2.0.0 and smaller than 3.2.0
                    if ($this->getErrors($request,element: $xml)==='') { // if the file is invalid, an empty string is returned
                        $session->clear();
                        $session->set(self::xmlLoad,'');
                    }
                } catch (\Throwable) { // xml-file could not be loaded
                    $session->set(self::xmlLoad, '');
                }
                return $this->redirectToRoute('app_main');
            }
            if ($isDownload || $submitDummy==='finish') { // xml-file or complete proposal should be downloaded
                return $this->getDownloadResponse($session, $isDownload, $request);
            }
            $isCoreData = $curRoute==='app_coreData';
            $isContributors = $curRoute==='app_contributors';
            $isCoreDataContributors = $isCoreData || $isContributors;
            $routeParams = $this->getRouteParams($request);
            $language = $oldLanguage;
            $hasAppNodeNew = $appNodeNew instanceof SimpleXMLElement;
            if (str_starts_with($submitDummy,self::language)) { // one of the language elements was clicked
                $submitDummy = explode("\n", $submitDummy);
                $language = substr(trim($submitDummy[0]), strlen(self::language.':'));
                if ($language!==$oldLanguage) { // language has changed
                    $session->set(self::language, $language);
                    // set committee params and first inclusion criterion
                    if ($appNode) {
                        $this->setCommittee($session, $session->get(self::committeeParams)[self::committeeType] ?? '', $language);
                        foreach ($this->addZeroIndex($this->xmlToArray($appNode->{self::projectdetailsNodeName}->{self::studyNode})) as $studyID => $study) {
                            foreach ($this->addZeroIndex($study[self::groupNode]) as $groupID => $group) {
                                foreach (array_keys($this->addZeroIndex($group[self::measureTimePointNode])) as $measureID) {
                                    $curRouteParams = [self::studyID => $studyID + 1, self::groupID => $groupID + 1, self::measureID => $measureID + 1];
                                    $this->setFirstInclusion($this->getMeasureTimePointNode($appNode, $curRouteParams)->{self::groupsNode}, $language);
                                    if ($hasAppNodeNew) {
                                        $this->setFirstInclusion($this->getMeasureTimePointNode($appNodeNew,$curRouteParams)->{self::groupsNode}, $language);
                                    }
                                }
                            }
                        }
                        $this->saveDocumentInSession($session,self::docName,$appNode); // if language has changed, page will be reloaded, i.e., internal documents will be reset
                        if ($hasAppNodeNew) {
                            $this->saveDocumentInSession($session, self::docNameRecent, $appNodeNew);
                        }
                    }
                }
                return $this->redirectToRoute($curRoute,array_merge($routeParams,['_locale' => $language]));
            }
            // page contains form elements other than the language
            if (!str_contains($submitDummy, 'undo') && !str_contains($submitDummy, 'documents') && $appNode) {
                $this->saveDocumentInSession($session,self::docName,$appNode);
                if ($hasAppNodeNew) {
                    $this->saveDocumentInSession($session, self::docNameRecent, $appNodeNew);
                }
            }
            $isNext = str_contains($submitDummy, 'nextPage');
            $isPrevious = str_contains($submitDummy, 'previousPage');
            if ($isNext && $isPrevious) { // if both buttons are clicked immediately after one another, only keep 'previous page' in case it happened on the overview page of a measure time point
                $isNext = false;
            }
            if (str_contains($submitDummy, 'backToMain') || str_contains($submitDummy,'header')) { // 'back to Main menu' or the link in the header was clicked. In case of 'backToMain': must equal the name of the button in twig
                if ($appNode) { // if the link in the header was clicked, $appNode may be false
                    $this->resetDocContributors($session, $isCoreDataContributors);
                }
                return $this->redirectToRoute('app_main');
            }
            if ($isNext || $isPrevious) { // 'next page' or 'previous page' was clicked
                $this->resetDocContributors($session, $isCoreDataContributors);
                if ($curRoute==='app_landing') {
                    $landingArray = $session->get(self::landing);
                    if (($landingArray['page'] ?? '')===self::appDataNodeName) { // app data overview, only 'next page' is enabled
                        $nextRoute = 'app_coreData';
                    } else { // one of the projectdetails overviews
                        $isPagesOverview = array_key_exists(self::measureID,$landingArray); // true if overview of pages of one measure time point
                        if ($isNext) {
                            $tempArray = []; // if 'next page' is clicked immediately after a link was clicked, landingArray is empty
                            foreach (explode("\n", $submitDummy) as $line) {
                                $line = explode(':', $line);
                                $key = $line[0];
                                if (str_contains($key, 'ID')) {
                                    $tempArray[$key] = trim($line[1]);
                                }
                            }
                            if ($isPagesOverview) {
                                $nextRoute = 'app_dataSource';
                                unset($landingArray['page']);
                                $routeParams = array_merge($routeParams, $tempArray, $landingArray); // add IDs
                            } else {
                                $nextRoute = 'app_landing';
                                $session->set(self::landing, array_merge($landingArray,[self::studyID => 1, self::groupID => 1, self::measureID => 1])); // redirect to first element
                            }
                        } elseif (array_key_exists(self::studyID,$landingArray)) { // previous page and overview of groups, measure time points or one measure time point
                            $nextRoute = 'app_landing';
                            foreach ([self::studyID,self::groupID,self::measureID] as $type) { // redirect to overview of structure
                                unset($landingArray[$type]);
                            }
                            $session->set(self::landing, $landingArray);
                        } else { // overview of studies
                            $nextRoute = 'app_contributors';
                        }
                    }
                } elseif ($isCoreData && $isPrevious) {
                    $nextRoute = 'app_landing';
                    $session->set(self::landing, ['page' => self::appDataNodeName]);
                } else { // neither landing nor core data and previous
                    $addVal = $isNext ? 1 : -1;
                    $curRouteIndex = array_search($curRoute, self::routeOrder,true); // can not be the index of app_landing at this point
                    $nextRoute = self::routeOrder[$curRouteIndex+$addVal] ?? '';
                    $isContributor = $curRoute==='app_contributor';
                    $isLastPage = $isContributor;
                    $isDataSourcePrevious = $curRoute==='app_dataSource' && $isPrevious;
                    $hasNotMultiple = !$this->getMultiStudyGroupMeasure($appNode);
                    if (!$isDataSourcePrevious && !$isContributor && $curRouteIndex>array_search('app_landing', self::routeOrder,true)) { // current route is a projectdetails page
                        $measureArray = $this->xmlToArray($this->getMeasureTimePointNode($appNode, $routeParams)); // time point of the currently active page
                        while ($nextRoute!=='' && $measureArray[substr($nextRoute, 4)]==='') { // next page is not active
                            $curRouteIndex += $addVal;
                            $nextRoute = self::routeOrder[$curRouteIndex] ?? '';
                        }
                        if ($nextRoute==='app_contributor' && $hasNotMultiple) { // if only one time point exists, contributor page has content, but is not active
                            $nextRoute = '';
                        }
                        $isLastPage = $nextRoute===''; // true if current route is last active page on current measure time point
                    }
                    $isLastPageNext = $isNext && $isLastPage;
                    if ($nextRoute==='app_medicine') {
                        if (!$this->checkElement(self::medicine,$appNode->{self::appDataNodeName}->{self::medicine})) { // medicine is not active
                            $nextRoute = $isNext ? 'app_summary' : 'app_votes';
                        }
                    }
                    elseif ($isLastPageNext && $hasNotMultiple) { // last active page and only one measure time point
                        $nextRoute = 'app_checkDoc';
                        $routeParams = ['_locale' => $routeParams['_locale']]; // remove route IDs and further parameters
                    } elseif ($isNext && $isContributors) { // contributors
                        $nextRoute = 'app_landing';
                        $session->set(self::landing, ['page' => self::projectdetailsNodeName]);
                    } elseif ($isLastPageNext || $isDataSourcePrevious) { // data source or last active page of current measure time point
                        $hasNextPrevious = false;
                        $newID = $routeParams[self::measureID]+$addVal;
                        $newRouteParams = array_merge($routeParams,[self::measureID => $newID]);
                        if ($newID>0 && ($this->getMeasureTimePointNode($appNode, $newRouteParams) instanceof SimpleXMLElement)) { // next/previous measure time point exists
                            $hasNextPrevious = true;
                        } else {
                            $studies = $this->addZeroIndex($this->xmlToArray($appNode)[self::projectdetailsNodeName][self::studyNode]);
                            $newID = $routeParams[self::groupID]+$addVal;
                            $newRouteParams = array_merge($routeParams,[self::groupID => $newID, self::measureID => 1]); // first measure time point of next/previous group
                            if ($newID>0 && ($this->getMeasureTimePointNode($appNode, $newRouteParams) instanceof SimpleXMLElement)) { // a group exists before/after the current group
                                $hasNextPrevious = true;
                                if ($isPrevious) {
                                    $newRouteParams = array_merge($newRouteParams,[self::measureID => count($this->addZeroIndex($this->addZeroIndex($studies[$routeParams[self::studyID]-1][self::groupNode])[$newID-1][self::measureTimePointNode]))]); // last measure time point of previous group
                                }
                            } else {
                                $newID = $routeParams[self::studyID]+$addVal;
                                $newRouteParams = array_merge($routeParams,[self::studyID => $newID, self::groupID => 1, self::measureID => 1]); // first measure time point of first group of next/previous study
                                if ($newID>0 && ($this->getMeasureTimePointNode($appNode, $newRouteParams) instanceof SimpleXMLElement)) { // a study exists before/after the current study
                                    $hasNextPrevious = true;
                                    if ($isPrevious) {
                                        $groupArray = $this->addZeroIndex($studies[$newID][self::groupNode]);
                                        $groupID = count($groupArray);
                                        $newRouteParams = array_merge($newRouteParams,[self::groupID => $groupID, self::measureID => count($this->addZeroIndex($groupArray[$groupID-1][self::measureTimePointNode]))]); // last measure time point of last group of previous study
                                    }
                                }
                            }
                        }
                        if ($isNext) {
                            $nextRoute = $hasNextPrevious ? 'app_dataSource' : 'app_checkDoc';
                        } elseif ($hasNextPrevious) { // dats source and previous study / group / measure time point exists
                            $measureTimePointArray = $this->xmlToArray($this->getMeasureTimePointNode($appNode,$newRouteParams)); // time point where the next page wil be opened
                            $newIndex = count(self::routeOrder)-1;
                            while ($measureTimePointArray[substr(self::routeOrder[$newIndex],4)]==='') { // page is not active
                                --$newIndex;
                            }
                            $nextRoute = self::routeOrder[$newIndex];
                        } else {
                            $nextRoute = 'app_landing';
                        }
                        $routeParams = $hasNextPrevious ? $newRouteParams : ($isPrevious ? [self::studyID => 1, self::groupID => 1, self::measureID => 1] : []);
                        if ($nextRoute==='app_landing') {
                            $session->set(self::landing, array_merge($routeParams, ['page' => self::projectdetailsNodeName]));
                        }
                        if ($isDataSourcePrevious && !$hasNextPrevious) { // first measure time point and next route is landing -> remove route IDs and further parameters
                            $routeParams = [];
                        }
                    } else { // $curRoute is a projectdetails subpage unlike data source (and 'previous' was clicked) and unlike the last page of the current measure time point
                        $curRouteIndex = array_search($curRoute, self::routeOrder,true); // can not be the index of app_landing at this point
                        $nextRoute = self::routeOrder[$curRouteIndex+$addVal] ?? '';
                        if ($curRouteIndex>array_search('app_landing', self::routeOrder,true)) {
                            $measureArray = $this->xmlToArray($this->getMeasureTimePointNode($appNode, $routeParams));
                            while ($measureArray[substr($nextRoute, 4)]==='') { // next page is not active
                                $curRouteIndex += $addVal;
                                $nextRoute = self::routeOrder[$curRouteIndex];
                            }
                        }
                    }
                }
                return $this->redirectToRoute($nextRoute, $routeParams);
            }
            // 'save', a link or 'undo' was clicked, the language was changed, or the complete proposal should be created
            $submitDummy = explode("\n", $submitDummy);
            $route = trim($submitDummy[0]);
            $fragment = '';
            if (str_contains($route,'#')) {
                [$route,$fragment] = explode('#',$route);
            }
            $saveUndoDoc = in_array($route, ['undo', 'save', 'documents'],true) ? $route : '';
            if ($saveUndoDoc!=='') {
                $route = '';
                $submitDummy = array_slice($submitDummy, 1); // first line contains either 'undo', 'save', or 'documents'
            }
            $routeParams = array_merge($routeParams, ['_locale' => $language]);
            if ($saveUndoDoc==='undo') { // undo to state of last input
                // remove most recent documents -> must be invoked after saveDocuments()
                foreach ([self::docName, self::docNameRecent] as $docType) {
                    $docs = $session->get($docType); // all documents
                    if ($docs!==null && count($docs)>1) {
                        $session->set($docType, array_slice($docs, 0, count($docs) - 1));
                        $session->set(self::reviewProcess,$this->getCurrentReviewProcess($this->getXMLfromSession($session,getRecent: true)));
                    }
                }
                if ($isCoreData || $isContributors) { // remove most recent contributors array
                    $allContributorsArrays = $session->get(self::contributorsSessionName);
                    $numArrays = count($allContributorsArrays);
                    if ($numArrays>1) {
                        unset($allContributorsArrays[$numArrays - 1]);
                        if ($isCoreData && count($allContributorsArrays)>1) { // if core data, a copy will be saved before calling this function, but only if 'undo' is not double-clicked
                            unset($allContributorsArrays[$numArrays - 2]);
                        }
                        $session->set(self::contributorsSessionName, $allContributorsArrays);
                    }
                }
            } elseif ($saveUndoDoc==='documents') { // pdf should be created
                self::$savePDF = true;
                return $this->forward(ApplicationController::class.'::createPDF');
            } else {
                if ($route!=='' && ($route!==$curRoute || $hasPreview)) { // go to another page. If link in preview is clicked which leads to same page, $route and $curRoute are equal
                    $this->resetDocContributors($session, $isCoreDataContributors);
                } elseif (!$hasAppNodeNew) { // on some pages, creation of appNodeNew depends also on the review process, i.e., it may be set, but not updated; therefore, remove 'docNameRecent' to always get the 'docName' appNode while still on the page
                    $session->remove(self::docNameRecent);
                }
                $routeParams = ['_locale' => $routeParams['_locale']]; // if current route is a projectdetails page and next is a non-projectdetails page, remove IDs
                if (count($submitDummy)>1) { // a link was clicked and additional parameters are passed
                    $landingParams = [];
                    $isLanding = $route==='app_landing';
                    $allowedParams = ['_locale','page',self::studyID,self::groupID,self::measureID]; // if changes on landing were made, additional parameters may exist
                    foreach (array_slice($submitDummy, 1) as $id) { // first line contains the route, so exclude it.
                        $curID = explode(':', trim($id)); // every parameter must have the form name:value
                        $curKey = $curID[0];
                        $curValue = $curID[1];
                        if ($isLanding) {
                            if (in_array($curKey,$allowedParams,true) && !array_key_exists($curKey, $landingParams)) {
                                $landingParams[$curKey] = $curValue;
                            }
                        } elseif (!array_key_exists($curKey, $routeParams)) {
                            $routeParams[$curKey] = $curValue;
                        }
                        if (str_contains($curKey, 'page')) { // If a link is double-clicked, the route parameters may exist twice (or three times, if immediately after entering text in a text field), therefore, when adding the parameters, only add them once, as the first ones added are the actual ones. As soon as the first key does not contain 'ID', all relevant IDs were added
                            break;
                        }
                    }
                    $session->set(self::landing, $landingParams);
                }
                if ($route==='app_newForm') {
                    $session->clear();
                }
            }
            return $this->redirectToRoute($route ?: $curRoute, array_merge($routeParams,['_fragment' => $fragment]));
        } catch (\Throwable) {
            return $this->setErrorAndRedirect($session);
        }
    }

    /** Sets the names and paths for a submenu.
     * @param string $page name of the main heading of the submenu. Must equal 'AppData' or 'Projectdetails'
     * @param Request|null $request if page does not equal 'AppData', the request
     * @param int|null $studyID if $page does not equal 'AppData', the id of the study
     * @param int|null $groupID if $page does not equal 'AppData', the id of the group or null if an overview of the study pages should be created
     * @param int|null $measureID if $page does not equal 'AppData', the id of the measure point in time or null if an overview of the group pages should be created
     * @param bool $cutName if $page equals 'Projectdetails' and an overview of studies or groups should be created, true if only the first 5 characters of the name should be shown, false otherwise
     * @param bool $isOverview if true, the heading for one combination of projectdetails is created, otherwise the overview of one measure time point
     * @return array keys: label for the pages, values: array: names of the routes and route IDs, if applicable, and a bool indicating if any inconsistencies are on the page(s)
     * @throws Exception is any error is thrown in getDocumentCheck
     */
    protected function setSubMenu(string $page, ?Request $request = null, ?int $studyID = null, ?int $groupID = null, ?int $measureID = null, bool $cutName = true, bool $isOverview = false): array
    {
        $session = $request->getSession();
        $appNode = $this->getXMLfromSession($session,getRecent: true);
        if ($page===self::appDataNodeName) {
            $tempVal = 'pages.appData.';
            $tempArray = [];
            $appDataArray = $this->xmlToArray($appNode->{self::appDataNodeName});
            foreach ([self::coreDataNode,self::voteNode,self::medicine,self::summary] as $page) {
                $hasPage = $appDataArray[$page]!=='';
                $tempArray[] = [self::label => $this->translateString($tempVal.$page),self::route => $hasPage ? 'app_'.$page : '',self::error => $hasPage && CheckDocClass::getDocumentCheck($request,$this->translator,$page)];
            }
            $returnArray = [self::label => $this->translateString($tempVal.'title'),self::route => 'app_landing',self::subPages => $tempArray, self::error => CheckDocClass::getDocumentCheck($request,$this->translator,self::appDataNodeName)];
        } elseif ($isOverview) { // overview of one combination in the sidebar
            if ($this->getMultiStudyGroupMeasure($appNode)) {
                $headingTrans = $this->getProjectdetailsHeadings();
                $curRouteIDs = [self::studyID => $studyID+1, self::groupID => $groupID+1, self::measureID => $measureID+1];
                $returnArray = [
                    self::label => $headingTrans[self::studyNode].($studyID+1).'/ '.$headingTrans[self::groupNode].($groupID+1).'/ '.$headingTrans[self::measureTimePointNode].($measureID+1),
                    self::route => 'app_landing',
                    self::routeIDs => $curRouteIDs,
                    self::error => CheckDocClass::getDocumentCheck($request,$this->translator,self::projectdetailsNodeName,routeIDs: $curRouteIDs)];
            } else { // only one study, group, and measure time point
                $curRouteIDs = [self::studyID => 1, self::groupID => 1, self::measureID => 1];
                $returnArray = [
                    self::label => $this->translateString('projectdetails.sidebar'),
                    self::route => 'app_landing',
                    self::routeIDs => $curRouteIDs,
                    self::error => CheckDocClass::getDocumentCheck($request,$this->translator,self::projectdetailsNodeName,routeIDs: $curRouteIDs)];
            }
        } else { // overview of one measure time point
            $reviewProcess = $session->get(self::reviewProcess);
            $hasDocs = in_array($reviewProcess,self::reviewDocs);
            $prefix = 'pages.projectdetails.';
            $routeIDs = [self::studyID => $studyID+1, self::groupID => $groupID+1, self::measureID => $measureID+1];
            $measure = $this->xmlToArray($this->getMeasureTimePointNode($appNode,$routeIDs));
            $isDataCollection = $measure[self::groupsNode]!=='';
            $isMultiple = $this->getMultiStudyGroupMeasure($appNode);
            $information = $isDataCollection ? $this->getInformation($appNode,$routeIDs) : '';
            $isPre = $isDataCollection && $information===self::pre;
            $sidebarSuffix = $cutName ? 'Sidebar' : ''; // use abbreviation for information pages only in sidebar
            $returnArray = [];
            foreach ([self::dataSourceNode,self::groupsNode,self::informationNode,self::informationIINode,self::consentNode,self::measuresNode,self::burdensRisksNode,self::compensationNode,self::textsNode,self::informationIIINode,self::legalNode,self::privacyNode,self::dataReuseNode,self::contributorNode] as $page) {
                $route = $isDataCollection || $page===self::dataSourceNode ? match ($page) {
                    self::informationIINode => $this->getAddressee($measure[self::groupsNode])!==self::addresseeParticipants ? 'app_informationII' : '',
                    self::textsNode => $hasDocs && ($isPre || $information===self::post) ? 'app_texts' : '',
                    self::informationIIINode => $hasDocs && $this->getInformationIII($measure[self::informationNode]) ? 'app_informationIII' : '',
                    self::legalNode => $hasDocs && $isPre ? 'app_legal' : '',
                    self::privacyNode => in_array($reviewProcess,self::reviewTypePages[self::privacyNode]) ? 'app_dataPrivacy' : '',
                    self::dataReuseNode => in_array($reviewProcess,self::reviewTypePages[self::dataReuseNode]) ? 'app_dataReuse' : '',
                    self::contributorNode => $hasDocs && $isMultiple ? 'app_contributor' : '',
                    default => 'app_'.$page} : '';
                $returnArray[] =
                    [self::label => $this->translateString($prefix.$page.(str_contains($page,self::informationNode) ? $sidebarSuffix : '')),
                        self::route => $route,
                        self::routeIDs => $routeIDs,
                        self::error => $route!=='' && CheckDocClass::getDocumentCheck($request,$this->translator,$page,routeIDs: $routeIDs)];
            }
        }
        return $returnArray;
    }

    /** Checks if the position of the applicant is student and if so, if students are allowed to submit an application.
     * @param string $committeeType current committee type
     * @param array<string, mixed> $coreDataArray array containing the information about the core data page
     * @param bool $returnArray if true, a bool is returned, otherwise an array with key 'isAllowed' and the bool as a string as value
     * @return bool|array if $returnArray is true, an array. if $returnArray is false: true if students are allowed to submit an application, false otherwise.
     */
    protected function getStudentAllowed(string $committeeType, array $coreDataArray, bool $returnArray = true): bool|array
    {
        $returnVal = !in_array($committeeType,self::committeeNoStudent,true) || $coreDataArray[self::applicant][self::position]!==self::positionsStudent;
        return $returnArray ? ['isAllowed' => $this->getStringFromBool($returnVal)] : $returnVal;
    }

    /** Checks if any compensation is awarded by a certain type.
     * @param array|string $compensation array containing the compensation
     * @param string $type type of awarding to be checked. Defaults to 'code'
     * @return bool true if any compensation is awarded later by a certain type, false otherwise
     */
    protected function checkCompensationAwarding(array|string $compensation, string $type = 'code'): bool
    {
        $compensationTypes = $compensation[self::compensationTypeNode] ?? '';
        $isCompensationAwarding = false;
        $isLater = in_array($type,['code','name'],true);
        $deliverTypes = ['eMail','mail','phone'];
        if ($compensationTypes!=='' && !array_key_exists(self::compensationNo,$compensationTypes)) { // at least one type except 'no compensation' was selected
            foreach (array_keys($compensationTypes) as $name) {
                $awardingKey = $name.self::awardingNode;
                if ($name!==self::compensationOther && array_key_exists($awardingKey,$compensation)) {
                    $awarding = $compensation[$awardingKey];
                    $chosen = $awarding[self::chosen];
                    if ($isLater) {
                        $isCompensationAwarding = array_key_exists(self::laterTypesName,$awarding) && $awarding[self::laterTypesName]===$type;
                    } elseif (in_array($type,$deliverTypes,true)) {
                        $isCompensationAwarding = $chosen===self::awardingDeliver && $awarding[self::descriptionNode]===$type || ($awarding[self::lotteryStart] ?? '')===$type;
                    } else {
                        $isCompensationAwarding = $chosen===$type;
                    }
                }
                if ($isCompensationAwarding) {
                    break;
                }
            }
        }
        return $isCompensationAwarding;
    }

    /** Checks for every key in \$inputs if the corresponding key in \$nodeArray is neither empty nor equals the value of the key in $inputs.
     * @param array|string $nodeArray Array where inputs are checked
     * @param array $inputs keys: keys in $nodeArray to be checked. values: values to be checked against
     * @return bool true if any of the checked elements is neither empty nor equals the respective $inputs value, false otherwise
     */
    protected function checkInput(array|string $nodeArray, array $inputs): bool
    {
        if ($nodeArray==='' || $nodeArray===[]) {
            return false;
        }
        foreach ($inputs as $key => $value) {
            $curValue = $nodeArray[$key] ?? ''; // as the state of the document when entering the page is checked, the array key may not exist
            if ($curValue!=='' && $curValue!==$value) {
                return true;
            }
        }
        return false;
    }

    /** Initializes the input array.
     * @return array<string, array[]> keys: 'pageNames', 'pageInputs' (values: empty arrays)
     */
    protected function setInputArray(): array
    {
        return [self::pageNames => [], self::pageInputs => []];
    }

    /** Sets the hint saying that inputs on other pages are deleted.
     * @param array<string, mixed> $pages array with keys 'pageNames' and 'pageInputs'
     * @return string hint with inputs that are deleted
     */
    protected function setInputHint(array $pages): string
    {
        $count = count($pages[self::pageNames]);
        if ($count>0) {
            return $this->translateString('multiple.inputs.hint',['pages' => $count, 'page' => $this->replaceDummyString($pages[self::pageNames],useAnd: false), 'inputs' => str_replace(self::dummyString,', ',$this->replaceDummyString($pages[self::pageInputs],useAnd: false))]); // replace last 'dummyString' by the 'lastRespectively' value and the other ones by a comma
        }
        return '';
    }

    /** Replaces all occurrences of 'dummyString' with ', ' except for the last occurrence which will be replaced by calling replaceString(). If the input is an array, it will first be imploded with 'dummyString' as the separator.
     * @param string|array $input string where 'dummyString' will be replaced
     * @param string $replaceString string to replace the other occurrences. Defaults to ', '
     * @param string $replace translation key for the string to replace the last occurrence. Will use the 'pdf' domain
     * @param bool $useAnd if $replace is empty, the last occurrence will be replaced with 'and' if true, otherwise with 'respectively'
     * @return string input string with replaced strings
     */
    protected function replaceDummyString(string|array $input, string $replaceString = ', ', string $replace = '', bool $useAnd = true): string
    {
        if (is_array($input)) {
            $input = implode(self::dummyString,$input);
        }
        return str_replace(self::dummyString,$replaceString,$this->replaceString($input,self::dummyString,$replace!=='' ? $this->translateStringPDF($replace) : '',$useAnd));
    }

    /** Replaces either the first or last occurrence of a string in a string.
     * @param string $input string where the occurrence gets replaced
     * @param string $search string to be replaced. Defaults to a comma
     * @param string $replace string that should replace the occurrence
     * @param bool $useAnd if $replace is empty, the occurrence will be replaced with 'and' if true, otherwise with 'respectively'
     * @return string \$input with the last occurrence of \$search replaced or \$input if it does not contain \$search
     */
    protected function replaceString(string $input, string $search = ',', string $replace = '', bool $useAnd = true): string
    {
        return str_contains($input,$search) ? substr_replace($input,$replace==='' ? $this->translateString('multiple.inputs.'.($useAnd ? 'lastAnd' : 'lastRespectively')) : $replace, strrpos($input,$search),strlen($search)) : $input;
    }

    /** Checks whether a pre or post information is chosen by calling getInformationString. If $element is the request, the most recent document will be used.
     * @param Request|SimpleXMLElement $element Either the request or the root node of the xml-document.
     * @param array<string, mixed> $routeParams if $element is a SimpleXMLElement, the route parameters
     * @return string 'pre' if pre information is chosen, 'post' if pre information is answered with no and post information is answered with yes, 'noPre' if pre information is answered with no and no post information is chosen, 'noPost' if pre and post information are answered with no, empty string otherwise (i.e., no pre information is chosen)
     */
    protected function getInformation(Request|SimpleXMLElement $element, array $routeParams = []): string
    {
        if ($element instanceof Request) {
            $routeParams = $this->getRouteParams($element);
            if (!($this->getMeasureTimePointNode($element) instanceof SimpleXMLElement)) { // a page was opened before a proposal was created/loaded or a non-existent study / group / measure time point was opened
                return '';
            }
        }
        return $this->getInformationString($this->xmlToArray($this->getMeasureTimePointNode($element,[self::studyID => $routeParams[self::studyID], self::groupID => $routeParams[self::groupID], self::measureID => $routeParams[self::measureID]]))[self::informationNode]);
    }

    /** Creates the string for the con template.
     * @param array<string, mixed> $measureArray array containing the information about the current measure time point
     * @param bool $addDescription if true, the entered text, if applicable, is added
     * @param bool $addNoTemplate if true, the sentence that no template could be created, if applicable, is added
     * @param array<string, mixed> $routeParams if $addNoTemplate is true, the route parameters of the current measure time point
     * @param bool $addTemplate if true, the template sentence will be added regardless of the choice in texts
     * @param bool $markInput if true, custom text will be surrounded by a span-tag
     * @return string con template text
     */
    protected function getConTemplateText(array $measureArray, bool $addDescription = true, bool $addNoTemplate = false, array $routeParams = [], bool $addTemplate = false, bool $markInput = false): string
    {
        $information = $this->getInformationString($measureArray[self::informationNode]);
        $returnString = '';
        if (in_array($information,self::prePostArray,true)) { // information is given
            $conArray = $measureArray[self::textsNode][self::conNode] ?? '';
            if ($conArray!=='') {
                $isTemplate = $conArray[self::conTemplate]==='1';
                $burdensRisksArray = $measureArray[self::burdensRisksNode];
                $isBurdensRisks = $this->getBurdensRisks($burdensRisksArray, true);
                if ($isTemplate || $addTemplate) {
                    $translationPrefix = 'projectdetails.pages.texts.con.template.';
                    if (!$isBurdensRisks) { // add no burdens/risks
                        $risksArray = $burdensRisksArray[self::risksNode][self::risksTypesNode];
                        $returnString .= ' '.$this->translateString($translationPrefix.self::risksNode,[self::informationNode => $information, 'isOnlyFinding' => $this->getStringFromBool($risksArray!=='' && array_key_exists(self::risksFinding,$risksArray))]);
                    }
                    if ($addNoTemplate && $returnString==='') { // add sentence that no template could be created
                        $returnString = $this->translateString($translationPrefix.'noTemplate',['routeIDs' => '{&quot;'.self::studyID.'&quot;:'.'&quot;'.$routeParams[self::studyID].'&quot;, &quot;'.self::groupID.'&quot;:&quot;'.$routeParams[self::groupID].'&quot;, &quot;'.self::measureID.'&quot;:&quot;'.$routeParams[self::measureID].'&quot;}']);
                    }
                }
                if ($addDescription && (!$isTemplate || $isBurdensRisks)) { // add description
                    $returnString .= ' '.(array_key_exists(self::descriptionNode,$conArray) ? $this->addMarkInput($conArray[self::descriptionNode],$markInput) : '');
                }
            }
        }
        return trim($returnString);
    }

    /** Checks if burdens or risks except 'noBurdens' and 'noRisks' are selected.
     * @param array<string, mixed> $burdensRisksArray array containing the burdens and risks information
     * @param bool $checkFinding if true, then for risks, true is only returned if not only finding is selected
     * @return bool true if burdens or risks are selected, false otherwise
     */
    protected function getBurdensRisks(array $burdensRisksArray, bool $checkFinding = false): bool
    {
        foreach ([self::burdensNode,self::risksNode] as $type) {
            if ($this->getBurdensOrRisks($burdensRisksArray, $type)[0] && ($type===self::burdensNode || $this->checkOnlyFinding($burdensRisksArray[$type][self::risksTypesNode]))) {
                return true;
            }
        }
        return false;
    }

    /** Checks if either burdens, risks, or burdens/risks for contributors or third partis are selected.
     * @param array|string $burdensRisksArray array containing the burdens and risks information
     * @param string $type must equal 'burdens','risks', 'burdensRisksContributors' or 'burdensRisksUninvolved'
     * @param bool $checkEveryday if true and $type equals 'burdens', the first element of the return array is only true if the 'burdensEveryday' question is answered with yes
     * @return array 0: true if any option except 'no' is selected, 1: true if 'no' is selected; otherwise false in both cases
     */
    protected function getBurdensOrRisks(array|string $burdensRisksArray, string $type, bool $checkEveryday = true): array
    {
        $typeArray = $burdensRisksArray[$type] ?? [];
        $tempArray = $typeArray[$type.'Type'] ?? '';
        $tempArray = $tempArray==='' ? [] : $tempArray;
        if ($tempArray===[]) {
            return [false,false];
        }
        $isNo = array_key_exists('no'.ucfirst($type),$tempArray);
        return [!$isNo && ($type!==self::burdensNode || !$checkEveryday || $typeArray[self::burdensEveryday]=='0'),$isNo];
    }

    /** Sets the positions for the applicant with and without qualification. Additionally, all positions are translated.
     * @param Session $session current session
     * @return array<int, array<string, string>> 0: positions without qualification, 1: positions with qualification, 2: all positions translated
     */
    protected function setPositions(Session $session): array
    {
        $isNotStudent = !in_array($this->getCommitteeType($session),self::committeeStudent,true);
        $studentOption = [self::positionsStudent => ''];
        $positionsTranslated = self::positionsTypes;
        foreach ($positionsTranslated as $position => $translation) {
            $positionsTranslated[$position] = $this->translateString($translation);
        }
        $positionsApplicant = array_diff_key(self::positionsTypes,$isNotStudent ? $studentOption : []);
        return [$positionsApplicant,array_intersect_key($positionsApplicant,array_merge([self::positionsPhd => ''],$isNotStudent ? [] : $studentOption)),$positionsTranslated];
    }

    /** Gets all tasks and the mandatory tasks that are possible for the current committee, i.e., with or without supervision.
     * @param Request $request request
     * @return array<int, list<string>> 0: possible tasks, 1: mandatory tasks
     */
    protected function getTasks(Request $request): array
    {
        $session = $request->getSession();
        $committeeType = $this->getCommitteeType($session);
        $hasSupervisorPhD = in_array($committeeType,self::committeeSupervisorPhD, true);
        $hasSupervisor = in_array($committeeType,self::committeeSupervisor,true) || $hasSupervisorPhD;
        return [array_values($hasSupervisor
                    ? self::tasksNodes
                    : array_diff(self::tasksNodes,[self::taskSupervision])),
                array_values($hasSupervisor && in_array($this->xmlToArray($this->getXMLfromSession($session,getRecent: true))[self::appDataNodeName][self::coreDataNode][self::applicant][self::position],array_merge([self::positionsStudent], $hasSupervisorPhD ? [self::positionsPhd] : []))
                    ? self::tasksMandatory
                    : array_diff(self::tasksMandatory,[self::taskSupervision]))];
    }

    /** Checks if the qualification question was answered with yes.
     * @param array<string, mixed> $coreDataArray array containing the core data data
     * @return bool true if qualification questions exists and was answered with yes, false otherwise
     */
    protected function getQualification(array $coreDataArray): bool
    {
        return ($coreDataArray[self::qualification] ?? '')=='0';
    }

    /** Creates a response for downloading a file.
     * @param Session $session current session
     * @param bool $isXML if true, the xml-file should be downloaded, a zip file containing the xml-file and pdf-files otherwise
     * @param Request|null $request if the complete proposal should be downloaded, the request
     * @param bool $getSecondLast if true, the second most recent xml-file will be downloaded, i.e., if the review process changes and the xml-file with the information before the change should be downloaded. Therefore, may only be true if $isXML is true
     * @return Response Response containing the download
     */
    protected function getDownloadResponse(Session $session, bool $isXML = true, Request $request = null, bool $getSecondLast = false): Response
    {
        $currentDate = $this->getCurrentTime();
        $filename = $session->get(self::fileName);
        $filenameExt = $filename.$currentDate->format('_YmdHi').'.xml'; // add date and time to file name of xml file
        $filename .= '_';
        $xml = $this->createDOM();
        if ($isXML && $getSecondLast) {
            $tempArray = $session->get(self::docNameRecent); // must exist at this point
            $xmlToSave = simplexml_load_string($tempArray[count($tempArray)-2]);
        } else {
            $xmlToSave = $this->getXMLfromSession($session,getRecent: true);
        }
        // add date to xml
        $curDate = $currentDate->format('Y-m-d H:i:s');
        $xmlToSave->{self::saveNodeName} = $curDate;
        if (!$isXML) {
            $xmlToSave->{self::pdfNodeName} = $curDate;
        }
        $this->setToolVersion($xmlToSave);
        $xml->loadXML($xmlToSave->asXML()); // formatted xml
        $xml = $xml->saveXML(); // formatted xml
        if (!$isXML) {
            $curDate = '_'.$currentDate->format('Ymd');
            $pdfExt = $curDate.'.pdf';
            $singleDocsName = $this->translateStringPDF('filenames.singleDocs').$curDate;
            $zip = new ZipArchive();
            $folderName = $filename.(self::$isCompleteForm ? $this->translateStringPDF('filenames.completeForm').$curDate : $singleDocsName);
            $zipName = sys_get_temp_dir().'/'.$folderName.'.zip';
            $zip->open($zipName,ZipArchive::CREATE | ZipArchive::OVERWRITE);
            $zip->addEmptyDir($folderName);
            $folderName .= '/';
            $singleDocsFolder = $folderName.(self::$isCompleteForm ? $filename.$singleDocsName.'/' : '');
            try {
                $this->fpdi = new Fpdi();
                $this->pdfParticipation = new PdfCollection(); // for single documents
                $this->failureName = '';
                $tempFolder = self::tempFolder.'/';
                $sessionIDExt = $session->getId().'.pdf';
                if (self::$isCompleteForm) {
                    $this->addPDF($tempFolder.'complete'.$sessionIDExt);
                }
                $applicationPrefix = $tempFolder.'application';
                if (self::$isCompleteForm) {
                    $applicationFilename = $applicationPrefix.'CompleteForm'.$sessionIDExt; // if other vote is answered with no, file is identical to 'application'
                    (new PdfCollection())->addPdf($applicationFilename,'1-'.($this->addPDF($applicationFilename)-1));
                    $files = $request->files->all()['complete_form'];
                    $this->addCustomPDF(self::voteNode,$files);
                    $this->addParticipationPDFs($session,true,$files);
                    // set meta data
                    $versionParam = [self::toolVersionAttr => self::toolVersion];
                    $this->fpdi->SetTitle($this->translateStringPDF('metadata.title'));
                    $this->fpdi->SetAuthor($this->translateStringPDF('metadata.author'));
                    $this->fpdi->SetCreator($this->translateStringPDF('metadata.version',$versionParam));
                    $this->fpdi->SetKeywords($this->translateStringPDF('metadata.keywords',array_merge($versionParam,['createTime' => $this->convertDate($currentDate,false)])));
                    // add to zip
                    $folderNameWithFilename = $folderName.$filename;
                    $zip->addFromString($folderNameWithFilename.$this->translateStringPDF('filenames.completeForm').$pdfExt, $this->fpdi->Output( $folderNameWithFilename.$this->translateStringPDF('filenames.completeForm').$pdfExt,PdfMerger::MODE_STRING));
                    $zip->addEmptyDir($singleDocsFolder);
                }
                $singleDocsFolder .= $filename;
                $this->fpdi = new Fpdi();
                $applicationFilename = $applicationPrefix.(self::$isCompleteForm ? 'SingleDocs' : '').$sessionIDExt;
                $zip->addFromString($singleDocsFolder.$this->translateStringPDF('filenames.application').$pdfExt,(new PdfMerger(new Fpdi()))->merge((new PdfCollection())->addPdf($applicationFilename,'1-'.($this->addPDF($applicationFilename)-1)) ,PdfMerger::MODE_STRING));
                $this->addParticipationPDFs($session);
                $zip->addFromString($singleDocsFolder.$this->translateStringPDF('filenames.participation').$pdfExt,(new PdfMerger(new Fpdi()))->merge($this->pdfParticipation,PdfMerger::MODE_STRING)); // if single documents, with time, otherwise without
                $this->removeTempFiles($session);
            } catch (\Throwable) {
                $session->set(self::pdfLoad,$this->failureName);
                $this->removeTempFiles($session);
                $zip->close();
                return $this->redirectToRoute('app_completeForm');
            }
            $zip->addFromString($folderName.$filenameExt,$xml);
            $zip->close();
            $filenameExt = basename($zipName);
        }
        $returnResponse = new Response($isXML ? $xml : file_get_contents($zipName), Response::HTTP_OK,
            array_merge([
                'Content-Type' => $isXML ? 'text/xml' : 'application/zip',
                'Content-Disposition' => 'attachment;filename="'.$filenameExt.'"'],
                $isXML ? [] : ['Content-Length' => filesize($zipName)]));
        if (!$isXML) {
            unlink($zipName);
        }
        return $returnResponse;
    }

    /** Returns the current date with Berlin timezone.
     * @return DateTime current date
     */
    protected function getCurrentDate(): DateTime
    {
        try {
            return new DateTime('today',$this->getTimezone());
        } catch (\Throwable) {
            return new DateTime(); // without timezone
        }
    }

    /** Returns the current time with Berlin timezone.
     * @return DateTime current time
     */
    protected function getCurrentTime(): DateTime
    {
        try {
            return new DateTime('now',$this->getTimezone());
        } catch (\Throwable) {
            return new DateTime(); // without timezone
        }
    }

    /** Adds the PDFs for participation.
     * @param Session $session current session
     * @param bool $isCompleteForm if true, custom PDFs will be added, if any. If false, documents will be added to $this->pdfParticipation
     * @param array $files if $isCompleteForm is true, array containing the files from measures that may be added
     * @throws FileNotFoundException
     * @throws PdfTypeException
     * @throws CrossReferenceException
     * @throws PdfReaderException
     * @throws InvalidArgumentException
     * @throws PdfParserException
     * @throws FilterException
     */
    private function addParticipationPDFs(Session $session, bool $isCompleteForm = false, array $files = []): void
    { // placed here because is called by getDownloadedResponse() and calls addPDF()
        $sessionIDExt = $session->getId().'.pdf';
        $tempFolder = self::tempFolder.'/';
        $customPDFs = $session->get(self::pdfParticipationCustom);
        foreach ($session->get(self::pdfParticipationArray) as $ids) {
            $idSuffix = $this->concatIDs($ids);
            // custom PDFs, if any
            $folderPrefix = $tempFolder.'participation';
            $filename = $folderPrefix.($isCompleteForm ? 'Marked' : '').$idSuffix.$sessionIDExt;
            if ($isCompleteForm) {
                $this->addPDF($filename);
                $curCustomPDFs = $customPDFs[$ids[0]][$ids[1]][$ids[2]] ?? [];
                foreach (self::customPDForder as $custom) {
                    if (in_array($custom,$curCustomPDFs)) {
                        $this->addPDF($folderPrefix.$idSuffix.$custom.$sessionIDExt);
                        $this->addCustomPDF($custom.$idSuffix,$files);
                    }
                }
            } else {
                $numPages = $this->fpdi->setSourceFile($filename);
                // if no participation was created, the pdf has only two pages (hint that no participation was created and empty page). If 'pages' is passed to 'addPdf' with a '-', end page must be greater than start page.
                $this->pdfParticipation->addPdf($filename,'1'.($numPages>2 ? '-'.($numPages-1) : ''));
            }
        }
    }

    /** Adds a custom pdf if it exists.
     * @param string $name key in $files to be checked for existence
     * @param array<string, mixed> $files array with custom PDFs
     * @throws CrossReferenceException
     * @throws FilterException
     * @throws PdfTypeException
     * @throws PdfParserException
     * @throws PdfReaderException
     */
    private function addCustomPDF(string $name, array $files): void
    {
        if (array_key_exists($name,$files) && $files[$name]!==null) {
            $file = $files[$name];
            $this->failureName = $file->getClientOriginalName();
            $pathname = $file->getPathname();
            $fileContents = file_get_contents($pathname);
            if (preg_match("/^%PDF-1./", $fileContents)) {
                $version = intval(substr($fileContents,strpos($fileContents,'%PDF-1.')+7,1));
                if ($version>4) { // convert pdf to 1.4
                    $ghostscript = new Ghostscript(['quiet' => false]);
                    $device = $ghostscript->createPdfDevice($pathname.'.pdf');
                    $device->setCompatibilityLevel(1.4);
                    $device->createProcess($pathname)->run();
                    $pathname .= '.pdf';
                }
            }
            // add pdf
            $this->addPDF($pathname,false);
        }
    }

    /** Add a pdf.
     * @param string $filename complete path to the pdf
     * @param bool $removeLastPage if true, the last page of the pdf is removed
     * @return int number of pages
     * @throws CrossReferenceException
     * @throws FilterException
     * @throws PdfParserException
     * @throws PdfTypeException
     * @throws PdfReaderException
     */
    private function addPDF(string $filename, bool $removeLastPage = true): int
    {
        $numPages = $this->fpdi->setSourceFile($filename);
        for ($curPage = 1; $curPage<$numPages+($removeLastPage ? 0 : 1); ++$curPage) {
            $importedPage = $this->fpdi->importPage($curPage, PageBoundaries::CROP_BOX, true,true);
            $size = $this->fpdi->getTemplateSize($importedPage);
            $this->fpdi->AddPage($size['orientation'],[$size['width'],$size['height']]);
            $this->fpdi->useTemplate($importedPage);
        }
        return $numPages;
    }

    /** Sets the session variables for the committee and the tool version.
     * @param Session $session current session
     * @param string $committeeType committee type
     * @param string $locale locale to be used for translations of the committee
     * @param bool $setSession if true, the variables are saved in the session
     * @return array<string, bool|string> session variables
     */
    protected function setCommittee(Session $session, string $committeeType, string $locale, bool $setSession = true): array
    {
        $tempArray = ['committeeType' => $committeeType, self::toolVersionAttr => self::toolVersion, self::isCommitteeBeta => in_array($committeeType,$this->getCommitteeTypesBeta(),true)];
        foreach (['committeeNom','committeeGen','committeeDat','committeeAcc','committeeLocation','committeeLocationPure','committeeLocationDat','committeeLocationGen'] as $type) {
            $tempArray[$type] = $this->translator->trans('committee.'.$type,['committee' => $committeeType],'messages',$locale);
        }
        if ($setSession) {
            $session->set(self::committeeParams,$tempArray); // separate elements
        }
        return $tempArray;
    }

    /** Sets the temp variables for saving filename and committee.
     * @param Session $session current session
     * @param array<string, mixed> $data array containing the data
     * @param bool $setCommitteeChange if true, it will first be checked whether the checkbox for changing the committee is checked
     */
    protected function setTemp(Session $session, array $data, bool $setCommitteeChange = false): void
    {
        $setData = !$setCommitteeChange;
        if ($setCommitteeChange) {
            $setData = array_key_exists(self::committeeChange,$data);
        }
        if ($setData) {
            $session->set(self::committeeChangeTemp,true);
            $session->set(self::fileNameTemp,$data[self::fileName] ?? '');
            $session->set(self::committeeTemp,$data[self::committee]);
            $session->set(self::requirementsTemp,array_key_exists(self::requirements,$data));
            $session->set(self::technicalHintTemp,array_key_exists(self::technicalHint,$data));
        } else { // remove keys in case the checkbox on page 'main' was de-selected
            $this->removeTemp($session,false);
        }
    }

    /** Removes the temp variables for saving the inputs as well as tee committeeParams parameters.
     * @param Session $session current session
     * @param bool $removeCommittee if true, the committee parameters will also be removed
     */
    protected function removeTemp(Session $session, bool $removeCommittee = true): void
    {
        foreach (array_merge([self::fileNameTemp,self::committeeTemp,self::requirementsTemp,self::technicalHintTemp,self::committeeChangeTemp],$removeCommittee ? [self::committeeParams] : []) as $temp) {
            $session->remove($temp);
        }
    }

    /** Sets the 'errorMessage' key in the session and redirects to the main page.
     * @param Session $session current session
     * @return RedirectResponse Response redirecting to the main page
     */
    protected function setErrorAndRedirect(Session $session): RedirectResponse
    {
        $session->set(self::errorModal,'');
        return $this->redirectToRoute('app_main');
    }

    /** Calls getDocumentCheck().
     * @param string $page if not an empty string, only the errors on a single page are checked
     * @param bool $returnCheck if true and $page is an empty string, a boolean is returned whether no errors were found
     * @param SimpleXMLElement|bool|null $element if not null, the xml document to be checked
     * @return string|bool if \$page is an empty string and \$returnCheck is true: true is no errors were found, false otherwise; otherwise: string with errors or message that no errors were found
     */
    protected function getErrors(Request $request, string $page = '', bool $returnCheck = false, SimpleXMLElement|bool $element = null ): string|bool
    {
        try {
            return CheckDocClass::getDocumentCheck($request,$this->translator, $page, $returnCheck, $element, false);
        } catch (\Throwable) {
            return ''; // no need to return false if $returnCheck is true because an empty string is considered false
        }
    }

    /** Converts a string to a link
     * @param string $text string to be converted
     * @param string $link route to be linked to
     * @param string $routeIDs if provided, route IDs
     * @param string $fragment fragment to be added to the url
     * @return string converted string
     */
    protected function convertStringToLink(string $text, string $link, string $routeIDs = '', string $fragment = ''): string
    {
        return '<a class="linkInternal" href="'.$link.'" data-action="base#setDummySubmit" data-base-url-param="app_'.$link.($fragment!=='' ? '#'.$fragment : '').'"'.($link===self::landing ? 'data-base-page-param="Projectdetails"': '').($routeIDs!=='' ? 'data-base-route-i-ds-param="'.$routeIDs.'"' : '').'>'.$text.'</a>';
    }

    /** Eventually adds a span-tag to the string
     * @param string $text text
     * @param bool $addSpan true if span-tag should be added, false otherwise
     * @return string $text with eventually a span-tag
     */
    protected function addMarkInput(string $text, bool $addSpan): string
    {
        return $text!=='' ? ($addSpan ? '<span class="markInput">' : '').$text.($addSpan ? '</span>' : '') : '';
    }

    /** Creates the brief report.
     * @param Session $session current session
     * @param bool $getReviewError if true, return whether any information in the brief report makes a full review process necessary
     * @return array|bool if $getReviewError is true, true if the review process that results from the inputs is unequal to the selected review process, otherwise an array: keys: translated lines of the brief report (i.e., first column), values: array of two elements: 0: translated answers (i.e., second column), 1: whether the answer should be colored
     */
    protected function getBriefReport(Session $session, bool $getReviewError = true): array|bool
    {
        $appNode = $this->getXMLfromSession($session,getRecent: true);
        $reviewProcess = $session->get(self::reviewProcess);
        $isReviewFull = str_contains($reviewProcess,self::reviewProcessFull);
        $isFullDocs = $reviewProcess===self::reviewFullDocs;
        $isReviewFullParam = ['isFull' => $this->getStringFromBool($isReviewFull)];
        $parameters = array_merge($isReviewFullParam,['reviewProcess' => $reviewProcess]);
        // brief report
        $allBriefReports = []; // 0: heading, 1: array, keys: questions, values: 0: answer, 1: if true, answer will be displayed in red
        $headingTrans = $this->getProjectdetailsHeadings();
        $studyArray = $this->addZeroIndex($this->xmlToArray($appNode->{self::projectdetailsNodeName})[self::studyNode]);
        $multipleStudies = count($studyArray)>1;
        $appDataArray = $this->xmlToArray($appNode->{self::appDataNodeName});
        $medicineArray = $appDataArray[self::medicine];
        $coreDataArray = $appDataArray[self::coreDataNode];
        $tempVal = $coreDataArray[self::conflictNode][self::chosen];
        $allShort = $tempVal==='1'; // gets false if any question is either not yet answered or answered such that a full proposal is required or the line of the brief report is 'unclear'
        $conflictMedicine = [$this->getBriefReportHeading(self::conflictNode) => $this->getBriefReportAnswer(self::conflictNode,$tempVal==='0' ? self::answerYes : self::answerNo,$parameters,$getReviewError)];
        $isMedicinePhysician = false;
        $hasMedicine = $medicineArray!=='';
        if ($hasMedicine) {
            foreach ([self::medicine,self::physicianNode] as $type) {
                $tempVal = $medicineArray[$type][self::chosen];
                $allShort = $allShort && $tempVal==='1';
                $tempVal = $tempVal==='0';
                $isMedicinePhysician = $isMedicinePhysician || $tempVal;
                $parameters['is'.ucfirst($type)] = $this->getStringFromBool($tempVal);
            }
            $conflictMedicine[$this->getBriefReportHeading(self::medicine)] = $this->getBriefReportAnswer(self::medicine,$isMedicinePhysician ? self::answerYes : self::answerNo,$parameters,$getReviewError);
        }
        $tempArray = array_values($conflictMedicine);
        $anyFull = $getReviewError && (($tempArray[0][0] || $hasMedicine && $tempArray[1][0])); // (gets) true if any information makes a full review process necessary
        $anyUnclear = false; // gets true if any information is 'unclear'
        if (!$getReviewError || !$anyFull) { // check projectdetails only if conflict and medicine are 'no'
            $tempPrefix = 'completeForm.briefReport.levelHeadings.';
            $isMultipleParam = ['isMultiple' => $this->getStringFromBool($this->getMultiStudyGroupMeasure($appNode))];
            $levelHeadings = [self::originNew => $this->translateStringPDF($tempPrefix.self::originNew,$isMultipleParam), self::originExisting => $this->translateStringPDF($tempPrefix.self::originExisting,$isMultipleParam)] ; // information after level names whether new or existing data
            foreach ($studyArray as $studyID => $study) {
                $heading = $multipleStudies ? [self::studyNode => $headingTrans[self::studyNode].($studyID + 1)] : [];
                $groupArray = $this->addZeroIndex($study[self::groupNode]);
                $multipleGroups = count($groupArray)>1;
                foreach ($groupArray as $groupID => $group) {
                    if ($multipleGroups) {
                        $heading[self::groupNode] = $headingTrans[self::groupNode].($groupID + 1);
                    } else {
                        unset($heading[self::groupNode]);
                    }
                    $measureArray = $this->addZeroIndex($group[self::measureTimePointNode]);
                    $multipleMeasureTimePoints = count($measureArray)>1;
                    foreach ($measureArray as $measureID => $measureTimePoint) {
                        $briefReport = [];
                        if ($multipleMeasureTimePoints) {
                            $heading[self::measureTimePointNode] = $headingTrans[self::measureTimePointNode].($measureID + 1);
                        } else {
                            unset($heading[self::measureTimePointNode]);
                        }
                        $hasGroups = $measureTimePoint[self::groupsNode]!=='';
                        if ($hasGroups) { // checks if new data is collected
                            $informationArray = $measureTimePoint[self::informationNode];
                            $information = $this->getInformationString($informationArray);
                            $parameters[self::informationNode] = $information;
                            $informationIIArray = $measureTimePoint[self::informationIINode];
                            $isInformationII = $informationIIArray!=='';
                            $informationII = $isInformationII ? $this->getInformationString($informationIIArray) : '';
                            $allInformation = [$information, $informationII];
                            // information -> no need to check for informationII because 'examined' will falsify $allShort anyway if informationII is active
                            $preContentChosen = $informationArray[self::preContent] ?? '';
                            $allShort = $allShort && $preContentChosen===self::complete;
                            $preContent = [$preContentChosen, $isInformationII ? ($informationIIArray[self::preContent] ?? '') : ''];
                            $isNotPre = array_diff($allInformation, self::emptyPre)!==[];
                            $parameters['isNotPre'] = $this->getStringFromBool($isNotPre);
                            $isIncomplete = array_intersect($preContent, self::preContentIncomplete)!==[];
                            $parameters['isIncomplete'] = $this->getStringFromBool($isIncomplete);
                            $parameters['isCompletePost'] = $this->getStringFromBool(($informationArray[self::preComplete][self::chosen] ?? '')==='0' || $isInformationII && ($informationIIArray[self::preComplete][self::chosen] ?? '')==='0'); // needed for preContent
                            $briefReport[$this->getBriefReportHeading(self::informationNode)] = $this->getBriefReportAnswer(self::informationNode, $isNotPre || $isIncomplete ? self::answerNo : self::answerYes, $parameters, $getReviewError, [self::answerNo]);
                            // voluntary -> no need to check for chosen2 because if it exists, 'examined' will falsify $allShort anyway
                            $consentArray = $measureTimePoint[self::consentNode];
                            $tempArray = $consentArray[self::consentNode];
                            $consentChosen = $tempArray[self::chosen];
                            $isConsentOther = in_array(self::consentOther, [$consentChosen, $tempArray[self::chosen2Node] ?? '']);
                            $tempArray = $consentArray[self::voluntaryNode];
                            $voluntary = [$tempArray[self::chosen], $tempArray[self::chosen2Node] ?? 'yes'];
                            $isVoluntary = in_array(self::voluntaryConsentNotApplicable, $voluntary) || array_key_exists(self::voluntaryEnsureNode, $tempArray);
                            $compensationArray = $measureTimePoint[self::compensationNode];
                            $allShort = $allShort && $compensationArray[self::compensationTypeNode]!=='';
                            $parameters['isVoluntary'] = $this->getStringFromBool($isVoluntary);
                            $parameters['isConsent'] = $this->getStringFromBool($isConsentOther);
                            $compensationVoluntaryArray = ($compensationArray[self::compensationVoluntaryNode] ?? '') ?: [];
                            $allShort = $allShort && array_diff($voluntary, ['yes'])===[] && (!array_key_exists(self::compensationVoluntaryNode, $compensationArray) || array_key_exists(self::compensationVoluntaryNo,$compensationVoluntaryArray)) && in_array($consentChosen, [self::consentWritten,'digital',self::consentOral]);
                            $briefReport[$this->getBriefReportHeading(self::voluntaryNode)] = $this->getBriefReportAnswer(self::voluntaryNode, in_array(self::voluntaryConsentNo, $voluntary)
                                ? self::answerNo
                                : (count(array_diff_key(['amount' => '', 'inequality' => '','income' => '',self::compensationVoluntaryOther => ''],$compensationVoluntaryArray))<4 // compensation may compromise voluntariness
                                    ? self::answerRestricted
                                    : ($isVoluntary || // voluntariness not applicable or any examined is selected such that voluntary ensure is asked
                                    $isConsentOther // consent is 'other'
                                        ? self::answerUnclear : self::answerYes)), $parameters, $getReviewError, [self::answerRestricted, self::answerNo]);
                            // terminate cons
                            $measuresArray = $measureTimePoint[self::measuresNode];
                            $isLonger30 = $this->getDuration($measuresArray[self::durationNode]);
                            $compensationTerminate = $compensationArray[self::terminateNode][self::chosen] ?? '';
                            $isNoCompensationTerminate = $compensationTerminate===self::terminateNothing;
                            $terminateCons = $consentArray[self::terminateConsNode][self::chosen];
                            $isTerminateCons = $terminateCons==='1';
                            $isShorter30Terminate = !$isLonger30 && $isNoCompensationTerminate;
                            $parameters['isTerminateCons'] = $this->getStringFromBool($isTerminateCons);
                            $parameters['isDuration'] = $this->getStringFromBool($isShorter30Terminate);
                            $parameters['isFullInformation'] = $this->getStringFromBool($isFullDocs && in_array($information, self::prePostArray,true));
                            $allShort = $allShort && $terminateCons==='0' && (!array_key_exists(self::terminateNode, $compensationArray) || in_array($compensationTerminate, self::terminateTypes));
                            $briefReport[$this->getBriefReportHeading(self::terminateConsNode)] = $this->getBriefReportAnswer(self::terminateConsNode, $isTerminateCons // cons if withdrawal or  no compensation if withdrawal
                                ? self::answerNo
                                : ($isLonger30 && $isNoCompensationTerminate // duration>30min and no compensation if withdrawal
                                    ? self::answerRestricted
                                    : ($compensationTerminate===self::terminateOther || $isShorter30Terminate // other compensation if withdrawal or duration at most 30 minutes and no compensation if withdrawal
                                        ? self::answerUnclear : self::answerYes)), $parameters, $getReviewError, [self::answerRestricted, self::answerNo]);
                            // examined
                            $groupsArray = $measureTimePoint[self::groupsNode];
                            $examinedArray = $groupsArray[self::examinedPeopleNode] ?: []; // if not an array, then is must be an empty string, i.e., nothing chosen yet
                            $minAge = $groupsArray[self::minAge];
                            $isMinAge = $minAge!=='';
                            $isUnder18 = $isMinAge && $minAge<18;
                            $disease = $groupsArray[self::diseaseNode] ?? '';
                            $allShort = $allShort && $isMinAge && !$isUnder18 && $examinedArray!==[] && array_diff_key($examinedArray,[self::healthyExaminedNode => '', self::dependentExaminedNode => '', self::closedNode => '', 'otherPeople' => ''])===[];
                            $briefReport[$this->getBriefReportHeading(self::examinedPeopleNode)] = $this->getBriefReportAnswer(self::examinedPeopleNode,
                              array_intersect_key($examinedArray,[self::wardsExaminedNode => '', self::examinedConsentNode => '', 'medical' => '', 'institutional' => '', 'vulnerable' => '', 'otherVulnerable' => ''])!==[] || // any type where a full review process is required is selected
                                $disease==='0' // 'physical' is selected and disease is answered with yes
                                ? self::answerYes
                                : ($disease==='1' || // 'physical' is selected and disease is answered with no
                                   $isUnder18 // underage
                                    ? self::answerUnclear : self::answerNo), $parameters, $getReviewError);
                            // wards -> no need to set $allShort because checks for wards are implicitly included in checks for examined
                            $briefReport[$this->getBriefReportHeading(self::wardsExaminedNode)] = $this->getBriefReportAnswer(self::wardsExaminedNode, array_key_exists(self::wardsExaminedNode, $examinedArray) ? self::answerNo : ($isUnder18 ? self::answerUnclear : self::answerYes), $parameters, $getReviewError, [self::answerNo]);
                            // pre content -> no need to set $allShort because checks for pre content are implicitly included in checks for information
                            $briefReport[$this->getBriefReportHeading(self::preContent)] = $this->getBriefReportAnswer(self::preContent, in_array(self::deceit, $preContent) // deceit was chosen
                                ? self::answerYes
                                : (array_intersect($allInformation, [self::post, self::noPost])!==[] // no information is given
                                    ? self::answerUnclear : self::answerNo), $parameters, $getReviewError);
                            // burdens and risks
                            $burdensRisksArray = $measureTimePoint[self::burdensRisksNode];
                            $burdensEveryday = $burdensRisksArray[self::burdensNode][self::burdensEveryday] ?? '';
                            $risksArray = $burdensRisksArray[self::risksNode];
                            $risksOccurrence = $risksArray[self::risksOccurrenceNode] ?? [];
                            $hasRisksOccurrence = ($risksOccurrence[self::risksOccurrenceNode.'Type'] ?? '')!=='';
                            $risksNoMeasure = $risksOccurrence[self::risksNoMeasureNode] ?? '';
                            $hasRisksNoMeasure = $risksNoMeasure!=='';
                            $isNotNecessary = $hasRisksNoMeasure && array_key_exists('notNecessary',$risksNoMeasure);
                            $hasRisksNotMeasureAnyButNotNecessary = $hasRisksNoMeasure && !$isNotNecessary;
                            $risksAfter = $risksArray[self::risksAfterNode] ?? ''; // can only be non-empty if $hasRisksOccurrence is true and $isNoRisksOccurrence is false
                            foreach ([self::burdensNode,self::risksNode,self::burdensRisksContributorsNode,self::burdensRisksUninvolvedNode] as $type) {
                                $isBurdens = $type===self::burdensNode;
                                $isRisks = $type===self::risksNode;
                                $tempArray = $burdensRisksArray[$type][$type.'Type'] ?: [];
                                $isChosen = $tempArray!==[];
                                $isCurrent = $isChosen && !array_key_exists('no'.ucfirst($type),$tempArray);
                                $allShort = $allShort && $isChosen && !$isCurrent;
                                $briefReport[$this->getBriefReportHeading($type)] = $this->getBriefReportAnswer($type,$isCurrent && (!$isBurdens || $burdensEveryday==='0') && (!$isRisks || $hasRisksOccurrence && ($risksAfter==='0' || $hasRisksNotMeasureAnyButNotNecessary)) ? self::answerYes : ($isBurdens && $burdensEveryday==='1' || $isRisks && ($risksAfter==='1' || $isNotNecessary) ? self::answerUnclear : self::answerNo),$parameters,$getReviewError);
                            }
                            // data privacy -> no set of $allShort because data privacy is only relevant for full proposals
                            if ($isReviewFull) {
                                $dataPrivacyArray = $measureTimePoint[self::privacyNode];
                                if (array_key_exists(self::createNode, $dataPrivacyArray)) {
                                    $create = $dataPrivacyArray[self::createNode][self::chosen];
                                    $isTool = $create===self::createTool;
                                    $responsibility = $dataPrivacyArray[self::responsibilityNode] ?? '';
                                    $marking = $dataPrivacyArray[self::markingNode][self::chosen] ?? '';
                                    $isMarkingOther = $marking===self::markingOther; // marking can not be created by the tool
                                    $answer = $create===self::createSeparate || // personal data are collected, but document should not be created by the tool
                                    $isTool && (!$isMarkingOther && $responsibility!==self::privacyNotApplicable || // if responsibility does not equal 'not applicable', personal data are collected
                                        in_array($dataPrivacyArray[self::dataPersonalNode] ?? '', self::dataPersonal)) || // research data are personal
                                    in_array($dataPrivacyArray[self::dataOnlineNode][self::chosen] ?? '', self::dataOnlinePersonal) // ip-addresses are collected
                                        ? self::answerYes
                                        : (in_array($create, [self::createSeparateLater, self::privacyNotApplicable]) || // data privacy is checked later or no information is given
                                        $isTool && $isMarkingOther // marking can not be created by the tool
                                            ? self::answerUnclear : self::answerNo);
                                } else { // data collection has already begun or funding is requested
                                    $answer = self::answerUnclear;
                                }
                                if (!$getReviewError) { // add only if brief report gets created to avoid using the answer for checking if the correct application process is chosen
                                    $briefReport[$this->getBriefReportHeading(self::privacyNode)] = $this->getBriefReportAnswer(self::privacyNode, $answer, $parameters, $getReviewError);
                                }
                            }
                        } else {
                            $dataSourceArray = $measureTimePoint[self::dataSourceNode];
                            $tempArray = $dataSourceArray[self::originNode];
                            $tempVal = $tempArray[self::chosen];
                            $allShort = $allShort && $tempVal!=='';
                            if ($tempVal===self::originExisting) { // checks if existing data is re-analysed
                                $originSourcesArray = $tempArray[self::originSourcesNode];
                                $hasOriginSources = $originSourcesArray!=='';
                                $originSourcesArray = $hasOriginSources ? $originSourcesArray : [];
                                // data source votes
                                $isOriginSourcesDocuments = array_key_exists('documents',$originSourcesArray);
                                if (array_key_exists('research',$originSourcesArray)) { // add only if data source votes question is asked
                                    $dataSourceVotesArray = $dataSourceArray[self::dataSourceVotesNode] ?? [];
                                    $votesResult = $dataSourceVotesArray[self::dataSourceResultNode][self::chosen] ?? '';
                                    $votesContributors = $dataSourceVotesArray[self::voteContributorsNode][self::chosen] ?? '';
                                    $allShort = $allShort && (in_array($votesResult,[self::dataSourceResultPositive,self::dataSourceResultNoVote]));
                                    $briefReport[$this->getBriefReportHeading(self::dataSourceVotesNode)] = $this->getBriefReportAnswer(self::dataSourceVotesNode,
                                        ($votesResult===self::dataSourceResultNegative || $votesContributors==='0'
                                        ? self::answerNo
                                        : ($votesContributors==='1'
                                            ? self::answerUnclear : self::answerYes)), $parameters,$getReviewError,[self::answerNo]);
                                }
                                if (array_key_exists(self::legitimizationNode,$dataSourceArray)) { // either all following keys exist or none
                                    // legitimization
                                    $tempArray = $dataSourceArray[self::legitimizationNode];
                                    $hasLegitimization = $tempArray!=='';
                                    $legitimizationOtherConsent = $hasLegitimization && array_diff_key($tempArray,[self::legitimizationConsentNew => '', 'consentExisting' => ''])!==[];
                                    $allShort = $allShort && $hasOriginSources && !$isOriginSourcesDocuments && $hasLegitimization && !$legitimizationOtherConsent;
                                    $briefReport[$this->getBriefReportHeading(self::legitimizationNode)] = $this->getBriefReportAnswer(self::legitimizationNode,
                                    $isOriginSourcesDocuments
                                    ? self::answerNo
                                    : ($hasOriginSources && $hasLegitimization && $legitimizationOtherConsent
                                        ? self::answerUnclear : self::answerYes),$parameters,$getReviewError,[self::answerNo]);
                                    // restriction
                                    $restriction = $dataSourceArray[self::restrictionNode][self::chosen];
                                    $publication = $dataSourceArray[self::publicationNode];
                                    $isRestricted = $restriction===self::restrictionRestricted;
                                    $allShort = $allShort && ($restriction===self::restrictionFree || $isRestricted && in_array($publication,['more','no']));
                                    $briefReport[$this->getBriefReportHeading(self::restrictionNode)] = $this->getBriefReportAnswer(self::restrictionNode,$isRestricted && $publication===self::publicationLess ? self::answerYes : self::answerNo,$parameters,$getReviewError);
                                    // data source identification
                                    $tempVal = $dataSourceArray[self::dataSourceIdentificationNode];
                                    $allShort = $allShort && $tempVal===self::dataSourceIdentificationNo;
                                    $briefReport[$this->getBriefReportHeading(self::dataSourceIdentificationNode)] = $this->getBriefReportAnswer(self::dataSourceIdentificationNode,in_array($tempVal,['yes','partly']) ? self::answerYes : self::answerNo,$parameters,$getReviewError);
                                    // data source burdens risks (contributors)
                                    $tempArray = [];
                                    foreach (self::dataSourceBurdensRisksNodes as $type) {
                                        $tempArray[$type] = $dataSourceArray[$type][self::chosen];
                                    }
                                    $allShort = $allShort && array_diff($tempArray,['1'])===[];
                                    $briefReport[self::getBriefReportHeading(self::dataSourceBurdensRisks)] = $this->getBriefReportAnswer(self::dataSourceBurdensRisks,in_array('0',$tempArray) ? self::answerYes : self::answerNo,array_merge($parameters,['isDataSourceBurdensRisks' => $this->getStringFromBool($tempArray[self::dataSourceBurdensRisks]==='0'), 'isDataSourceBurdensRisksContributors' => $this->getStringFromBool($tempArray[self::dataSourceBurdensRisks.'Contributors']==='0')]),$getReviewError);
                                }
                            }
                        } // data source
                        // add questions to time point
                        $allBriefReports[] = ['heading' => implode(', ', $heading).($levelHeadings[$hasGroups ? self::originNew : self::originExisting]), 'content' => array_merge($briefReport, $conflictMedicine)];
                        if ($getReviewError) {
                            foreach ($briefReport as $values) {
                                $anyFull = $anyFull || $values[0];
                                $anyUnclear = $anyUnclear || $values[1];
                            }
                        }
                        if ($getReviewError && $anyFull) { // at least one information makes a full review process necessary
                            break(3);
                        }
                    }
                }
            } // foreach study
        } // if !(getReviewError && anyFull)
        return $getReviewError ? ($coreDataArray[self::applicationProcessNode][self::chosen]!=='' && (str_contains($reviewProcess,self::reviewProcessFull) && !$anyFull && !$anyUnclear && $allShort || str_contains($reviewProcess,self::reviewProcessShort) && $anyFull)) : $allBriefReports;
    }

    /** Creates a heading for the brief report (i.e., first columns)
     * @param string $key translation key
     * @return string translated heading
     */
    private function getBriefReportHeading(string $key): string
    {
        $tempPrefix = 'completeForm.briefReport.';
        return '<b>'.$this->translateStringPDF($tempPrefix.'headings.'.$key).":</b>\n".$this->translateStringPDF($tempPrefix.$key);
    }

    /** Get an answer for a brief report.
     * @param string $key key to be used for the translation
     * @param string $answer answer to the question
     * @param array<string, mixed> $parameters parameters for the translation
     * @param bool $getFull if true, return whether the answer is in $coloredAnswers but unequal to 'unclear'
     * @param string[] $coloredAnswers if $answer equals any of these answers, the answer will be displayed in red except if the answer is 'unclear' which will be rendered in grey
     * @return array if $getFull is false: 0: whether the answer is in coloredAnswers but unequal to 'unclear', 1: whether the answer is 'unclear'. If getColored is true: array of two elements: 0: translated answer (i.e., second column), 1: color of the answer
     */
    private function getBriefReportAnswer(string $key, string $answer, array $parameters, bool $getFull, array $coloredAnswers = [self::answerYes]): array
    {
        $tempPrefix = 'completeForm.briefReport.';
        $isColored = in_array($answer,$coloredAnswers);
        $isUnclear = $answer===self::answerUnclear;
        return $getFull ? [$isColored,$isUnclear] : [$this->translateStringPDF($tempPrefix.'types.'.$answer).$this->translateStringPDF($tempPrefix.'linking.'.$key,(array_merge($parameters,['answer' => $answer]))),$isColored ? 'red' : ($isUnclear ? 'grey' : '')];
    }

    /** Creates a string indicating the type of information.
     * @param array<string, mixed> $information array containing the data of the information page
     * @return string 'pre' if pre information is chosen, 'post' if pre information is answered with no and post information is answered with yes, 'noPre' if pre information is answered with no and no post information is chosen, 'noPost' if pre and post information are answered with no, empty string otherwise (i.e., no pre information is chosen)
     */
    protected function getInformationString(array $information): string
    {
        $pre = $information[self::pre] ?? '';
        $post = $pre==='1' ? $information[self::post][self::chosen] : '';
        return $pre==='0' ? self::pre : ($pre==='1' ? ($post==='0' ? self::post : ($post==='1' ? self::noPost : 'noPre')) : '');
    }

    /** Checks whether data collection has already begun and participant documents would be reviewed.
     * @param string $reviewProcess current review process
     * @param Session $session session
     * @return bool true if data collection has already begun and participants documents would be reviewed, false otherwise
     */
    protected function getBegunDocs(string $reviewProcess, Session $session): bool
    {
        return $reviewProcess===self::reviewFullBegun || $reviewProcess===self::reviewShortBegun && !in_array($this->getCommitteeType($session),self::reviewShortChoose,true);
    }

    /** Removes the position 'phd' from all contributors except the first one if they have the task 'supervision'. If the position was removed, the tasks are also removed.
     * @param array<int, mixed> $contributorsArray contributors
     * @return array Indices of all contributors where the tasks were removed
     */
    protected function removePhd(array &$contributorsArray): array
    {
        $indices = [];
        $numContributors = count($contributorsArray);
        for ($index = 1; $index<$numContributors; ++$index) {
            $contributor = $contributorsArray[$index];
            $tasks = $contributor[self::taskNode];
            if ($contributor[self::infosNode][self::position]===self::positionsPhd && $tasks!=='' && array_key_exists(self::taskSupervision,$tasks)) {
                $contributor[self::infosNode][self::position] = '';
                $contributor[self::taskNode] = [];
                $contributorsArray[$index] = $contributor;
                $indices[] = $index;
            }
        }
        return $indices;
    }

    /** Removes the task 'supervision' from all contributors.
     * @param array<int, mixed> $contributorsArray contributors
     * @return array indices of all contributors where the task was removed
     */
    protected function removeSupervision(array &$contributorsArray): array
    {
        $indices = [];
        $numContributors = count($contributorsArray);
        for ($index = 1; $index<$numContributors; ++$index) {
            $tasks = $contributorsArray[$index][self::taskNode];
            if ($tasks!=='' && array_key_exists(self::taskSupervision,$tasks)) {
                unset($tasks[self::taskSupervision]);
                $indices[] = $index;
            }
            $contributorsArray[$index][self::taskNode] = $tasks;
        }
        return $indices;
    }

    /** Creates the sorted array of translated committees
     * @param string $committee current committee
     * @return array array with sorted and translated committee
     */
    protected function getCommitteeArray(string $committee = ''): array
    {
        $returnArray = [];
        foreach (self::committeeTypes as $heading => $committees) {
            $length = count($committees);
            if ($length>1 || $length===1 && !in_array($committee,$committees)) {
                $returnArray[$this->translateString($heading)] = $this->getTranslatedArray($committees,$committee);
            }
        }
        return $returnArray;
    }

    /** Translates all elements in the array.
     * @param array<string, string>|array<string, array<string, string>> $array keys: translation keys, values: either translation keys or array
     * @param string $exclude if not an empty string, value of an element that should not be added to the translated array
     * @return array translated array
     */
    protected function getTranslatedArray(array $array, string $exclude = ''): array
    {
        $returnArray = [];
        foreach ($array as $key => $value) {
            $keyTrans = $this->translateString($key);
            if (is_array($value)) {
                if ($value!==[]) {
                    $returnArray[$keyTrans] = $this->getTranslatedArray($value,$exclude);
                }
            } elseif ($value!==$exclude) {
                $returnArray[$keyTrans] = $value;
            }
        }
        ksort($returnArray); // sort alphabetically by translated keys
        return $returnArray;
    }

    /** Merges all keys and values of a multidimensional array in one array dimension.
     * @param array|string $array $array array to be flattened
     * @param bool $onlyValues if true, only the values will be merged, otherwise also the keys
     * @return array flattened array
     */
    protected function flattenArray(array|string $array, bool $onlyValues = false): array {
        if (!is_array($array)) {
            return [];
        }
        $returnArray = [];
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $returnArray = array_merge($returnArray,$onlyValues ? [] : [$key],$this->flattenArray($value));
            } else {
                $returnArray[] = $key;
            }
        }
        return $returnArray;
    }

    // functions involving xml

    /** Replaces all '<' in the values of the input with '&lt;'.
     * @param string|array $element element to be checked
     * @return array|string $element with opening tags replaced
     */
    private function replaceOpeningTag(Array|string $element): array|string
    {
        if (is_array($element)) {
            foreach ($element as $key => $value) {
                if (is_array($value)) {
                    $element[$key] = $this->replaceOpeningTag($value);
                } else {
                    $element[$key] = str_replace('<','&lt;',$value); // replace all opening tags
                }
            }
        } else {
            $element = str_replace('<','&lt;',$element);
        }
        return $element;
    }

    /** Checks if there are multiple studies, groups, or measure time points.
     * @param SimpleXMLElement $appNode root node of the xml-document
     * @return bool true if there are multiple studies, groups, or measure time points, false otherwise
     */
    protected function getMultiStudyGroupMeasure(SimpleXMLElement $appNode): bool
    {
        $studyArray = $this->xmlToArray($appNode->{self::projectdetailsNodeName})[self::studyNode];
        $groupArray = $studyArray[self::groupNode] ?? []; // 'group' node does only exist if there is only one study
        return !(array_key_exists(self::nameNode,$studyArray) && array_key_exists(self::nameNode,$groupArray) && array_key_exists(self::groupsNode,$groupArray[self::measureTimePointNode]));
    }

    /** Clones an xml-document and gets a measure time point node.
     * @param SimpleXMLElement $appNode document to be cloned
     * @param array $routeParams route parameter
     * @return array 0: cloned document, 1: cloned measure time point
     */
    protected function getClonedMeasureTimePoint(SimpleXMLElement $appNode, array $routeParams): array
    {
        $appNodeNew = $this->cloneNode($appNode);
        return [$appNodeNew,$this->getMeasureTimePointNode($appNodeNew,$routeParams)];
    }

    /** Clones an xml-element.
     * @param SimpleXMLElement $element element to be cloned
     * @return SimpleXMLElement the cloned element
     */
    protected function cloneNode(SimpleXMLElement $element): SimpleXMLElement
    {
        return simplexml_import_dom(dom_import_simplexml($element)->cloneNode(true));
    }

    /** Gets the project title for the study information.
     * @param Session $session current session
     * @param bool $getDifferent if true, an array will be returned with the second element indicating whether the project title for participants differs
     * @return string|array project title for the study information and eventually whether it differs for participants
     */
    protected function getProjectTitleParticipants(Session $session, bool $getDifferent = false): string|array
    {
        $coreDataArray = $this->xmlToArray($this->getXMLfromSession($session,getRecent: true)->{self::appDataNodeName}->{self::coreDataNode});
        $tempArray = $coreDataArray[self::projectTitleParticipation] ?? [];
        $projectTitle = $tempArray[self::descriptionNode] ?? $coreDataArray[self::projectTitle];
        return $getDifferent ? [$projectTitle,array_key_exists(self::descriptionNode,$tempArray)] : $projectTitle;
    }

    /** Gets the current measure time point node.
     * @param Request|SimpleXMLElement|bool $appNode Either the request or the root node of the xml-document.
     * @param array<string, mixed> $params array containing the IDs for the different levels. May only be empty if $appNode is a request. Then, the IDs from the request are used
     * @param bool $getFirst if $appNode is a request: true if the measure time point from the least recent document should be returned, false otherwise (i.e., the most recent one)
     * @return SimpleXMLElement|null measure time point node or null if either $appNode is false or a node cannot be found
     */
    protected function getMeasureTimePointNode(Request|SimpleXMLElement|bool $appNode, array $params = [], bool $getFirst = false): ?SimpleXMLElement
    {
        if ($appNode instanceof Request) {
            $params = $this->getRouteParams($appNode);
            $appNode = $this->getXMLfromSession($appNode->getSession(),getFirst: $getFirst);
        }
        return $appNode ? ($appNode->{self::projectdetailsNodeName}->{self::studyNode}[$params[self::studyID]-1]->{self::groupNode}[$params[self::groupID]-1]->{self::measureTimePointNode}[$params[self::measureID]-1] ?? null) : null;
    }

    /** Checks whether a page is active or not.
     * @param SimpleXMLElement|null $measure current measure time point
     * @param string $page name of page to be checked
     * @return bool true if the page is inactive, false otherwise
     */
    protected function checkInactivePage(SimpleXMLElement|null $measure, string $page): bool
    {
        return !($measure instanceof SimpleXMLElement) || count($measure->{$page}->children())===0;
    }

    /** Creates an empty DomDocument.
     * @return DOMDocument empty DomDocument
     */
    protected function createDOM(): DOMDocument
    {
        $doc = new DOMDocument('1.0', 'utf-8'); // create new xml-file to keep formatting
        $doc->preserveWhiteSpace = false;
        $doc->formatOutput = true;
        return $doc;
    }

    /** Get either the most or least recent xml-document from the session.
     * @param Session $session session where the document is stored
     * @param bool $getFirst if true, the oldest document is returned, i.e., the state when the page was entered, otherwise the most recent one
     * @param bool $getRecent if true, the most recent document including changes on other pages is returned, if it exists
     * @param bool $setRecent if true and no 'documentRecent' key exists in the session, it will be created with the same value as the 'document' key
     * @return SimpleXMLElement|bool xml-document or false if no xml-document exists (i.e., if the language is changed on the main page before an application was opened)
     */
    protected function getXMLfromSession(Session $session, bool $getFirst = false, bool $getRecent = false, bool $setRecent = false): SimpleXMLElement|bool
    {
        $docs = null;
        $docsRecent = $session->get(self::docNameRecent);
        if ($getRecent) {
            $docs = $docsRecent;
        }
        if ($docs===null) {
            $docs = $session->get(self::docName);
        }
        if ($setRecent && $docsRecent===null) { // needed to have the same number of documents in docName and docNameRecent
            $session->set(self::docNameRecent,$docs);
        }
        return $docs===null ? false : simplexml_load_string($docs[$getFirst ? 0 : count($docs)-1]);
    }

    /** Gets the data from a form and adds it to an xml-document.
     * @param FormInterface $form submitted form
     * @param SimpleXMLElement $element node where the form data is added
     * @return mixed data from the form
     */
    protected function getDataAndConvert(FormInterface $form, SimpleXMLElement $element): mixed
    {
        $data = $form->getData();
        $this->arrayToXml($data, $element);
        return $data;
    }

    /** Checks if the page should be left after submission. The following route must be the first row in the 'submitDummy' form element. If the page is left, the 'documentRecent' key in the current session is removes
     * @param FormInterface $form submitted form
     * @param Session $session current session
     * @param string $route current page
     * @return bool true if the page should be left, false otherwise
     */
    protected function getLeavePage(FormInterface $form, Session $session, string $route): bool
    {
        $submitDummy = (string) $form->get(self::submitDummy)->getData();
        if (str_contains($submitDummy,self::language)) { // one of the language forms was clicked
            return false;
        }
        $nextRoute = explode("\n",$submitDummy);
        $hasPreview = str_contains($nextRoute[0],self::preview);
        $nextRoute = trim($nextRoute[$hasPreview ? 1 : 0]); // first entry (and maybe the second, too) may be the position of the preview scrollbar
        $isSameRoute = substr($nextRoute,4)===$route;
        $isLeave = !$isSameRoute && ($submitDummy==='' || !in_array($nextRoute,['undo','download','documents',''],true)) || $isSameRoute && $hasPreview; // route in submitDummy starts with 'app_' (first check); check submitDummy in case the preview line exists twice; current and next route may be the same if a link in the preview is clicked that leads to the same page or the same page of another time point was clicked (last check)
        if ($isLeave) {
            $session->remove(self::docNameRecent);
        }
        return $isLeave;
    }

    /** Checks if the array has a key '0' and if not, creates a new array with key '0' and the input array as the value.
     * @param array $array array whose keys are checked
     * @return array array with '0' as the first key
     */
    protected function addZeroIndex(array $array): array
    {
        return array_key_exists('0',$array) ? $array : [0 => $array];
    }

    /** Creates a string with the route IDs that can be passed to the setDummySubmit() method in base_controller.
     * @param array<string, mixed> $routeIDs route IDs. Each value will be decreased by 1
     * @return string string with route IDs
     */
    protected function createRouteIDs(array $routeIDs): string
    {
        return '{&quot;studyID&quot;:&quot;'.($routeIDs[self::studyNode]).'&quot;,&quot;groupID&quot;:&quot;'.($routeIDs[self::groupNode]).'&quot;,&quot;measureID&quot;:&quot;'.($routeIDs[self::measureTimePointNode]).'&quot;}';
    }

    // methods
    /** Adds a page to the array indicating that inputs were made on that page.
     * @param string $translationPrefix prefix for the string that is added
     * @param string $inputPage node name of the page for which a string is added
     * @param array<string, mixed> $pages array with keys 'pageNames' and 'pageInputs'
     * @param array $parameters parameters for the translation
     */
    protected function addInputPage(string $translationPrefix, string $inputPage, array &$pages, array $parameters = []): void
    {
        $count = count($pages[self::pageNames]);
        $inputsPrefix = 'multiple.inputs.';
        $quotesPrefix = $inputsPrefix.'quotes.';
        $pages[self::pageNames][$count] = $this->translateString($quotesPrefix.'start').$this->translateString($translationPrefix.$inputPage,$parameters).$this->translateString($quotesPrefix.'end');
        $pages[self::pageInputs][$count] = $this->translateString($inputsPrefix.$inputPage,$parameters);
    }

    /** Gets all tasks from all contributors and sets them as selected in the projectdetails contributor nodes.
     * @param SimpleXMLElement $appNode top node of the application file
     */
    protected function setProjectdetailsContributor(Request $request, SimpleXMLElement $appNode): void
    {
        $contributorsArray = $this->getContributors($request->getSession());
        $taskIndices = [];
        foreach (self::tasksNodes as $task) {
            $indices = [];
            foreach ($contributorsArray as $index => $contributor) {
                if (array_key_exists($task,$contributor[self::taskNode] ?: [])) {
                    $indices = array_merge($indices,[$index]);
                }
            }
            $taskIndices[$task] = implode(',',$indices);
        }
        $this->arrayToXml($taskIndices,$appNode->{self::projectdetailsNodeName}->{self::studyNode}->{self::groupNode}->{self::measureTimePointNode}->{self::contributorNode});
    }

    /** Get either the most or the least recent contributors array from the session.
     * @param Session $session session where the arrays are stored
     * @param bool $getFirst if true, the oldest contributors array is returned, i.e., the state when the page was entered, otherwise the most recent one
     * @return array most recent contributors array
     */
    protected function getContributors(Session $session, bool $getFirst = false): array
    { // added here because it is called by the function above
        $contributors = $session->get(self::contributorsSessionName);
        return $contributors[$getFirst ? 0 : count($contributors)-1];
    }

    /** Resets the document and eventually the contributors arrays in the session such that only the most recent one remains.
     * @param Session $session current session
     * @param bool $resetContributors true if the contributors arrays should also be reset, false otherwise
     */
    protected function resetDocContributors(Session $session, bool $resetContributors = false): void
    {
        foreach (array_merge([self::docName],$resetContributors ? [self::contributorsSessionName] : []) as $type) {
            $allElements = $session->get($type);
            $session->set($type,[$allElements[count($allElements)-1]]);
        }
        $session->remove(self::docNameRecent);
    }

    /** Removes the temporary files.
     * @param Session $session current session
     */
    private function removeTempFiles(Session $session): void
    {
        $sessionID = $session->getId();
        $prefix = self::tempFolder.'/';
        $suffix = $sessionID.'.pdf';
        if (self::$isCompleteForm) {
            unlink($prefix.'complete'.$suffix);
            unlink($prefix.'applicationCompleteForm'.$suffix);
            unlink($prefix.'applicationSingleDocs'.$suffix);
        }
        unlink($prefix.'application'.$suffix);
        $prefix .= 'participation';
        $customPDFs = $session->get(self::pdfParticipationCustom);
        foreach ($session->get(self::pdfParticipationArray) as $ids) {
            unlink($this->concatIDs($ids,$prefix,$suffix));
            if (self::$isCompleteForm && self::$savePDF) {
                unlink($this->concatIDs($ids,$prefix.'Marked',$suffix));
                foreach ($customPDFs[$ids[0]][$ids[1]][$ids[2]] ?? [] as $curCustomPDF) {
                    unlink($this->concatIDs($ids,$prefix,$curCustomPDF.$suffix));
                }
            }
        }

    }

    // methods involving xml

    /** Updates the xml-file.
     * @param SimpleXMLElement $xml loaded xml-file
     * @throws \DOMException
     */
    private function updateXML(Request $request, SimpleXMLElement $xml): void
    {
        $loadedVersion = explode('.',$this->getToolVersion($xml));
        $major = $loadedVersion[0];
        $minor = $loadedVersion[1];
        $patch = $loadedVersion[2];
        $isMajor1 = $major==='1';
        $isMajor2 = $major==='2';
        $isMajor3 = $major==='3';
        $isMinorSmaller3 = $minor<'3';
        $isMajorSmaller3 = $major<'3';
        $isMajorSmaller4 = $major<'4';
        $is200 = $isMajor2 && $minor==='0' && $patch==='0';
        $isSmallerCurrent = $isMajorSmaller4 || $minor<'8' || $patch<'3';
        $isSmaller221 = $isMajor1 || $isMajor2 && $minor<='2' && $patch<'1';
        $isSmaller240 = $isMajor1 || $isMajor2 && $minor<'4';
        $isSmaller250 = $isMajor1 || $isMajor2 && $minor<'5';
        $isSmaller260 = $isMajor1 || $isMajor2 && $minor<'6';
        $isSmaller270 = $isMajor1 || $isMajor2 && $minor<'7';
        $isSmaller281 = $isMajor1 || $isMajor2 && $minor<'8'; // only productive minor version 8 is 2.8.1
        $isSmaller290 = $isMajor1 || $isMajor2 && $minor<'9';
        $isSmaller2100 = $isMajor1 || $isMajor2 && $minor<'10';
        $isSmaller320 = $isMajorSmaller3 || $isMajor3 && $minor<'2';
        $isSmaller330 = $isMajorSmaller3 || $isMajor3 && $minor<'3';
        $isSmaller340 = $isMajorSmaller3 || $isMajor3 && $minor<'4';
        $isSmaller430 = $isMajorSmaller4 || $minor<'3';
        $isSmaller440 = $isMajorSmaller4 || $minor<'4';
        $isSmaller450 = $isMajorSmaller4 || $minor<'5';
        $isSmaller460 = $isMajorSmaller4 || $minor<'6';
        $isSmaller470 = $isMajorSmaller4 || $minor<'7';
        $isSmaller480 = $isMajorSmaller4 || $minor<'8';
        $isSmaller482 = $isSmaller480 || $major==='4' && $minor==='8' && $patch<'2';
        $coreDataNode = $xml->{self::appDataNodeName}->{self::coreDataNode};
        $isConflict = false;
        $conflictDescription = '';
        $committeeType = (string) $xml->{self::committee};
        $qualificationOrApplicantNode = $coreDataNode->{$this->checkElement(self::qualification,$coreDataNode) ? self::qualification : self::applicant};
        $appTypeNode = $coreDataNode->{self::applicationType};
        $appType = (string) $appTypeNode->{self::chosen};
        if ($isMajor1) { // updates for versions before 2.0.0
            $this->setToolVersion($xml); // update attribute
            $conflictNode = $coreDataNode->{self::conflictNode};
            $isConflict = (string) $conflictNode->{self::chosen}==='0';
            if ($isConflict) { // remove participant description because it is moved to texts
                $conflictDescription = (string) $conflictNode->{'participantDescription'};
                $this->removeElement('participantDescription', $conflictNode);
            }
            if ($appType===self::appNew && in_array($committeeType, [self::committeeTUC, 'testCommittee'],true)) { // TUC or test committee -> remove old application type
                $this->removeElement(self::descriptionNode, $appTypeNode); // remove node containing the application type
            }
            $this->insertElementBefore(self::applicationProcessNode, $qualificationOrApplicantNode, [self::chosen]);
        }
        if ($isSmallerCurrent) {
            $projectStartNode = $coreDataNode->{self::projectStart};
            if ($isMajor1 || $isMajor2 && $minor<'4') { // updates for versions before 2.4.0
                $fundingArray = $this->xmlToArray($coreDataNode->{self::funding});
                $anyRequested = false;
                foreach (self::fundingResearchExternal as $curFunding) {
                    $anyRequested = $anyRequested || ($fundingArray[$curFunding][self::fundingStateNode] ?? '')===self::fundingRequested;
                }
                if ($anyRequested) { // add requested confirm question
                    $this->insertElementBefore(self::requestedConfirm,$qualificationOrApplicantNode);
                }
                $isBegun = $this->checkElement(self::descriptionNode,$projectStartNode);
                if ($isBegun) { // data collection has already begun -> project start has to be entered, too, and justification for TUD is necessary
                    $projectStartNode->{self::chosen} = '';
                    if ($committeeType===self::committeeTUD) {
                        $projectStartNode->addChild(self::projectStartRetrospective);
                    }
                }
            }
            // updates for versions before 3.2.0
            $contributorsNode = $xml->{self::contributorsNodeName};
            if ($isSmaller320) {
                $this->addDepartment($coreDataNode->{self::applicant});
                $this->removeElement('supervisor',$coreDataNode); // remove supervisor
                foreach ($contributorsNode->{self::contributorNode} as $index => $contributor) {
                    $this->addDepartment($contributor->{self::infosNode});
                    if (in_array($index,['0',self::contributorNode])) { // if only one contributor, $index equals 'contributor'
                        $this->removeElement('application',$contributor->{self::taskNode}); // remove task 'application'
                    }
                }
            }
            $reviewProcess = $this->getCurrentReviewProcess($xml);
            $hasSupervisor = in_array($committeeType,self::committeeSupervisor,true);
            $contributorsArray = $this->addZeroIndex($this->xmlToArray($contributorsNode)[self::contributorNode]);
            $isShortNoDocs = $reviewProcess===self::reviewShortNoDocs;
            $supervisorTasks = $contributorsArray[1][self::taskNode] ?? '';
            $isMultiple = $this->getMultiStudyGroupMeasure($xml);
            $addSupervisor = (!$isMultiple || $isShortNoDocs) && $supervisorTasks!=='' && array_key_exists(self::taskSupervision,$supervisorTasks);
            $request->getSession()->set(self::contributorsSessionName,[0 => $contributorsArray]);
            $projectdetailsNode = $xml->{self::projectdetailsNodeName};
            $allStudyNodes = $projectdetailsNode->{self::studyNode};
            // updates for versions before 3.3.0
            if ($isSmaller330) {
                if ($isMultiple) { // multiple combinations -> description of project structure is needed
                    $this->insertElementBefore('structureDescription',$allStudyNodes[0]);
                }
                if ($appType==='extended') { // application type is extended -> add question whether amendment is for original proposal
                    $this->insertElementBefore(self::appTypeExtended,$appTypeNode->{self::descriptionNode});
                }
                if ($this->checkElement(self::descriptionNode,$projectStartNode) && in_array($committeeType,self::begunConfirmCommittees,true)) { // research project has already started -> add confirm node and set it checked to keep the description
                    $this->insertElementBefore(self::projectStartBegunConfirm,$projectStartNode->{self::descriptionNode});
                    $projectStartNode->{self::projectStartBegunConfirm} = '1';
                }
            }
            // updates for versions before 4.4.0
            $hasGuidelines = $this->checkElement(self::guidelinesNode,$coreDataNode);
            if ($isSmaller440 && in_array($committeeType,self::committeeSupport, true) && !$this->checkElement(self::supportNode,$coreDataNode)) { // support question may have been removed accidentally in 4.3.0
                if ($hasGuidelines) {
                    $this->insertElementBefore(self::supportNode,$coreDataNode->{self::guidelinesNode});
                } else {
                    $coreDataNode->addChild(self::supportNode);
                }
            }
            // updates for versions before 4.5.0
            if ($isSmaller450 && !$this->checkElement(self::guidelinesNode,$coreDataNode) && in_array($committeeType,self::committeeGuidelines, true)) { // TODO: remove
                $coreDataNode->addChild(self::guidelinesNode);
            }
            // updates for versions before 4.6.0
            if ($isSmaller460) {
                if ($hasGuidelines) {
                    $this->insertElementBefore(self::permissionNode,$coreDataNode->{self::guidelinesNode},[self::chosen]);
                } else {
                    $coreDataNode->addChild(self::permissionNode)->addChild(self::chosen);
                }
                if ($committeeType===self::committeeBICC) { // add settle
                    $coreDataNode->addChild(self::settleNode)->addChild('types');
                }
            }
            foreach ($allStudyNodes as $studyNode) {
                foreach ($studyNode->{self::groupNode} as $groupNode) {
                    foreach ($groupNode->{self::measureTimePointNode} as $measureTimePointNode) {
                        $groupsNode = $measureTimePointNode->{self::groupsNode};
                        $informationNode = $measureTimePointNode->{self::informationNode};
                        $consentNode = $measureTimePointNode->{self::consentNode};
                        $measuresNode = $measureTimePointNode->{self::measuresNode};
                        $burdensRisksNode = $measureTimePointNode->{self::burdensRisksNode};
                        $burdensNode = $burdensRisksNode->{self::burdensNode};
                        $compensationNode = $measureTimePointNode->{self::compensationNode}[0];
                        $textsNode = $measureTimePointNode->{self::textsNode};
                        $privacyNode = $measureTimePointNode->{self::privacyNode};
                        if ($isMajor1) {
                            // updates for versions before 2.0.0
                            // groups (update of nodes)
                            $groupsNodeDom = dom_import_simplexml($groupsNode);
                            $criteriaNode = $groupsNode->{self::criteriaNode};
                            $criteriaNodeDom = dom_import_simplexml($criteriaNode);
                            foreach ([self::criteriaIncludeNode, self::criteriaExcludeNode] as $type) {
                                $groupsNodeDom->insertBefore(dom_import_simplexml($criteriaNode->{$type}), $criteriaNodeDom);
                            }
                            $this->removeElement(self::criteriaNode, $groupsNode);
                            $recruitmentNode = $groupsNode->{self::recruitment};
                            $recruitmentArray = $this->xmlToArray($recruitmentNode);
                            $this->removeAllChildNodes($recruitmentNode);
                            $tempArray = $recruitmentArray['recruitmentTypes'];
                            if ($tempArray!=='') {
                                foreach ($tempArray as $selection => $description) {
                                    $recruitmentNode->addChild($selection, $description);
                                }
                                $groupsNode->addChild(self::recruitmentFurther, $recruitmentArray[self::descriptionNode]);
                            }
                            // information(II) (update of nodes)
                            foreach ([self::informationNode, self::informationIINode] as $page) {
                                $curInformationNode = $measureTimePointNode->{$page};
                                $informationArray = $this->xmlToArray($curInformationNode);
                                if ($informationArray!==[]) {
                                    $this->removeAllChildNodes($curInformationNode);
                                    $pre = $informationArray[self::chosen];
                                    $curInformationNode->addChild(self::pre, $pre);
                                    $description = $informationArray[self::descriptionNode] ?? '';
                                    $additional = $informationArray['additional'] ?? [];
                                    $additionalChosen = $additional[self::chosen] ?? '';
                                    $additionalDescription = $additional[self::descriptionNode] ?? '';
                                    $isPrePost = false; // gets true if either pre or post information
                                    $informationType = ''; // type of pre/post information
                                    if ($pre==='0') { // pre information
                                        $isPrePost = true;
                                        $informationType = $description;
                                        $curInformationNode->addChild(self::preType, $description);
                                        $curInformationNode->addChild(self::preContent, $additionalChosen);
                                        if (in_array($additionalChosen, self::preContentIncomplete)) { // partial or deceit
                                            $preCompleteNode = $curInformationNode->addChild(self::preComplete); // pre complete
                                            $complete = $additional[self::complete] ?? '';
                                            $preCompleteNode->addChild(self::chosen, $complete);
                                            if ($complete==='0') {
                                                $preCompleteNode->addChild(self::preCompleteType, $additional[self::preCompleteType]); // type of pre complete
                                            }
                                            $preCompleteNode->addChild(self::descriptionNode, $additionalDescription);
                                        }
                                    } elseif ($pre==='1') {
                                        $isPrePost = true;
                                        $curInformationNode->addChild(self::preText, $description);
                                        $postNode = $this->addChosenNode($curInformationNode,self::post);
                                        $postNode->{self::chosen} = $additionalChosen; // post information
                                        if ($additionalChosen!=='') {
                                            $postNode->addChild(self::descriptionNode, $additionalDescription); // type of post information or description
                                            if ($additional==='0') {
                                                $informationType = $additionalDescription;
                                            }
                                        }
                                    }
                                    if (array_key_exists(self::attendanceNode, $informationArray)) {
                                        $curInformationNode->addChild(self::attendanceNode, $informationArray[self::attendanceNode]);
                                    }
                                    if (array_key_exists(self::documentTranslationNode, $informationArray) && $informationType!==self::informationOral && $isPrePost) { // add only if information is not oral
                                        $tempArray = $informationArray[self::documentTranslationNode];
                                        $documentTranslationNode = $this->addChosenNode($curInformationNode, self::documentTranslationNode);
                                        $documentTranslationNode->{self::chosen} = $tempArray[self::chosen];
                                        if (array_key_exists(self::descriptionNode, $tempArray)) {
                                            $documentTranslationNode->addChild(self::descriptionNode, $tempArray[self::descriptionNode]);
                                        }
                                        if (array_key_exists(self::documentTranslationPDF, $tempArray)) { // pdf should be added
                                            $curInformationNode->addChild(self::documentTranslationPDF);
                                        }
                                    }
                                }
                            }
                            // consent (update of nodes)
                            $terminateConsNode = $consentNode->{self::terminateConsNode}; // terminate cons
                            if ($this->checkElement(self::terminateConsParticipationNode, $terminateConsNode)) {
                                $this->insertElementBefore(self::terminateConsParticipationNode, $consentNode->{self::terminateParticipantsNode});
                                $consentNode->{self::terminateConsParticipationNode} = (string) $terminateConsNode->{self::terminateConsParticipationNode};
                                $this->removeElement(self::terminateConsParticipationNode, $terminateConsNode);
                            }
                            // measures (update of nodes)
                            foreach ([self::measuresNode, self::interventionsNode] as $type) {
                                $curNode = $measuresNode->{$type};
                                $followingNode = $measuresNode->{$type===self::measuresNode ? self::interventionsNode : self::otherSourcesNode};
                                $tempVal = $type.'PDF';
                                foreach ([self::descriptionNode => $type.self::descriptionCap, $tempVal => $tempVal] as $node => $newNode) {
                                    if ($this->checkElement($node, $curNode)) {
                                        $this->insertElementBefore($newNode, $followingNode); // move node behind 'type' node
                                        $measuresNode->{$newNode} = (string) $curNode->{$node};
                                    }
                                }
                                $typeArray = $this->xmlToArray($curNode->{$type.'Type'}[0]);
                                $this->removeAllChildNodes($curNode);
                                foreach (array_keys($typeArray) as $selection) { // set 'typeType' children as children of 'type'
                                    $curNode->addChild($selection);
                                }

                            }
                            // burdensRisks (update of nodes) -> version 2.0.0 added 'burdensNoDescription' if 'no burdens' was selected. Version 4.0.0 removed the node, therefore there is no need to add it here
                            if ($burdensNode->{self::burdensTypesNode}->{'noBurdens'}->getName()!=='') { // 'no burdens' is selected
                                $this->removeElement(self::descriptionNode, $burdensNode);
                            }
                            // compensation (update of nodes)
                            $compensationArray = $this->xmlToArray($compensationNode);
                            $selections = $compensationArray[self::compensationTypeNode];
                            if ($selections!=='' && !array_key_exists(self::compensationNo, $selections)) { // at least one type except 'no compensation' was selected
                                $tempArray = [self::compensationTypeNode => []];
                                foreach ($selections as $selection => $infos) {
                                    $tempArray[self::compensationTypeNode] = array_merge($tempArray[self::compensationTypeNode], [$selection => '']); // 'type' key only contains the selections
                                    $tempVal = $selection.self::descriptionCap;
                                    $tempArray[$tempVal] = $infos; // separate array for further information about selection
                                    if ($selection===self::compensationMoney) {
                                        $tempArray[self::moneyFurther] = $infos[self::moneyFurther];
                                    }
                                    unset($tempArray[$tempVal][self::awardingNode]);
                                    $tempArray[$selection.self::awardingNode] = $infos[self::awardingNode]; // separate array for awarding of selection
                                }
                                $tempArray[self::terminateNode] = $compensationArray[self::terminateNode];
                                $compensationVoluntary = $compensationArray[self::compensationVoluntaryNode] ?? ''; // may not exist depending on the loaded version
                                $tempArray[self::compensationVoluntaryNode] = array_merge([self::chosen => $compensationVoluntary], $compensationVoluntary==='0' ? [self::descriptionNode => ''] : []);
                                $tempArray[self::compensationTextNode] = $compensationArray[self::compensationTextNode];
                                $this->arrayToXml($tempArray, $compensationNode);
                            }
                            // data privacy (update of nodes)
                            $this->removeElement(self::dataReuseNode, $privacyNode); // was mistakenly created in addMeasurement
                            if ($this->checkElement(self::dataOnlineNode,$privacyNode)) {
                                $dataOnlineNode = $privacyNode->{self::dataOnlineNode};
                                $tempVal = (string) $dataOnlineNode;
                                $hasProcessing = $this->checkElement(self::dataOnlineProcessingNode,$privacyNode);
                                $description = $hasProcessing ? ((string) $privacyNode->{self::dataOnlineProcessingNode}) : '';
                                $this->removeAllChildNodes($dataOnlineNode);
                                $dataOnlineNode->addChild(self::chosen,$tempVal);
                                if ($hasProcessing) {
                                    $dataOnlineNode->addChild(self::descriptionNode,$description);
                                }
                            }
                            // in version 1.2.1, compensationVoluntary was added. As the structure of the compensation nodes has changed in version 2.0.0, the compensationVoluntary node was already added there and therefore does not need to be added here (i.e., no need for a check of $minor<'2')
                            if ($isMinorSmaller3) { // updates for versions before 1.3.0
                                // information -> must be updated after updating the nodes
                                $pre = (string) $informationNode->{self::pre};
                                $isPre = $pre==='0';
                                if ($isPre || $pre==='1' && ((string) $informationNode->{self::post})==='0') { // either pre or post information -> add question for document translation
                                    $this->addChosenNode($informationNode, self::documentTranslationNode);
                                }
                                // consent
                                if (!$isPre) { // no pre information -> remove description for participants
                                    $this->removeElement(self::terminateConsParticipationNode, $consentNode);
                                }
                            }
                            // groups
                            $groupsArray = $this->xmlToArray($groupsNode);
                            $examined = $groupsArray[self::examinedPeopleNode];
                            $minAge = $groupsArray[self::minAge];
                            if (($minAge==='' || intval($minAge)>17) && ($examined==='' || count($examined)===1 && array_key_exists(self::healthyExaminedNode, $examined))) { // remove people description node
                                $this->removeElement(self::peopleDescription, $groupsNode);
                            }
                            // measures
                            $hasTexts = count($textsNode->children())>0;
                            // move procedure node from texts to measures
                            $this->insertElementBefore(self::procedureNode, $measuresNode->{self::measuresNode});
                            if ($hasTexts) {
                                $measuresNode->{self::procedureNode} = (string) $textsNode->{self::procedureNode};
                            }
                            $this->removeElement(self::procedureNode, $textsNode);
                            // total duration at most 30 minutes -> remove terminate description
                            $terminateNode = $compensationNode->{self::terminateNode};
                            if ($terminateNode->getName()!=='' && $this->xmlToArray($terminateNode)[self::chosen]===self::terminateNothing && !$this->getDuration($this->xmlToArray($measuresNode->{self::durationNode}))) {
                                $this->removeElement(self::descriptionNode, $terminateNode);
                            }
                            // texts
                            if ($hasTexts && $isConflict) { // add conflict description
                                $textsNode->addChild(self::conflictTextNode, $conflictDescription);
                            }
                            $this->updateNodesByReviewProcess($request, $measureTimePointNode, self::reviewFullDocs); // set full docs to avoid removing a lot of inputs
                        } elseif ($is200) { // updates for version 2.0.0
                            $hasPost = $this->checkElement(self::post,$informationNode);
                            $postNode = $hasPost ? $informationNode->{self::post} : null;
                            // remove document translation if information is oral
                            if ($this->checkElement(self::documentTranslationNode,$informationNode) && ($this->checkElement(self::preType,$informationNode) && ((string) $informationNode->{self::preType})===self::informationOral || $hasPost && ((string) $postNode->{self::chosen})==='0' && ((string) $postNode->{self::descriptionNode})===self::informationOral)) {
                                $this->removeElement(self::documentTranslationNode, $informationNode);
                            }
                            // add question for presence of contributors for shortNoDocs
                            if ($isShortNoDocs) {
                                $this->insertElementBefore(self::presenceNode,$measuresNode->{self::durationNode});
                            }
                        } // is200
                        // updates for versions before 2.2.1
                        $hasCreate = $this->checkElement(self::createNode,$privacyNode);
                        $createNode = $hasCreate ? $privacyNode->{self::createNode} : null;
                        $create = $hasCreate ? (string) ($createNode->{self::chosen}) : '';
                        $isSeparate = $create===self::createSeparate;
                        $reviewQuestionsPrivacy = self::reviewQuestions[self::privacyNode];
                        if ($isSmaller221 && $hasCreate && $isSeparate) { // verification is separate node and not asked for all review types
                            if ($isMajor1 || in_array($reviewProcess,$reviewQuestionsPrivacy[self::createVerificationNode],true)) { // if major is 1, review process is short(No)Docs at this point
                                $verification = (string) $createNode->{self::descriptionNode};
                                if ($this->checkElement(self::createVerificationNode,$privacyNode)) { // loaded version was before 2.0.0 -> node was already added
                                    $privacyNode->{self::createVerificationNode} = $verification;
                                }
                                else {
                                    $privacyNode->addChild(self::createVerificationNode,$verification);
                                }
                            }
                            $this->removeElement(self::descriptionNode,$createNode);
                        }
                        // updates for versions before 2.4.0
                        $durationNode = $measuresNode->{self::durationNode};
                        if ($isSmaller240) {
                            if (in_array($reviewProcess, [self::reviewShortRequested, self::reviewShortBegun],true)) { // remove criteria, location, and details for compensation to have the same information on the intermediate page for short review processes with and without review of participant documents
                                $this->removeElement(self::criteriaIncludeNode, $groupsNode);
                                $this->removeElement(self::criteriaExcludeNode, $groupsNode);
                                $this->removeElement(self::terminateParticipantsNode, $consentNode); // does only exist for shortBegun
                                $this->removeElement(self::locationNode, $measuresNode);
                                $compensationArray = $this->xmlToArray($compensationNode);
                                $validKeys = [self::compensationTypeNode, self::terminateNode, self::compensationVoluntaryNode];
                                foreach (array_keys($compensationArray) as $key) {
                                    if (!in_array($key, $validKeys,true)) {
                                        unset($compensationArray[$key]);
                                    }
                                }
                                $this->arrayToXml($compensationArray, $compensationNode);
                            }
                            if (in_array($reviewProcess, [self::reviewShortRequested, self::reviewFullRequested],true)) { // review process is now "requested" if any funding is requested and "requested" is now favored over "begun"
                                $this->updateNodesByReviewProcess($request, $measureTimePointNode, $reviewProcess);
                            }
                            // duration: added days and hours to measure time
                            $measureTimeMinutes = (string) $durationNode->{'measureTime'};
                            $breaks = (string) $durationNode->{'breaks'};
                            $this->removeAllChildNodes($durationNode);
                            $this->addChildNodes($durationNode, self::durationTypes);
                            $durationNode->{self::durationMeasureTimeMinutes} = $measureTimeMinutes;
                            $durationNode->{self::durationBreaks} = $breaks;
                        }
                        // updates for versions before 2.5.0
                        if ($isSmaller250 && $this->checkElement(self::burdensRisksCompensationNode,$burdensNode)) { // any burden except 'no burden' is selected -> add burdens everyday node
                            $this->insertElementBefore(self::burdensEveryday,$burdensNode->{self::burdensRisksCompensationNode});
                            $burdensNode->{self::burdensEveryday} = '0'; // as the everyday part was part of the burdens questions before, set the answer to 'yes'
                        }
                        // updates for versions before 2.6.0
                        if ($isSmaller260) {
                            $this->insertElementBefore(self::nameNode,$groupsNode); // measure time points may also be named
                            // presence may have a description -> add chosen node
                            $presence = (string) $measuresNode->{self::presenceNode};
                            $this->removeElement(self::presenceNode,$measuresNode);
                            $this->insertElementBefore(self::presenceNode,$durationNode,[self::chosen]);
                            $measuresNode->{self::presenceNode}->{self::chosen} = $presence==='0' ? 'yes' : ($presence==='1' ? self::presenceNo : '');
                            $days = $this->getIntFromString((string) $durationNode->{self::durationMeasureTimeDays});
                            if ($days>0) { // if days>0, description instead of hours, minutes, and breaks must be entered
                                $this->removeAllChildNodes($durationNode);
                                $durationNode->addChild(self::durationMeasureTimeDays,$days);
                                $durationNode->addChild(self::descriptionNode);
                            }
                            $privacyArray = $this->xmlToArray($privacyNode);
                            if ($hasCreate) {
                                if ((in_array($privacyArray[self::responsibilityNode] ?? '',self::responsibilityNotOwn) || ($privacyArray[self::transferOutsideNode] ?? '')==='yes' || ($privacyArray[self::markingNode][self::chosen] ?? '')===self::markingOther) && in_array($reviewProcess,$reviewQuestionsPrivacy[self::addOwnNode],true)) { // privacy statement can not be created by the tool -> add question whether PDF should be added
                                    $privacyNode->addChild(self::addOwnNode);
                                }
                                if ($isSeparate && in_array($reviewProcess,$reviewQuestionsPrivacy[self::createVerificationNode],true) && !$this->checkElement(self::createVerificationNode,$privacyNode)) { // verification is now also asked for shortDocs
                                    $privacyNode->addChild(self::createVerificationNode);
                                }
                            }
                        }
                        // updates for versions before 2.7.0
                        if ($isSmaller270 && ($this->checkElement(self::preComplete, $informationNode) && (string) $informationNode->{self::preComplete}->{self::chosen}==='0')) { // add pre abort node
                            $this->addChosenNode($informationNode->{self::preComplete},self::preAbort);
                        }
                        // updates for versions before 2.8.1
                        $consent = (string) $consentNode->{self::consent}->{self::chosen};
                        if ($isSmaller281) {
                            $introNode = $textsNode->{self::introNode};
                            if ($consent===self::voluntaryConsentNo && ((string) $introNode->{self::introTemplate})==='1') { // no consent and template for intro should be used -> add description node
                                $introNode->addChild(self::descriptionNode);
                            }
                        }
                        // updates for versions before 2.9.0
                        $pre = (string) $informationNode->{self::pre};
                        $isPre = $pre==='0';
                        if ($isSmaller290 && (in_array($reviewProcess,self::reviewQuestions[self::informationNode][self::documentTranslationNode],true) && ($isPre || $pre==='1' && (string) $informationNode->{self::post}->{self::chosen}==='0') && !$this->checkElement(self::documentTranslationNode,$informationNode))) { // add document translation again if information is oral
                            $this->addChosenNode($informationNode,self::documentTranslationNode);
                        }
                        // updates for versions before 2.10.0
                        if ($isSmaller2100) {
                            $applicationProcessNode = $coreDataNode->{self::applicationProcessNode};
                            if ($this->checkElement(self::shortDocsNode,$applicationProcessNode)) { // review process short without review of participant documents -> update value for choice of short docs
                                $tempVal = (string) $applicationProcessNode->{self::shortDocsNode};
                                $applicationProcessNode->{self::shortDocsNode} = $tempVal!=='' ? ($tempVal==='0' ? self::shortDocsYes : 'no') : '';
                            }
                            $this->insertElementBefore(self::dataSourceNode,$groupsNode); // add new page data source
                            $dataSourceNode = $measureTimePointNode->{self::dataSourceNode};
                            $this->addChosenNode($dataSourceNode,self::originNode);
                            $dataSourceNode->{self::originNode}->{self::chosen} = self::originNew; // select 'new' to keep existing inputs
                        }
                        if (((string) $measureTimePointNode->{self::dataSourceNode}->{self::originNode}->{self::chosen})===self::originNew) { // update only if new data are collected
                            // updates for versions before 3.0.0
                            if ($isMajorSmaller3) {
                                $voluntaryNode = $consentNode->{self::voluntaryNode};
                                if ($this->checkElement('voluntaryYesDescription', $voluntaryNode)) { // replace voluntaryYesDescription by voluntaryEnsure
                                    $voluntaryYesNode = $voluntaryNode->{'voluntaryYesDescription'};
                                    $this->insertElementBefore(self::voluntaryEnsureNode, $voluntaryYesNode);
                                    $tempVal = htmlspecialchars((string)$voluntaryYesNode);
                                    if ($tempVal!=='') {
                                        $voluntaryNode->{self::voluntaryEnsureNode}->addChild(self::voluntaryEnsureOther, $tempVal); // add description as 'other' answer
                                    }
                                    $this->removeElement('voluntaryYesDescription', $voluntaryNode);
                                }
                                if ($this->checkElement(self::compensationVoluntaryNode, $compensationNode)) { // replace yes/no question by multiple choice
                                    $compensationVoluntaryNode = $compensationNode->{self::compensationVoluntaryNode};
                                    $chosen = (string)$compensationVoluntaryNode->{self::chosen};
                                    $isVoluntary = $chosen==='0';
                                    $description = $isVoluntary ? htmlspecialchars((string)$compensationVoluntaryNode->{self::descriptionNode}) : '';
                                    $this->removeAllChildNodes($compensationVoluntaryNode);
                                    if ($chosen!=='') {
                                        $compensationVoluntaryNode->addChild($isVoluntary ? self::compensationVoluntaryOther : self::compensationVoluntaryNo, $description); // 'no' stays 'no', 'yes' changes to 'yes, other'
                                    }
                                }
                                if ($consent===self::consentOther && in_array($reviewProcess, self::reviewDocs, true) && $isPre) { // consent is created also for 'other' consent -> add legal nodes
                                    $this->addLegalNodes($measureTimePointNode->{self::legalNode}, $this->xmlToArray($measureTimePointNode));
                                }
                            }
                            // updates for versions before 3.2.0
                            $contributorNode = $measureTimePointNode->{self::contributorNode};
                            if ($isSmaller320) {
                                if ($hasSupervisor && $this->checkElement(self::taskLeader, $contributorNode)) { // add 'supervision' node
                                    if (!$this->checkElement(self::taskSupervision,$contributorNode)) { // if version 1 is loaded, node was already added
                                        $this->insertElementBefore(self::taskSupervision, $contributorNode->{'other'});
                                    }
                                    if ($addSupervisor) {
                                        $contributorNode->{self::taskSupervision} = '1';
                                    }
                                }
                            }
                            // updates for versions before 3.4.0
                            if ($isSmaller340) {
                                foreach ([self::measuresNode, self::interventionsNode] as $type) {
                                    $this->updateMultiSelection($measuresNode->{$type}, self::measuresInterventionsTypes[$type], $type.'Other'); // remove nodes with no equivalent
                                }
                                $measures = $measuresNode->{self::measuresNode};
                                $tempArray = [];
                                foreach ([self::measuresObservation => [self::measuresObservation], self::measuresQuestionnaire => [self::surveyConductNode, self::screeningNode]] as $measure => $further) {
                                    if ($this->checkElement($measure, $measures)) {
                                        $tempArray = array_merge($tempArray, $further);
                                    }
                                }
                                if ($tempArray!==[]) { // add 'measuresFurther' node
                                    $this->insertElementBefore(self::measuresFurtherNode, $measuresNode->{$this->checkElement(self::measuresDescription, $measuresNode) ? self::measuresDescription : self::interventionsNode}, $tempArray);
                                }
                                $this->updateMultiSelectionOrder($measuresNode->{self::interventionsNode}, ['tasks' => ['physical'], 'intervention' => ['stimulation', 'psychological', 'therapy'], 'invasive' => ['medical']]); // move interventions in sub-categories
                                $terminateCriteriaNode = $consentNode->{self::terminateCriteriaNode} ?? '';
                                if ($terminateCriteriaNode!=='' && count($terminateCriteriaNode->children())===0) { // replace text field by multi-selection
                                    $terminateCriteria = htmlspecialchars((string)$terminateCriteriaNode);
                                    $consentNode->{self::terminateCriteriaNode} = '';
                                    if ($terminateCriteria!=='') { // set entered text as 'other'
                                        $terminateCriteriaNode->addChild(self::terminateCriteriaOther, $terminateCriteria);
                                    }
                                }
                            }
                            $risksNode = $burdensRisksNode->{self::risksNode};
                            // updates for versions before 4.0.0
                            if ($isMajorSmaller4) {
                                $burdensTypesNodeCloned = $this->cloneNode($burdensNode->{self::burdensTypesNode});
                                $risksTypesNodeCloned = $this->cloneNode($risksNode->{self::risksTypesNode});
                                foreach ([self::burdensNode, self::risksNode] as $type) {
                                    $curNode = $burdensRisksNode->{$type};
                                    $typeNode = $curNode->{$type.'Type'};
                                    $this->updateMultiSelection($typeNode, self::burdensRisksTypes[$type], 'other'.ucfirst($type)); // remove nodes with no equivalent
                                    $isBurdens = $type===self::burdensNode;
                                    $hasCompensation = $this->checkElement(self::burdensRisksCompensationNode, $curNode);
                                    $burdensRisksCompensationNode = $hasCompensation ? $curNode->{self::burdensRisksCompensationNode} : null;
                                    $compensationDescription = $hasCompensation ? trim(htmlspecialchars((string)$burdensRisksCompensationNode->{self::descriptionNode})) : '';
                                    if ($isBurdens) {
                                        if ($hasCompensation) {
                                            $curNode->{self::descriptionNode} = trim($curNode->{self::descriptionNode}."\n".$compensationDescription); // move compensation description to burdens description
                                        }
                                        $this->removeElement('burdensNoDescription', $burdensRisksNode); // remove description if 'no burdens' was selected
                                        $this->updateMultiSelectionOther($typeNode, $burdensTypesNodeCloned, ['sensitive' => 'burdensSensitive']);
                                    } else {
                                        $this->updateMultiSelectionOrder($risksNode->{self::risksTypesNode}, ['risksCognitive' => ['risksMental'], 'risksPhysical' => ['risksIntegrity']]); // move risks to sub-category
                                        $findingNodeOld = $burdensRisksNode->{self::findingNode};
                                        if (((string)$findingNodeOld->{self::chosen})==='0') { // update finding
                                            if ($this->checkElement('noRisks', $typeNode)) { // remove 'no risks' and add description node
                                                $this->removeElement('noRisks', $typeNode);
                                                $curNode->addChild(self::descriptionNode);
                                            }
                                            $this->addChildNodes($typeNode->addChild(self::risksFinding), [self::risksIncidental]); // finding are now sub-options of risks
                                            $findingNode = $risksNode->addChild(self::findingNode); // keep description and informing in separate node
                                            $findingNode->addChild(self::descriptionNode, htmlspecialchars((string)$findingNodeOld->{self::descriptionNode}));
                                            $informingNode = $this->addChosenNode($findingNode, self::informingNode);
                                            $tempVal = (string)$findingNodeOld->{self::informingNode};
                                            $informingNode->{self::chosen} = $tempVal;
                                            $hasFindingText = $this->checkElement(self::findingTextNode, $textsNode);
                                            $findingTextNode = $textsNode->{self::findingTextNode};
                                            if ($tempVal!=='') {
                                                $hasTemplate = $hasFindingText && !$this->checkElement(self::descriptionNode, $findingTextNode); // if template is chosen, no description node exists
                                                $informingNode->addChild(self::informingTemplate, $hasTemplate ? '1' : '');
                                                $informingNode->addChild(self::descriptionNode, $hasTemplate || $hasFindingText ? '' : htmlspecialchars((string)$findingTextNode->{self::descriptionNode}));
                                            }
                                            $this->removeElement(self::findingTextNode, $textsNode); // remove finding node from texts
                                        }
                                        $this->updateMultiSelectionOther($typeNode, $risksTypesNodeCloned, ['risksEmotional' => 'risksEmotional', 'risksPhysical' => 'risksPhysical', 'risksSocial' => 'risksSocial']);
                                        // add risks occurrence and risks after
                                        if (count($typeNode->children())>0 && !$this->checkElement('noRisks', $typeNode)) {
                                            $this->addChildNodes($curNode, [self::risksOccurrenceNode]);
                                            $risksOccurrenceNode = $curNode->{self::risksOccurrenceNode};
                                            $typeNodeName = self::risksOccurrenceNode.'Type';
                                            $risksOccurrenceNode->addChild($typeNodeName);
                                            $risksCompensation = (string)$burdensRisksCompensationNode->{self::chosen};
                                            $risksOccurrenceTypeNode = $risksOccurrenceNode->{$typeNodeName};
                                            if ($risksCompensation==='0') { // select both 'other' occurrences and add description to first one
                                                $risksOccurrenceTypeNode->addChild('occurrenceBefore')->addChild('occurrenceBeforeOther', $compensationDescription);
                                                $risksOccurrenceTypeNode->addChild('occurrenceAfter')->addChild('occurrenceAfterOther');
                                            } elseif ($risksCompensation==='1') { // select 'no risks occurrences' and add description to risksNoMeasure 'other'
                                                $risksOccurrenceTypeNode->addChild(self::noRisksOccurrence);
                                                $risksOccurrenceNode->addChild(self::risksNoMeasureNode)->addChild(self::risksNoMeasureOther, $compensationDescription);
                                            }
                                        }
                                    }
                                    $this->removeElement(self::burdensRisksCompensationNode, $curNode); // remove compensation question
                                }
                                $this->removeElement(self::findingNode, $burdensRisksNode); // remove finding node
                                $burdensRisksContributorsNode = $burdensRisksNode->{self::burdensRisksContributorsNode};
                                $chosen = (string)$burdensRisksContributorsNode->{self::chosen};
                                $isAnswered = $chosen!=='';
                                $isContributors = $chosen==='0';
                                if (!$this->checkElement(self::burdensRisksUninvolvedNode, $burdensRisksNode)) { // if version 1 is loaded, node was already added
                                    if ($this->checkElement(self::feedbackNode, $burdensRisksNode)) {
                                        $this->insertElementBefore(self::burdensRisksUninvolvedNode, $burdensRisksNode->{self::feedbackNode});
                                    } else {
                                        $burdensRisksNode->addChild(self::burdensRisksUninvolvedNode);
                                    }
                                }
                                foreach ([self::burdensRisksContributorsNode, self::burdensRisksUninvolvedNode] as $type) {
                                    $tempVal = $type.'Type';
                                    $curNode = $burdensRisksNode->{$type};
                                    $curNode->addChild($tempVal);
                                    if ($isAnswered) {
                                        $curNode->{$tempVal}->addChild($isContributors ? $type.'Other' : 'no'.ucfirst($type));
                                        if ($type===self::burdensRisksUninvolvedNode && $isContributors) { // add description and compensation node
                                            $curNode->addChild(self::descriptionNode);
                                            $this->addChosenNode($curNode, self::burdensRisksCompensationNode);
                                        }
                                    }
                                }
                                $this->removeElement(self::chosen, $burdensRisksContributorsNode);
                                // add criteria to groups as they are also asked for short review processes
                                if (!$this->checkElement(self::criteriaIncludeNode, $groupsNode)) {
                                    $nodeAfter = $groupsNode->{$this->checkElement(self::sampleSizeNode, $groupNode) ? self::sampleSizeNode : self::recruitment};
                                    foreach ([self::criteriaIncludeNode, self::criteriaExcludeNode] as $criteria) {
                                        $this->insertElementBefore($criteria, $nodeAfter, [self::noCriteriaNode, self::criteriaNode]);
                                    }
                                    $groupsNode->{self::criteriaIncludeNode}->{self::criteriaNode}->addChild(self::criteriaIncludeNode.'0');
                                    $this->setFirstInclusion($groupsNode, $request->getLocale()); // set first inclusion criterion
                                }
                            }
                            // updates for versions before 4.3.0
                            if ($isSmaller430) {
                                // examined
                                $examinedNode = $groupsNode->{self::examinedPeopleNode};
                                $hasMental = $this->checkElement('mental', $examinedNode);
                                $this->updateMultiSelection($examinedNode, self::examinedTypes, '');
                                if ($hasMental && !$this->checkElement(self::physicalExaminedNode, $examinedNode)) { // 'mental' was selected -> select 'physical' if not already selected
                                    $examinedNode->addChild(self::physicalExaminedNode);
                                }
                                $closedNode = $groupsNode->{'closed'};
                                if ($this->checkElement(self::physicalExaminedNode, $examinedNode)) { // add sub-question for physical
                                    $this->insertElementBefore(self::diseaseNode, $closedNode);
                                }
                                $closedArray = $this->xmlToArray($closedNode);
                                if ($closedArray[self::chosen]==='0') {
                                    $closedTypesNode = $examinedNode->addChild('closed');
                                    $closedTypes = $closedArray['closedTypes'];
                                    if ($closedTypes!=='') { // closed types are now sub-options of examined people
                                        foreach ($closedTypes as $type => $description) {
                                            $closedTypesNode->addChild($type, $description);
                                        }
                                    } else { // question was answered with yes, but no type was selected -> select 'other'
                                        $closedTypesNode->addChild('closedOther');
                                    }
                                    if (!$this->checkElement(self::peopleDescription, $groupsNode)) { // add description if no other option where a description is needed was selected before
                                        $this->insertElementBefore(self::peopleDescription, $closedNode);
                                    }
                                }
                                $this->removeElement('closed', $groupsNode);
                                // recruitment
                                $recruitmentNode = $groupsNode->{self::recruitment}[0];
                                if (array_intersect_key($this->xmlToArray($recruitmentNode), ['mailing' => '', 'flyer' => '', 'media' => '', 'news' => ''])!==[]) { // options are now combined into one option
                                    $recruitmentNode->addChild('spread');
                                }
                                $this->updateMultiSelection($recruitmentNode, self::recruitmentTypes, '');
                                $this->updateMultiSelectionOrder($recruitmentNode, ['recruitmentSelf' => ['spread', 'lecture', 'recruitmentPrivate', 'database'], 'contributorsOther' => ['multiplier', 'lectureOther']]);
                                // translation documentation
                                if ($this->checkElement(self::documentTranslationNode, $informationNode)) {
                                    $documentTranslationNode = $informationNode->{self::documentTranslationNode};
                                    if ($this->checkElement(self::descriptionNode, $documentTranslationNode)) { // replace description by 'translationOther' option
                                        $descriptionNode = $documentTranslationNode->{self::descriptionNode};
                                        $description = (string)$descriptionNode;
                                        $documentTranslationNode->{self::descriptionNode} = '';
                                        $descriptionNode->addChild(self::documentTranslationOther, $description);
                                    }
                                }
                            }
                            // updates for versions before 4.5.0
                            $risksTypes = $this->xmlToArray($risksNode->{self::risksTypesNode});
                            $isOnlyFinding = count($risksTypes)===1 && array_key_exists(self::risksFinding, $risksTypes);
                            if ($isSmaller450) {
                                if ($isOnlyFinding) { // only risks incidental was selected -> remove description, risks occurrence, and eventually also risks no measure, risks trigger, and risks after
                                    foreach ([self::descriptionNode, self::risksOccurrenceNode, self::risksNoMeasureNode, self::risksTriggerNode, self::risksAfterNode] as $furtherNode) {
                                        $this->removeElement($furtherNode, $risksNode);
                                    }
                                }
                                if ($this->checkElement(self::procedureNode, $measuresNode) && $this->checkElement(self::introNode, $textsNode)) { // move procedure (back) to texts
                                    if (!$this->checkElement(self::procedureNode,$textsNode)) { // if version 1 is loaded, node was already added again
                                        $this->insertElementBefore(self::procedureNode, $textsNode->{self::proNode});
                                    }
                                    $textsNode->{self::procedureNode} = (string)$measuresNode->{self::procedureNode};
                                    $this->removeElement(self::procedureNode, $measuresNode);
                                }
                            }
                            // updates for versions before 4.6.0
                            $isFull = str_contains($reviewProcess,self::reviewProcessFull);
                            $dataReuseNode = $measureTimePointNode->{self::dataReuseNode};
                            if ($isSmaller460 && $isFull) {
                                $this->insertElementBefore(self::countryNode, $measuresNode->{self::durationNode});
                                if ($this->checkElement(self::confirmIntroNode,$dataReuseNode)) {
                                    $this->insertElementBefore(self::disseminationNode,$dataReuseNode->{self::confirmIntroNode});
                                } else {
                                    $dataReuseNode->addChild(self::disseminationNode);
                                }
                            }
                            // updates for versions before 4.7.0
                            $conNode = $textsNode->{self::conNode};
                            if ($isSmaller470) {
                                foreach ([self::informationNode,self::informationIINode] as $type) { // update pre, post, and preComplete type because a new option 'other' with a description was added
                                    $curInformationNode = $measureTimePointNode->{$type};
                                    if ($this->checkElement(self::pre,$curInformationNode)) { // information is active
                                        // pre type
                                        if ($this->checkElement(self::preType,$curInformationNode)) {
                                            $this->updateInformationType($curInformationNode,self::preType);
                                            // pre complete type
                                            if ($this->checkElement(self::preComplete,$curInformationNode)) {
                                                $preCompleteNode = $curInformationNode->{self::preComplete};
                                                if ($this->checkElement(self::preCompleteType,$preCompleteNode)) {
                                                    $this->updateInformationType($preCompleteNode,self::preCompleteType);
                                                }
                                            }
                                        }
                                        // post type
                                        if ($this->checkElement(self::post,$curInformationNode)) {
                                            $postNode = $curInformationNode->{self::post};
                                            if (((string) $postNode->{self::chosen})==='0') {
                                                $chosen = (string) $postNode->{self::descriptionNode};
                                                $this->removeElement(self::descriptionNode,$postNode);
                                                $postNode->addChild(self::postType)->addChild(self::chosen,$chosen);
                                            }
                                        }
                                    }
                                }
                                if ($this->checkElement('risksTrigger',$measureTimePointNode->{self::burdensRisksNode}->{self::risksNode})) {
                                    $this->removeConTemplate($conNode);
                                }
                                if (!$isFull) { // node was mistakenly not removed if review process was short
                                    $this->removeElement(self::disseminationNode,$dataReuseNode);
                                }
                            }
                            // updates for versions before 4.8.0
                            if ($isSmaller480) {
                                if ($isOnlyFinding && ((string) $conNode->{self::conTemplate})==='1' && $this->checkElement(self::descriptionNode,$conNode)) { // only risks incidental was selected -> (again) allow template to be used, but keep text
                                    $conNode->{self::conTemplate} = '';
                                }
                                $hasDissemination = $this->checkElement(self::disseminationNode,$dataReuseNode);
                                $disseminationNode = $hasDissemination ? $dataReuseNode->{self::disseminationNode}[0] : null;
                                $dissemination = $hasDissemination ? $this->xmlToArray($disseminationNode) : [];
                                if (count($dissemination)>1 && array_key_exists(self::disseminationThesis,$dissemination)) { // either only thesis or any of the other options can be selected
                                    unset($dissemination[self::disseminationThesis]);
                                    $this->removeElement(self::disseminationThesis,$disseminationNode);
                                }
                                if ($committeeType===self::committeePHT) { // privacy statement can not be created by the tool anymore
                                    $this->updatePrivacy($measureTimePointNode);
                                }
                            }
                            // updates for versions before 4.8.2
                            if ($isSmaller482) {
                                if (!in_array($committeeType,self::committeeSupervisor)) { // task 'supervision' may have mistakenly been added
                                    $this->removeElement(self::taskSupervision,$contributorNode);
                                }
                                if ($committeeType==='UPB') { // privacy statement can not be created by the tool anymore
                                    $this->updatePrivacy($measureTimePointNode);
                                }
                                foreach (['moneyDescription' => self::descriptionNode, 'hoursDescription' => self::hourAdditionalNode2] as $key => $value) { // inputs are now floats, therefore decimals must be delimited by a dot
                                    if ($this->checkElement($key, $compensationNode)) {
                                        $descriptionNode = $compensationNode->{$key};
                                        if ($this->checkElement($value,$descriptionNode)) {
                                            $descriptionNode->{$value} = str_replace(',','.', (string) $descriptionNode->{$value});
                                        }
                                    }
                                }
                            }
                            // updates for versions before 4.8.3
                            if ($this->getPrivacyReuse($this->xmlToArray($privacyNode))['personal']==='missing' && ((string) $dataReuseNode->{self::confirmIntroNode})==='1') { // if privacy statement should be created by the tool and any information is missing such that it is unclear whether research data are personal, data reuse mistakenly asked about anonymous data
                                foreach ([self::dataReuseNode,self::dataReuseHowNode,self::dataReuseSelfNode] as $curNode) {
                                    $this->removeElement($curNode,$dataReuseNode);
                                }
                                $dataReuseNode->{self::confirmIntroNode} = '';
                            }
                        } // if new data is collected
                    } // foreach measure time point
                } // foreach group
            } // foreach study
        } // if isSmallerCurrent
    }

    /** Adds a 'department' node to the infos about a contributor and moves the value of the 'institution' node to it.
     * @param SimpleXMLElement $infosNode node with infos.
     */
    private function addDepartment(SimpleXMLElement $infosNode): void
    {
        $this->insertElementBefore(self::department,$infosNode->{'professorship'});
        $infosNode->{self::department} = (string) $infosNode->{self::institutionInfo};
        $infosNode->{self::institutionInfo} = '';
    }

    /** Updates the type of pre or preComplete information.
     * @param SimpleXMLElement $informationNode parent node of the node to be updated
     * @param string $type name of the node to be updated
     */
    private function updateInformationType(SimpleXMLElement $informationNode, string $type): void
    {
        $typeNode = $informationNode->{$type};
        $chosen = (string) $typeNode;
        $informationNode->{$type} = '';
        $typeNode->addChild(self::chosen,$chosen);
    }

    /** If the input node has a child 'create' whose 'chosen' node is 'tool', it is removed as well as all further nodes. Additionally, the data reuse nodes (except for dissemination) are also cleared.
     * @param SimpleXMLElement $measureTimePointNode node containing all information of the current measure time point
     * @return void
     */
    private function updatePrivacy(SimpleXMLElement $measureTimePointNode): void
    {
        $privacyNode = $measureTimePointNode->{self::privacyNode};
        if ($this->checkElement(self::createNode,$privacyNode) && ((string) $privacyNode->{self::createNode}->{self::chosen})===self::createTool) {
            $processing = (string) $privacyNode->{self::processingNode};
            $this->removeAllChildNodes($privacyNode);
            $privacyNode->addChild(self::processingNode,$processing);
            $this->addChosenNode($privacyNode,self::createNode);
            $dataReuseNode = $measureTimePointNode->{self::dataReuseNode};
            $hasDissemination = $this->checkElement(self::disseminationNode,$dataReuseNode);
            $dissemination = $hasDissemination ? $this->xmlToArray($dataReuseNode->{self::disseminationNode}) : [];
            $this->removeAllChildNodes($dataReuseNode);
            if ($hasDissemination) {
                $this->arrayToXml($dissemination,$dataReuseNode->addChild(self::disseminationNode));
            }
            $dataReuseNode->addChild(self::confirmIntroNode);
        }
    }

    /** Updates a multi selection by removing all children from $typeNode that have no equivalent in $types.
     * @param SimpleXMLElement $typeNode Node where children may get removed
     * @param string[] $types names of children that are not removed
     * @param string $otherNode name of node that gets created and where all descriptions of removed elements will be added
     */
    private function updateMultiSelection(SimpleXMLElement $typeNode, array $types, string $otherNode): void
    {
        $remove = [];
        $descriptions = [];
        foreach ($typeNode->children() as $child) {
            $name = $child->getName();
            if (!in_array($name,$types)) { // remove node with no equivalent
                $remove[] = $name;
                $description = (string) $child;
                if ($description!=='') {
                    $descriptions[] = $description;
                }
            }
        }
        foreach ($remove as $nodeName) {
            $this->removeElement($nodeName,$typeNode);
        }
        if ($descriptions!==[]) { // add all descriptions from removed options as 'other' description
            $typeNode->addChild($otherNode,implode('; ',$descriptions));
        }
    }

    /** Moves nodes into sub-categories.
     * @param SimpleXMLElement $node node that gets updated
     * @param array<string, string[]> $categories new category order
     */
    private function updateMultiSelectionOrder(SimpleXMLElement $node, array $categories): void
    {
        foreach ($categories as $subCategory => $options) {
            $tempArray = [];
            foreach ($options as $option) {
                if ($this->checkElement($option,$node)) {
                    $tempArray[$option] = (string) $node->{$option};
                    $this->removeElement($option,$node);
                }
            }
            if ($tempArray!==[]) {
                $subNode = $node->addChild($subCategory);
                foreach ($tempArray as $key => $value) {
                    $subNode->addChild($key,$value);
                }
            }
        }
    }

    /** For each key in $options, if $oldNode has a child with that name, a child with the respective value is created for $newNode (if not already existing). This node is added a child with name $value.'Other'.
     * @param SimpleXMLElement $newNode node where the new nodes may be appended
     * @param SimpleXMLElement $oldNode node where existence of children is checked
     * @param array<string, string> $options keys: node names to be checked in $oldNode, values: names of children that may be added to $newNode
     */
    private function updateMultiSelectionOther(SimpleXMLElement $newNode, SimpleXMLElement $oldNode, array $options): void
    {
        foreach ($options as $key => $value) { // for options that now have sub-options, select 'other' option of this category
            if ($this->checkElement($key, $oldNode)) {
                $other = $value.'Other';
                if ($this->checkElement($value, $newNode)) {
                    $newNode->{$value}->addChild($other);
                } else {
                    $newNode->addChild($value)->addChild($other);
                }
            }
        }
    }

    /** Removes the template selection for con and eventually adds a description node.
     * @param SimpleXMLElement $conNode node containing the information about the cons
     */
    protected function removeConTemplate(SimpleXMLElement $conNode): void
    {
        $conNode->{self::conTemplate} = '';
        if (!$this->checkElement(self::descriptionNode,$conNode)) {
            $conNode->addChild(self::descriptionNode);
        }
    }

    /** Removes indices from the contributor tasks.
     * @param SimpleXMLElement $appNode root node of the application
     * @param array $indices indices to be removed
     * @param bool $removeAll if true, indices are removed from all tasks, otherwise only from task 'supervision'
     */
    protected function removeContributorIndices(SimpleXMLElement $appNode, array $indices, bool $removeAll = true): void
    {
        if ($indices!==[]) {
            foreach ($appNode->{self::projectdetailsNodeName}->{self::studyNode} as $studyNode) {
                foreach ($studyNode->{self::groupNode} as $groupNode) {
                    foreach ($groupNode->{self::measureTimePointNode} as $measureNode) {
                        $contributorNode = $measureNode->{self::contributorNode};
                        if (count($contributorNode->children())>0) {
                            foreach ($removeAll ? self::tasksNodes : [self::taskSupervision] as $task) {
                                $contributorNode->{$task} = implode(',',array_diff(explode(',',(string) $contributorNode->{$task}),$indices));
                            }
                        }
                    }
                }
            }
        }
    }

    /** Gets the array containing all contributors.
     * @param array<string, mixed> $xmlArray array containing the information about the entire application
     * @return array array containing all contributors
     */
    protected function getContributorsArray(array $xmlArray): array
    {
        return $this->addZeroIndex($xmlArray[self::contributorsNodeName][self::contributorNode]);
    }

    /** Creates a string indicating the duration or a bool indicating if the total time exceeds 30 minutes.
     * @param array<string, mixed> $durations array containing the durations
     * @param bool $returnTotal if true, the total time is returned
     * @param array $addresseeInformation array with two keys 'addressee' and 'information'. May only be provided if $returnTotal is false
     * @param bool $addSpan true if the description (if applicable) should be marked, false otherwise. May only be provided if $returnTotal is false
     * @param bool $isMultiple true if multiple measure time points exist. May only be provided if $returnTotal is false
     * @return string|bool duration string if $returnTotal ist false, otherwise: true if total time exceeds 30 minutes, false otherwise
     */
    protected function getDuration(array $durations, bool $returnTotal = true, array $addresseeInformation = [], bool $addSpan = true, bool $isMultiple = true): string|bool
    {
        $measureTime = 0;
        $measureTimeArray = []; // translated time for (net) data collection
        $measureTimesInt = []; // time for (net) data collection
        $tempPrefix = 'participation.durationContent.';
        if (array_key_exists(self::descriptionNode,$durations)) { // days>0
            $days = $durations[self::durationMeasureTimeDays];
            return $returnTotal ?: $this->translateStringPDF($tempPrefix.self::durationMeasureTimeDays,array_merge($addresseeInformation,['time' => $days])).' '.$this->addMarkInput($durations[self::descriptionNode],$addSpan);
        }
        foreach ([self::durationMeasureTimeHours,self::durationMeasureTimeMinutes] as $duration) {
            $curDur = $this->getIntFromString($durations[$duration],0);
            $measureTime += $duration===self::durationMeasureTimeHours ? $curDur*60 : $curDur;
            if ($curDur>0) {
                $measureTimesInt[$duration] = $curDur;
                $measureTimeArray[$duration] = $this->translateStringPDF($tempPrefix.$duration,['time' => $curDur]);
            }
        }
        $breaks = $this->getIntFromString($durations[self::durationBreaks],0);
        $totalArray = $measureTimeArray; // total time
        if ($returnTotal) {
            return ($breaks+$measureTime)>30;
        }
        $hoursTrans = $tempPrefix.self::durationMeasureTimeHours;
        $minutesTrans = $tempPrefix.self::durationMeasureTimeMinutes;
        $hours = $measureTimesInt[self::durationMeasureTimeHours] ?? 0;
        $hasHours = $hours>0;
        $minutesNew = ($measureTimesInt[self::durationMeasureTimeMinutes] ?? 0)+$breaks;
        if ($hasHours && $minutesNew>=60) { // only split if hours were entered
            $totalArray[self::durationMeasureTimeHours] = $this->translateStringPDF($hoursTrans,['time' => $hours+floor($minutesNew/60)]); // translate again in case hours changed from singular to plural
            $minutesNew %= 60;
        }
        if ($minutesNew>0) {
            $totalArray[self::durationMeasureTimeMinutes] = $this->translateStringPDF($minutesTrans,['time' => $minutesNew]); // translate again in case minutes changed from singular to plural or vice versa
        } else { // minutes add up to full hour
            unset($totalArray[self::durationMeasureTimeMinutes]);
        }
        $breaksArray = [];
        if ($hasHours && $breaks>=60) { // only split if hours for net time were entered
            $breaksArray[] = $this->translateStringPDF($hoursTrans,['time' => floor($breaks/60)]);
            $breaks %= 60;
        }
        if ($breaks>0) {
            $breaksArray[] = $this->translateStringPDF($minutesTrans,['time' => $breaks]);
        }
        return $this->translateStringPDF($tempPrefix.'text',array_merge($measureTimeArray,['total' => $this->replaceDummyString(array_values($totalArray)), 'measureTime' => $this->replaceDummyString(array_values($measureTimeArray)),'breaksTime' => $this->replaceDummyString($breaksArray), 'hasBreaks' => $this->getStringFromBool($breaksArray!==[]), 'multiple' => $this->getStringFromBool($isMultiple)]));
    }

    /** Translates a string using the 'pdf' domain.
     * @param string $string String to be translated. Must be a valid key in the translation file
     * @return string the translated string
     * @param array<string, string>|int[]|array<string, mixed>|array<string, float> $parameters
     */
    protected function translateStringPDF(string $string, array $parameters = []): string
    {
        return $this->translator->trans($string,$parameters,'pdf');
    }

    /** Gets the tool version from the xml-file.
     * @param SimpleXMLElement $xml root node of the xml-file
     * @return string tool version
     */
    protected function getToolVersion(SimpleXMLElement $xml): string
    {
        return (string)($xml->attributes()->{self::toolVersionAttr});
    }

    /** Checks the inputs of data privacy to determine the parameters for data reuse.
     * @param array<string, mixed> $privacyArray array containing the data privacy information
     * @return array<string, bool|string> array with following parameters: bool isAnonymized: whether personal research data are anonymized, bool isPurposeReuse: whether personal research data are kept for reuse, bool dataReuse: whether the privacy document should is/can be created by the tool ('tool') or not ('noTool'), string personal: how the data is processed
     */
    protected function getPrivacyReuse(array $privacyArray): array
    {
        $returnParams = ['personal' => 'noTool', 'isAnonymized' => false, 'isPurposeReuse' => false, self::dataReuseNode => 'noTool'];
        if (array_key_exists(self::createNode,$privacyArray)) {
            $create = $privacyArray[self::createNode][self::chosen];
            $isAnonymous = $create==='anonymous';
            $responsibility = $privacyArray[self::responsibilityNode] ?? '';
            $transferOutside = $privacyArray[self::transferOutsideNode] ?? '';
            $marking = $privacyArray[self::markingNode][self::chosen] ?? '';
            $isTool = $create===self::createTool && in_array($responsibility, ['', self::responsibilityOnlyOwn, self::privacyNotApplicable]) && in_array($transferOutside, ['', 'no', self::privacyNotApplicable]) && $marking!==self::markingOther;
            $returnParams[self::dataReuseNode] = $isTool || $isAnonymous ? 'tool' : 'noTool';
            $isPurposeReuse = false;
            if ($isTool) {
                $dataPersonal = $privacyArray[self::dataPersonalNode] ?? '';
                $anyMissing = in_array('',[$responsibility,$transferOutside,$dataPersonal]);
                if (in_array($dataPersonal, self::dataPersonal)) { // research data are/may be personal
                    if (array_key_exists(self::personalKeepNode, $privacyArray)) {
                        $personalKeep = $privacyArray[self::personalKeepNode];
                        $isPurposeReuse = $personalKeep!=='' && array_key_exists(self::personalKeepReuse, $personalKeep);
                        $returnParams['isPurposeReuse'] = $isPurposeReuse;
                    }
                    $anonymizationArray = $privacyArray[self::anonymizationNode];
                    if ($anonymizationArray!=='' && !array_key_exists(self::anonymizationNo, $anonymizationArray)) { // personal research data are anonymized (also true if not yet answered
                        $returnParams['isAnonymized'] = true;
                        $isStorageDelete = ($privacyArray[self::storageNode][self::chosen] ?? '')===self::storageDelete;
                        if ($isStorageDelete) { // original data are deleted immediately
                            $personal = 'immediately';
                        } else { // original data are kept
                            $personal = $isPurposeReuse ? 'purpose' : 'keep';
                        }
                    } else { // no anonymization of personal research data
                        $personal = $isPurposeReuse ? 'purpose' : 'personal';
                    }
                } else { // research data are anonymous
                    $isMarkingPersonal = false;
                    foreach ([self::markingNode, self::markingNode.self::markingSuffix] as $marking) {
                        $tempArray = $privacyArray[$marking] ?? [];
                        $markingChosen = $tempArray[self::chosen] ?? '';
                        $codePersonal = $tempArray[self::codePersonal] ?? '';
                        $isMarkingPersonal = $isMarkingPersonal || $markingChosen===self::markingName || in_array($codePersonal, self::markingDataResearchTypes);
                        if (array_key_exists(self::chosen,$tempArray) && $markingChosen==='' || array_key_exists(self::codePersonal,$tempArray) && $codePersonal==='') {
                            $anyMissing = true;
                        }
                    }
                    $personal = $isMarkingPersonal ? 'marking' : 'anonymous';
                }
                $returnParams['personal'] = $personal==='anonymous' && ($anyMissing || array_key_exists(self::markingFurtherNode,$privacyArray) && $privacyArray[self::markingFurtherNode]==='') ? 'missing' : $personal;
            } elseif ($isAnonymous) {
                $returnParams['personal'] = 'anonymous';
            }
        }
        return $returnParams;
    }

    /** Sets the string for the first inclusion criterion.
     * @param SimpleXMLElement $groups groups node
     * @param string $locale locale to be used
     */
    protected function setFirstInclusion(SimpleXMLElement $groups, string $locale): void
    {
        $groupsArray = $this->xmlToArray($groups);
        if (array_key_exists(self::criteriaIncludeNode,$groupsArray)) {
            $minAge = $groupsArray[self::minAge];
            $minAge = (int) ($minAge!=='' ? $minAge : -2);
            $maxAge = (int)($groupsArray[self::maxAge]); // will be 0 if empty
            $maxAge = $maxAge===0 ? -2 : $maxAge;
            $limit = $maxAge===-1 ? 'noUpperLimit' : ($minAge===$maxAge || in_array(-2,[$minAge,$maxAge]) ? 'sameLimit' : 'limits');
            $firstInclusion = $this->getFirstInclusion($this->getAddressee($groupsArray),$limit,$minAge,$maxAge,$locale);
            if ($minAge===-2) {
                $firstInclusion = substr_replace($firstInclusion,$maxAge>0 ? $maxAge : 'X' ,strpos($firstInclusion,'-2'),2);
            }
            $groups->{self::criteriaIncludeNode}->{self::criteriaNode}->{self::criteriaIncludeNode.'0'} = $firstInclusion;
        }
    }

    /** Translates the first inclusion criterion.
     * @param string $addressee addressee
     * @param string $limit age limits
     * @param string $minAge min age
     * @param string $maxAge max age
     * @param string $locale locale to be used for translation
     * @return string translated first inclusion criterion
     */
    protected function getFirstInclusion(string $addressee, string $limit, string $minAge, string $maxAge, string $locale): string
    {
        return $this->translator->trans('projectdetails.pages.groups.criteria.include.addressee',[self::addressee => $addressee, 'limits' => $limit, 'minAge' => $minAge, 'maxAge' => $maxAge],'messages',$locale);
    }

    /** Adds the legal nodes to the xml-document. Which nodes are added depends on the information, the location and the loan question.
     * @param SimpleXMLElement $legalNode node where the legal nodes get added
     * @param array<string, mixed> $measureArray array containing the current measure time point
     */
    protected function addLegalNodes(SimpleXMLElement $legalNode, array $measureArray): void
    {
        if ($measureArray[self::informationNode][self::pre]==='0') { // information is pre
            $measuresArray = $measureArray[self::measuresNode];
            $isLocationPresence = !in_array($measuresArray[self::locationNode][self::chosen],[self::locationOnline,'']);
            $legalNodes = ['liability','insurance'];
            if (!$this->checkElement(self::apparatusNode,$legalNode) && ($isLocationPresence || $measuresArray[self::loanNode][self::chosen]==='0')) { // in presence or loan
                $legalNodes[] = self::apparatusNode;
            }
            if (!$this->checkElement(self::insuranceWayNode,$legalNode) && $isLocationPresence) { // in presence
                $legalNodes[] = self::insuranceWayNode;
            }
            foreach ($legalNodes as $type) {
                $this->addChosenNode($legalNode,$type);
            }
        }
    }

    /** Adds an array to an xml-document. First, all children of the element are removed. Then, for each key in $array, a child with the name of the key is added if the key is not equal to 'language'. If the value itself is an array, the method is called recursively with the value as the new array. Otherwise, the content of the node is set to the value.
     * @param array $array array that is added to the xml-document
     * @param SimpleXMLElement $element node where the children get appended
     */
    protected function arrayToXml(array $array, SimpleXMLElement $element): void
    {
        $this->removeAllChildNodes($element);
        foreach ($array as $key => $value) {
            if ($key!==self::language) {
                $element->addChild($key);
                if (is_array($value)) {
                    $this->arrayToXml($value,$element->$key);
                } else {
                    $element->$key = $value;
                }
            }
        }
    }

    /** Creates an xml-element with the name \$name, inserts it before \$element and optionally adds children to the newly created element.
     * @param string $name name of the new element
     * @param SimpleXMLElement $element element where the new element gets inserted before
     * @param string[] $children children to be added to the new element
     */
    protected function insertElementBefore(string $name, SimpleXMLElement $element, array $children = []): void
    {
        try {
            $dom = dom_import_simplexml($element);
            $ownerDoc = $dom->ownerDocument;
            $newNode = $dom->parentNode->insertBefore($ownerDoc->createElement($name), $dom);
            foreach ($children as $child) {
                $newNode->appendChild($ownerDoc->createElement($child));
            }
        } catch (\DOMException) {}
    }

    /** Checks if an xml-element exists and if so, removes it.
     * @param string $name name of the element to be removed
     * @param SimpleXMLElement $element the parent element of the element to be removed
     */
    protected function removeElement(string $name, SimpleXMLElement $element): void
    {
        $dom = dom_import_simplexml($element);
        if ($this->checkElement($name,$element)) {
            $dom->removeChild(dom_import_simplexml($element->{$name}));
        }
    }

    /** For each value in \$nodes, a child of \$element with the same name is created.
     * @param SimpleXMLElement $element node where the children get appended
     * @param string[] $nodeNames names of the children
     */
    protected function addChildNodes(SimpleXMLElement $element, array $nodeNames): void
    {
        foreach ($nodeNames as $name) {
            $element->addChild($name);
        }
    }

    /** Removes all child nodes from the element.
     * @param SimpleXMLElement $element Node whose children are removed
     */
    protected function removeAllChildNodes(SimpleXMLElement $element): void
    {
        $domNode = dom_import_simplexml($element);
        while ($domNode->hasChildNodes()) {
            $domNode->removeChild($domNode->firstChild);
        }
    }

    /** Saves an xml-document in the session.
     * @param Session $session current session
     * @param string $key xml-document that will be saved
     * @param SimpleXMLElement $element session key where the document will be saved
     */
    protected function saveDocumentInSession(Session $session, string $key, SimpleXMLElement $element): void
    {
        $session->set($key,array_merge($session->get($key) ?? [],[$element->asXML()]));
    }

    // functions that are called by methods in the above section

    /** Converts all children of $node to array elements where the node name is the key and the node value is the value.
     * @param SimpleXMLElement $element node whose children are converted to an array
     * @return array of the node
     */
    protected function xmlToArray(SimpleXMLElement $element): array
    {
        return $this->convertEmptyArray(json_decode(json_encode($element),true));
    }

    /** Creates an array containing the translated names of 'study', 'group', and 'measure time point'.
     * @return array<string, string> translated array
     */
    private function getProjectdetailsHeadings(): array
    {
        $headingTrans = [];
        foreach ([self::studyNode,self::groupNode,self::measureTimePointNode] as $type) {
            $headingTrans[$type] = ucfirst($this->translateString('projectdetails.headings.'.$type)).' ';
        }
        return $headingTrans;
    }

    /** Each element in the array whose value is an empty array is converted to an empty string.
     * @param $array array array whose elements are checked
     * @return array the input array where empty array values are empty strings
     */
    private function convertEmptyArray(array $array): array
    { // called by preceding function
        foreach ($array as $key => $value) {
            if ($value==[]) {
                $array[$key] = '';
            } elseif (is_array($value)) {
                $array[$key] =  $this->convertEmptyArray($value);
            }
        }
        return $array;
    }

    /** Adds or sets the attribute to the root node containing the tool version.
     * @param SimpleXMLElement $xml xml-file
     */
    protected function setToolVersion(SimpleXMLElement $xml): void
    {
        if (!isset($xml->attributes()[self::toolVersionAttr])) {
            $xml->addAttribute(self::toolVersionAttr,self::toolVersion);
        } else {
            dom_import_simplexml($xml)->setAttribute(self::toolVersionAttr,self::toolVersion);
        }
    }
}
