<?php

namespace App\Controller\Projectdetails;

use App\Abstract\ControllerAbstract;
use App\Form\Projectdetails\DataPrivacyType;
use App\Traits\Projectdetails\ProjectdetailsTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DataPrivacyController extends ControllerAbstract
{
    use ProjectdetailsTrait;

    #[Route(self::routePrefix.self::privacyNode,self::privacyNode)]
    public function showDataPrivacy(Request $request): Response
    {
        $routeParams = $this->getRouteParams($request);
        $session = $request->getSession();
        $appNode = $this->getXMLfromSession($session,setRecent: true); // changes on other pages are only made if $hasCreate is true, but it cannot be checked at this point
        $measureNode = $this->getMeasureTimePointNode($appNode,$routeParams);
        if ($this->checkInactivePage($measureNode,self::privacyNode)) { // page was opened before a proposal was created/loaded, a non-existent study / group / measure time point was opened, page is not active for the current review process, or the current measure time point is reanalysis
            return $this->redirectToRoute('app_main');
        }
        $privacyNode = $measureNode->{self::privacyNode}[0];
        $hasCreate = $this->checkElement(self::createNode,$privacyNode);
        if ($hasCreate) {
            $projectdetailsPrefix = 'projectdetails.pages.';
            $privacyPrefix = $projectdetailsPrefix.self::privacyNode.'.';
            // data research icons
            $dataResearchIcons = [];
            $tempPrefix = $privacyPrefix.self::dataResearchNode.'.hints.';
            foreach (['audio', 'photo', 'video', 'health'] as $type) {
                $dataResearchIcons[$type] = $this->translateString($tempPrefix.$type);
            }
            // icon hints for marking (sub-)questions
            $translationPrefix = $privacyPrefix.self::markingNode.'.';
            // marking question
            $tempPrefix = $translationPrefix.'hints.';
            $tempArray = [];
            $addresseeType = $this->getAddresseeFromRequest($request);
            $addresseeTypeParam = [self::addressee => $addresseeType];
            foreach ([self::markingConsecutive, self::markingExternal, self::markingInternal, self::markingNo] as $type) { // external
                $tempArray[$type] = $this->translateString($tempPrefix.$type, $addresseeTypeParam);
            }
            $iconArray = [self::markingNode => $tempArray, self::markingExternal => ['generation' => $translationPrefix.self::markingExternal.'.hints.generation']]; // one element for marking question, one sub-array for external sub-question, one sub-array for internal
            // internal
            $tempArray = [];
            $translationPrefix .= self::markingInternal.'.';
            $tempPrefix = $translationPrefix.'hints.';
            foreach (['own', 'contributors'] as $type) { // internal
                $tempArray[$type] = $tempPrefix.$type;
            }
            $iconArray[self::markingInternal] = $tempArray;
            // internal sub-questions
            foreach (['pattern' => 'generation', 'contributors' => 'marking'] as $key => $value) {
                $iconArray[$key] = [$value => $translationPrefix.$key.'.hints.'.$value];
            }
            // data research hints
            $dataResearchHints = [];
            $tempPrefix = $privacyPrefix.self::dataResearchNode.'.headingHint.';
            foreach (['code', 'personalCode', 'personalMaybeCode', 'personal', self::dataPersonalMaybe] as $type) {
                $dataResearchHints[$type] = $this->translateString($tempPrefix.$type);
            }
            // anonymization
            $iconTextsAnonymization = [];
            $translationPrefix = $privacyPrefix.self::anonymizationNode.'.hints.';
            foreach (['convert', 'delete', 'alienate', 'preprocess', self::anonymizationOther] as $type) {
                $iconTextsAnonymization[$type] = $translationPrefix.$type;
            }
            // purpose research and further
            $iconIDs = array_slice(self::purposeResearchTypes, 1);
            $iconIDsFurther = $this->prefixArray(array_diff($iconIDs, [self::purposeRelatable]), self::purposeFurtherNode);
            [$iconTexts, $iconTextsFurther] = [[], []];
            $purposeResearchPrefix = $privacyPrefix.self::purposeResearchNode.'.';
            $translationPrefix = $purposeResearchPrefix.'icons.';
            foreach ($iconIDs as $type) {
                $iconTexts[$type] = $translationPrefix.$type;
                $tempVal = self::purposeFurtherNode.$type;
                if (in_array($tempVal, $iconIDsFurther)) {
                    $iconTextsFurther[$tempVal] = $translationPrefix.$type.($type===self::compensationNode ? 'Further' : '');
                }
            }
            $iconTextsFurther[self::purposeFurtherNode.'contactResult'] = $translationPrefix.'contactResult'; // contact result only exists in purpose further
            // relatable
            $iconTextsRelatable = [];
            $translationPrefix = $privacyPrefix.self::relatableNode.'.icons.';
            foreach (array_slice(self::relatableTypes, 1) as $type) {
                $iconTextsRelatable[$type] = $translationPrefix.$type;
            }
            // purpose sub-questions
            [$purposeDataTrans, $purposeDataTransGen, $purposeDataNames, $middleNames, $accessNames, $iconArrayAccess, $orderProcessingKnownNames] = [[], [], [], [], [], [], []];
            $translationPrefix = $privacyPrefix.self::accessNode.'.hints.';
            $accessIcons = [];
            foreach (self::accessTypes as $type) {
                $accessIcons[] = $translationPrefix.$type;
            }
            $typesShortPrefix = $purposeResearchPrefix.'typesShort.';
            $typesShortGenPrefix = $purposeResearchPrefix.'typesShortGen.';
            foreach (array_merge([self::dataPersonalNode], self::allPurposeTypes) as $type) {
                if ($type!==self::dataPersonalNode) {
                    $purposeDataTransGen[$type] = $this->translateString($typesShortGenPrefix.$type); // translated purposes short for headings
                    $purposeDataNames[$type] = $this->prefixArray(self::purposeDataTypes, $type); // widget names
                    $middleNames[$type] = $this->prefixArray(self::markingRemoveMiddleTypes, $type); // widget names
                }
                $purposeDataTrans[$type] = $this->translateString($typesShortPrefix.$type); // translated purposes short for headings
                $tempArray = $this->prefixArray(self::accessTypes, $type);
                $accessNames[$type] = $tempArray; // widget names
                $iconArrayAccess[$type] = array_combine($tempArray, $accessIcons);
                foreach (self::accessOrderProcessing as $accessType) {
                    $orderProcessingKnownNames[$type][$accessType] = $type.$accessType.self::orderProcessingKnownNode;
                }
            }
            // personal keep icons
            $iconArrayPersonalKeep = [];
            $tempPrefix = $privacyPrefix.self::personalKeepNode.'.hints.';
            foreach (['documentation', self::personalKeepTeaching, self::personalKeepDemonstration] as $type) {
                $iconArrayPersonalKeep[$type] = $this->translateString($tempPrefix.$type);
            }
            // create string indicating the personal data may/must be collected
            $measureTimePoint = $this->xmlToArray($this->getMeasureTimePointNode($request));
            $maybeString = ''; // personal data may be collected
            $sureString = ''; // personal data must be collected
            $translationPrefix = $privacyPrefix.'personal.types.';
            $routeParam = ['routeIDs' => $this->createRouteIDs([self::studyNode => $routeParams[self::studyID], self::groupNode => $routeParams[self::groupID], self::measureTimePointNode => $routeParams[self::measureID]])];
            // groups
            $pageArray = $measureTimePoint[self::groupsNode];
            if (array_key_exists(self::closedNode,$pageArray[self::examinedPeopleNode] ?: [])) { // closed group
                $maybeString .= $this->translateString($translationPrefix.self::closedNode, $routeParam)."\n";
            }
            $tempArray = $pageArray[self::recruitment];
            if ($tempArray!=='') { // recruitment
                $tempPrefix = $translationPrefix.self::recruitment;
                foreach (['database', 'external'] as $type) {
                    if (array_key_exists($type, $tempArray)) {
                        $maybeString .= $this->translateString($tempPrefix.ucfirst($type), $routeParam)."\n";
                    }
                }
            }
            // measures
            $pageArray = $measureTimePoint[self::measuresNode];
            $measuresFurther = $pageArray[self::measuresFurtherNode] ?? '';
            if ($measuresFurther!=='') {
                $isMeasuresVideo = false;
                $videoCap = array_map(ucfirst(...),self::measuresPhotoVideoAudio);
                foreach (array_keys(self::measuresDocumentationTypes) as $documentation) {
                    $isMeasuresVideo = $isMeasuresVideo || array_intersect_key($this->createPrefixArray($videoCap,$documentation.self::measuresDocumentation),($measuresFurther[$documentation] ?? '') ?: [])!==[];
                }
                if ($isMeasuresVideo) { // documentation by photo/video/audio
                    $sureString .=$this->translateString($translationPrefix.self::measuresVideo,$routeParam)."\n";
                }
            }
            if (($pageArray[self::otherSourcesNode][self::chosen] ?? '')==='0') { // other sources
                $sureString .= $this->translateString($translationPrefix.self::otherSourcesNode, $routeParam)."\n";
            }
            if (in_array(($pageArray[self::loanNode][self::loanReceipt][self::chosen] ?? ''), [self::template, self::templateText])) { // loan
                $maybeString .= $this->translateString($translationPrefix.self::loanNode, $routeParam)."\n";
            }
            $isOnline = $pageArray[self::locationNode][self::chosen]===self::locationOnline;
            if ($isOnline) { // location online
                $maybeString .= $this->translateString($translationPrefix.self::locationOnline, $routeParam)."\n";
            }
            // burdens/risks
            $pageArray = $measureTimePoint[self::burdensRisksNode];
            foreach ([self::findingNode, self::feedbackNode] as $type) { // finding and feedback
                if (($pageArray[$type][self::chosen] ?? '')==='0') {
                    $maybeString .= $this->translateString($translationPrefix.$type, $routeParam)."\n";
                }
            }
            // compensation
            $compensationArray = $measureTimePoint[self::compensationNode];
            $types = $compensationArray[self::compensationTypeNode];
            if ($types!=='' && !array_key_exists(self::compensationNo, $types)) {
                $translationPrefix .= self::compensationNode.'.';
                $otherTrans = $this->translateString($projectdetailsPrefix.self::compensationNode.'.'.self::awardingNode.'.laterEnd.'.self::laterEndOther, $routeParam); // other for later end and awarding type
                foreach (array_diff(self::compensationTypes, [self::compensationNo, self::compensationOther]) as $type) {
                    if (array_key_exists($type, $types)) {
                        $awarding = $compensationArray[$type.self::awardingNode];
                        $chosen = $awarding[self::chosen];
                        $description = $awarding[self::descriptionNode] ?? ''; // used for lottery deliver and other compensation
                        if ($type===self::compensationMoney && $chosen==='transfer') {
                            $sureString .= $this->translateString($translationPrefix.'transfer', $routeParam)."\n";
                        } elseif ($type===self::compensationHours && $chosen==='post') { // hours automatically
                            $maybeString .= $this->translateString($translationPrefix.'post', $routeParam)."\n";
                        } elseif ($type===self::compensationLottery) {
                            $lotteryStart = $awarding[self::lotteryStart];
                            $resultDeliverTypes = ['eMail', 'mail', 'phone'];
                            if (in_array($lotteryStart, $resultDeliverTypes)) { // lottery result
                                $sureString .= $this->translateString($translationPrefix.'lotteryResult', array_merge($routeParam, ['type' => $lotteryStart]))."\n";
                            }
                            if ($chosen===self::awardingDeliver && in_array($description, $resultDeliverTypes)) {
                                $sureString .= $this->translateString($translationPrefix.self::awardingDeliver, array_merge($routeParam, ['type' => $description]))."\n";
                            }
                        }
                        $laterInformation = $awarding[self::laterTypesName] ?? '';
                        $typeParam = array_merge($routeParam, ['type' => $type]);
                        if ($chosen==='immediately' && in_array($type, [self::compensationMoney, 'voucher'],true)) { // immediately for money or voucher
                            $maybeString .= $this->translateString($translationPrefix.'immediately', $typeParam)."\n";
                        } elseif ($chosen===self::awardingLater && $laterInformation!=='') { // later
                            $tempVal = $this->translateString($translationPrefix.self::awardingLater, array_merge($typeParam, [self::awardingLater => $laterInformation, self::descriptionNode => ($awarding[self::laterOtherDescription] ?? '') ?: $otherTrans]))."\n";
                            if ($laterInformation==='name') {
                                $sureString .= $tempVal;
                            } else {
                                $maybeString .= $tempVal;
                            }
                        } elseif ($chosen==='external') {// external for money or lottery
                            $maybeString .= $this->translateString($translationPrefix.'external', $typeParam)."\n";
                        } elseif ($chosen==='other') {
                            $maybeString .= $this->translateString($translationPrefix.'other', array_merge($typeParam, [self::descriptionNode => $description ?: $otherTrans]))."\n";
                        }
                    }
                }
            }
        } // if create node exists

        $dataPrivacy = $this->createFormAndHandleRequest(DataPrivacyType::class,$this->xmlToArray($privacyNode),$request, $hasCreate ? [self::addresseeType => $addresseeType, self::dummyParams => ['isCompensationCode' => $this->checkCompensationAwarding($compensationArray), 'isOnline' => $isOnline, self::committeeType => $this->getCommitteeType($session)]] : []);
        if ($dataPrivacy->isSubmitted()) {
            $privacy = $this->getPrivacyReuse($this->getDataAndConvert($dataPrivacy, $privacyNode));
            if ($hasCreate) {
                $privacyLoad = $this->getPrivacyReuse($this->xmlToArray($this->getMeasureTimePointNode($request,getFirst: true)->{self::privacyNode}));
                [$appNodeNew, $measureNodeNew] = $this->getClonedMeasureTimePoint($appNode, $routeParams);
                $anyDiff = false;
                foreach ($privacyLoad as $key => $value) {
                    if ($privacy[$key]!==$value) {
                        $anyDiff = true;
                        break;
                    }
                }
                if ($anyDiff) { // changes that affect data reuse were made
                    $dataReuseNode = $measureNodeNew->{self::dataReuseNode};
                    $hasDissemination = $this->checkElement(self::disseminationNode,$dataReuseNode);
                    if ($hasDissemination) {
                        $disseminationArray = $this->xmlToArray($dataReuseNode->{self::disseminationNode}[0]);
                    }
                    $this->removeAllChildNodes($dataReuseNode);
                    if ($hasDissemination) {
                        $dataReuseNode->addChild(self::disseminationNode);
                        $this->arrayToXml($disseminationArray,$dataReuseNode->{self::disseminationNode}); // keep dissemination
                    }
                    $dataReuseNode->addChild(self::confirmIntroNode);
                }
            }
            $isNotLeave = !$this->getLeavePage($dataPrivacy,$session,self::privacyNode);
            return $this->saveDocumentAndRedirect($request,!$hasCreate || $isNotLeave ? $appNode : $appNodeNew, $hasCreate && $isNotLeave ? $appNodeNew : null); // appNodeNew is only defined if $hasCreate is true
        }
        return $this->render('Projectdetails/dataPrivacy.html.twig',
            $this->setRenderParameters($request,$dataPrivacy, $hasCreate ?
                ['privacyCheck' => ['maybe' => $maybeString!=='' ? explode("\n",trim($maybeString)) : [],'sure' => $sureString!=='' ? explode("\n",trim($sureString)) : []],
                 'internalKeys' => ['pattern','own','contributors'],
                 'iconArray' => $iconArray,
                 'listTypes' => self::listTypes,
                 'dataResearchHints' => $dataResearchHints,
                 'dataResearchTypes' => self::dataResearchTypes,
                 'dataSpecialTypes' => self::dataSpecialTypes,
                 'dataResearchTextFields' => self::dataResearchTextFields,
                 'dataSpecialTextFields' => self::dataSpecialTextFields,
                 'dataResearchIcons' => $dataResearchIcons,
                 'anonymizationTypes' => self::anonymizationTypes,
                 'iconArrayAnonymization' => $iconTextsAnonymization,
                 'storageTypes' => self::storageTypes,
                 'personalKeepTypes' => self::personalKeepTypes,
                 'iconArrayPersonalKeep' => $iconArrayPersonalKeep,
                 'purposeResearchTypes' => array_combine(self::purposeResearchTypes,self::purposeResearchTypes),
                 'purposeFurtherTypes' => $this->combinePrefixArray(self::purposeFurtherTypes,self::purposeFurtherNode),
                 'allPurposeTypes' => self::allPurposeTypes,
                 'iconArrayPurpose' => $iconTexts,
                 'iconArrayPurposeFurther' => $iconTextsFurther,
                 'relatableTypes' => self::relatableTypes,
                 'iconArrayRelatable' => $iconTextsRelatable,
                 'purposeDataTypes' => self::purposeDataTypes,
                 'purposeDataNames' => $purposeDataNames,
                 'purposeDataTrans' => $purposeDataTrans,
                 'purposeDataTransGen' => $purposeDataTransGen,
                 'middleTypes' => $middleNames,
                 'accessTypes' => $accessNames,
                 'iconArrayAccess' => $iconArrayAccess,
                 'accessOrderProcessingTypes' => self::accessOrderProcessing,
                 'orderProcessingKnownTypes' => $orderProcessingKnownNames,
                 'orderProcessingKnownTexts' => self::orderProcessingKnownTexts] : [],'projectdetails.dataPrivacy',true));
    }
}